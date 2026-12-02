<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$body = read_json_body();
$sessionId = trim((string) ($body['session_id'] ?? ''));
$prompt = (string) ($body['prompt'] ?? '');
$requestId = trim((string) ($body['request_id'] ?? generate_id('req')));
$attachmentInput = is_array($body['attachments'] ?? null) ? $body['attachments'] : [];
$modelOverride = trim((string) ($body['model'] ?? ''));
$workingDirOverride = trim((string) ($body['working_dir'] ?? ''));

$attachments = UploadManager::resolveByIds($attachmentInput);

if (trim($prompt) === '' && empty($attachments)) {
    json_response(['ok' => false, 'error' => 'Prompt or attachment is required'], 400);
}

$session = $sessionId !== '' ? SessionStore::get($sessionId) : null;
if ($session === null) {
    $session = SessionStore::create(
        'New Chat',
        $workingDirOverride !== '' ? $workingDirOverride : null,
        $modelOverride !== '' ? $modelOverride : null
    );
    $sessionId = (string) $session['id'];
}

$model = $modelOverride !== '' ? $modelOverride : (string) ($session['model'] ?? Config::get('model', 'auto'));
if ($model === '' || strtolower($model) === 'gpt-5-codex') {
    $model = 'auto';
}

$workingDir = $workingDirOverride !== '' && is_dir($workingDirOverride)
    ? $workingDirOverride
    : (string) ($session['working_dir'] ?? Config::get('working_dir', getcwd()));

if (!is_dir($workingDir)) {
    $workingDir = (string) Config::get('working_dir', getcwd());
}

SessionStore::updateFields($sessionId, [
    'model' => $model,
    'working_dir' => $workingDir,
]);

$publicAttachments = array_map([UploadManager::class, 'publicView'], $attachments);

SessionStore::appendMessage($sessionId, [
    'role' => 'user',
    'content' => $prompt,
    'attachments' => $publicAttachments,
]);

// Prepare SSE stream
@set_time_limit(0);
@ini_set('zlib.output_compression', '0');
@ini_set('implicit_flush', '1');
ignore_user_abort(false);

while (ob_get_level() > 0) {
    @ob_end_clean();
}

header('Content-Type: text/event-stream; charset=utf-8');
header('Cache-Control: no-cache, no-transform');
header('Connection: keep-alive');
header('X-Accel-Buffering: no');

$sendEvent = static function (string $event, array $data): void {
    echo 'event: ' . $event . "\n";
    echo 'data: ' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n\n";
    if (function_exists('ob_flush')) {
        @ob_flush();
    }
    flush();
};

$sendEvent('meta', [
    'request_id' => $requestId,
    'session_id' => $sessionId,
    'model' => $model,
    'working_dir' => $workingDir,
]);

$config = Config::all();

try {
    $cmd = CodexRunner::buildCommand([
        'codex_bin' => $config['codex_bin'],
        'thread_id' => $session['thread_id'] ?? '',
        'model' => $model,
        'working_dir' => $workingDir,
        'sandbox_mode' => $config['sandbox_mode'],
        'full_auto' => $config['full_auto'],
        'skip_git_repo_check' => $config['skip_git_repo_check'],
        'json_stream' => $config['json_stream'],
        'attachments' => $attachments,
        'prompt' => $prompt,
    ]);
} catch (Throwable $e) {
    $sendEvent('error', ['message' => $e->getMessage()]);
    $sendEvent('done', ['status' => 'error']);
    exit;
}

$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];

$env = getenv();
if (!is_array($env)) {
    $env = [];
}
$env['NO_COLOR'] = '1';
$env['TERM'] = 'dumb';

$process = @proc_open($cmd, $descriptors, $pipes, $workingDir, $env);

if (!is_resource($process)) {
    $sendEvent('error', ['message' => 'Failed to start Codex CLI process. Verify PHP proc_open is enabled and codex is executable.']);
    $sendEvent('done', ['status' => 'error']);
    exit;
}

fclose($pipes[0]);
stream_set_blocking($pipes[1], false);
stream_set_blocking($pipes[2], false);

$procStatus = proc_get_status($process);
$pid = (int) ($procStatus['pid'] ?? 0);
if ($pid > 0) {
    ProcessManager::register($requestId, $pid, $sessionId);
}

$startedAt = microtime(true);
$lastHeartbeat = time();
$stdoutBuffer = '';
$stderrBuffer = '';
$stderrAll = [];

$assistantItems = [];
$assistantPlain = '';
$reasoningItems = [];
$commandItems = [];
$fileChangeItems = [];
$capturedThreadId = (string) ($session['thread_id'] ?? '');
$usageData = [];
$wasStopped = false;
$hadError = false;
$errorMessage = '';

$handleStdoutLine = static function (string $line) use (
    &$assistantItems,
    &$assistantPlain,
    &$reasoningItems,
    &$commandItems,
    &$fileChangeItems,
    &$capturedThreadId,
    &$usageData,
    &$hadError,
    &$errorMessage,
    $sendEvent,
    $config
): void {
    $trimmed = trim($line);
    if ($trimmed === '') {
        return;
    }

    $decoded = null;
    if (!empty($config['json_stream']) && str_starts_with($trimmed, '{')) {
        $parsed = json_decode($trimmed, true);
        if (is_array($parsed) && isset($parsed['type'])) {
            $decoded = $parsed;
        }
    }

    if ($decoded !== null) {
        $events = CodexRunner::parseJsonEvent($decoded);
        foreach ($events as $ev) {
            $name = $ev['event'];
            $data = $ev['data'];

            if ($name === 'thread' && !empty($data['thread_id'])) {
                $capturedThreadId = (string) $data['thread_id'];
            } elseif ($name === 'assistant_text') {
                $assistantItems[(string) $data['item_id']] = (string) $data['text'];
            } elseif ($name === 'assistant_delta') {
                $assistantPlain .= (string) $data['delta'];
            } elseif ($name === 'reasoning') {
                $reasoningItems[(string) $data['item_id']] = (string) $data['text'];
            } elseif ($name === 'reasoning_delta') {
                $reasoningItems['_stream'] = ($reasoningItems['_stream'] ?? '') . (string) $data['delta'];
            } elseif ($name === 'command') {
                $commandItems[(string) $data['item_id']] = $data;
            } elseif ($name === 'file_change') {
                $fileChangeItems[(string) $data['item_id']] = $data;
            } elseif ($name === 'usage') {
                $usageData = $data['usage'] ?? [];
            } elseif ($name === 'error') {
                $hadError = true;
                $errorMessage = (string) ($data['message'] ?? 'Unknown error');
            }

            $sendEvent($name, $data);
        }
        return;
    }

    $assistantPlain .= ($assistantPlain === '' ? '' : "\n") . $line;
    $sendEvent('assistant_delta', ['delta' => ($assistantPlain === $line ? $line : "\n" . $line)]);
};

while (true) {
    if (connection_aborted() || ProcessManager::isStopRequested($requestId)) {
        $wasStopped = true;
        if ($pid > 0) {
            ProcessManager::killTree($pid);
        }
        break;
    }

    $read = [];
    if (!feof($pipes[1])) {
        $read[] = $pipes[1];
    }
    if (!feof($pipes[2])) {
        $read[] = $pipes[2];
    }

    if (empty($read)) {
        break;
    }

    $write = null;
    $except = null;
    $ready = @stream_select($read, $write, $except, 0, 200000);

    if ($ready === false) {
        break;
    }

    if ($ready > 0) {
        foreach ($read as $stream) {
            $chunk = fread($stream, 8192);
            if ($chunk === false || $chunk === '') {
                continue;
            }

            if ($stream === $pipes[1]) {
                $stdoutBuffer .= $chunk;
                while (($pos = strpos($stdoutBuffer, "\n")) !== false) {
                    $line = rtrim(substr($stdoutBuffer, 0, $pos), "\r");
                    $stdoutBuffer = substr($stdoutBuffer, $pos + 1);
                    $handleStdoutLine($line);
                }
            } else {
                $stderrBuffer .= $chunk;
                while (($pos = strpos($stderrBuffer, "\n")) !== false) {
                    $errLine = trim(substr($stderrBuffer, 0, $pos));
                    $stderrBuffer = substr($stderrBuffer, $pos + 1);
                    if ($errLine !== '' && !CodexRunner::isNonFatalWarning($errLine)) {
                        $stderrAll[] = $errLine;
                        $sendEvent('stderr', ['text' => $errLine]);
                    }
                }
            }
        }
    }

    $status = proc_get_status($process);
    if (!$status['running'] && feof($pipes[1]) && feof($pipes[2])) {
        break;
    }

    if (time() - $lastHeartbeat >= 5) {
        echo ": ping\n\n";
        @ob_flush();
        flush();
        $lastHeartbeat = time();
    }
}

if (trim($stdoutBuffer) !== '') {
    $handleStdoutLine(rtrim($stdoutBuffer, "\r\n"));
}
if (trim($stderrBuffer) !== '') {
    $errLine = trim($stderrBuffer);
    if (!CodexRunner::isNonFatalWarning($errLine)) {
        $stderrAll[] = $errLine;
        $sendEvent('stderr', ['text' => $errLine]);
    }
}

fclose($pipes[1]);
fclose($pipes[2]);
$exitCode = proc_close($process);
ProcessManager::unregister($requestId);

$finalParts = [];
foreach ($assistantItems as $txt) {
    if (trim($txt) !== '') {
        $finalParts[] = $txt;
    }
}
if (trim($assistantPlain) !== '') {
    $finalParts[] = $assistantPlain;
}
$finalContent = trim(implode("\n\n", $finalParts));

if ($finalContent === '' && !$wasStopped && ($exitCode !== 0 || $hadError)) {
    $errDetail = $errorMessage !== '' ? $errorMessage : trim(implode("\n", array_slice($stderrAll, -12)));
    if ($errDetail === '') {
        $errDetail = 'Codex CLI exited with code ' . $exitCode . '. Make sure you are authenticated with `codex login`.';
    }
    $sendEvent('error', ['message' => $errDetail]);
    $finalContent = '**Error:** ' . $errDetail;
}

$durationSec = round(microtime(true) - $startedAt, 2);

if ($capturedThreadId !== '' && $capturedThreadId !== (string) ($session['thread_id'] ?? '')) {
    SessionStore::updateFields($sessionId, ['thread_id' => $capturedThreadId]);
}

if ($finalContent !== '' || !empty($reasoningItems) || !empty($commandItems) || !empty($fileChangeItems)) {
    SessionStore::appendMessage($sessionId, [
        'role' => 'assistant',
        'content' => $finalContent,
        'reasoning' => array_values($reasoningItems),
        'commands' => array_values($commandItems),
        'file_changes' => array_values($fileChangeItems),
        'model' => $model,
        'usage' => $usageData,
        'duration' => $durationSec,
        'stopped' => $wasStopped,
    ]);
}

$updatedSession = SessionStore::get($sessionId);

if ($wasStopped) {
    $sendEvent('stopped', [
        'request_id' => $requestId,
        'duration' => $durationSec,
    ]);
}

$sendEvent('done', [
    'status' => $wasStopped ? 'stopped' : ($exitCode === 0 ? 'completed' : 'error'),
    'exit_code' => $exitCode,
    'duration' => $durationSec,
    'session_id' => $sessionId,
    'session_title' => $updatedSession['title'] ?? 'New Chat',
    'thread_id' => $capturedThreadId,
    'usage' => $usageData,
]);
exit;
