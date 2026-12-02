<?php
declare(strict_types=1);

class ProcessManager
{
    private static function sanitize(string $id): string
    {
        return preg_replace('/[^a-zA-Z0-9_-]/', '', $id) ?: '';
    }

    public static function pidFile(string $requestId): string
    {
        return RUN_DIR . '/proc_' . self::sanitize($requestId) . '.json';
    }

    public static function stopFile(string $requestId): string
    {
        return RUN_DIR . '/stop_' . self::sanitize($requestId) . '.flag';
    }

    public static function register(string $requestId, int $pid, string $sessionId): void
    {
        $payload = [
            'request_id' => $requestId,
            'session_id' => $sessionId,
            'pid' => $pid,
            'started_at' => time(),
        ];
        file_put_contents(self::pidFile($requestId), json_encode($payload), LOCK_EX);
    }

    public static function unregister(string $requestId): void
    {
        @unlink(self::pidFile($requestId));
        @unlink(self::stopFile($requestId));
    }

    public static function isStopRequested(string $requestId): bool
    {
        return is_file(self::stopFile($requestId));
    }

    public static function requestStop(string $requestId = '', string $sessionId = ''): array
    {
        $stopped = [];

        if ($requestId !== '') {
            @file_put_contents(self::stopFile($requestId), (string) time());
            $info = self::readPidFile(self::pidFile($requestId));
            if ($info !== null && !empty($info['pid'])) {
                self::killTree((int) $info['pid']);
                $stopped[] = $requestId;
            }
        }

        if ($sessionId !== '') {
            $files = glob(RUN_DIR . '/proc_*.json') ?: [];
            foreach ($files as $file) {
                $info = self::readPidFile($file);
                if ($info !== null && ($info['session_id'] ?? '') === $sessionId) {
                    $rid = (string) ($info['request_id'] ?? '');
                    if ($rid !== '') {
                        @file_put_contents(self::stopFile($rid), (string) time());
                        $stopped[] = $rid;
                    }
                    if (!empty($info['pid'])) {
                        self::killTree((int) $info['pid']);
                    }
                }
            }
        }

        return array_values(array_unique($stopped));
    }

    public static function killTree(int $pid): void
    {
        if ($pid <= 1) {
            return;
        }

        $children = self::findChildPids($pid);
        foreach ($children as $childPid) {
            self::sendSignal($childPid, 15);
        }
        self::sendSignal($pid, 15);

        usleep(120000);

        foreach ($children as $childPid) {
            if (self::isRunning($childPid)) {
                self::sendSignal($childPid, 9);
            }
        }
        if (self::isRunning($pid)) {
            self::sendSignal($pid, 9);
        }
    }

    private static function readPidFile(string $path): ?array
    {
        if (!is_file($path)) {
            return null;
        }
        $raw = @file_get_contents($path);
        if ($raw === false) {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    private static function findChildPids(int $parentPid): array
    {
        $pids = [];
        $out = @shell_exec('pgrep -P ' . $parentPid . ' 2>/dev/null');
        if (is_string($out) && trim($out) !== '') {
            foreach (preg_split('/\s+/', trim($out)) as $p) {
                if (ctype_digit($p)) {
                    $child = (int) $p;
                    $pids[] = $child;
                    $pids = array_merge($pids, self::findChildPids($child));
                }
            }
        }
        return array_values(array_unique($pids));
    }

    private static function sendSignal(int $pid, int $signal): void
    {
        if (function_exists('posix_kill')) {
            @posix_kill($pid, $signal);
        } else {
            @exec('kill -' . $signal . ' ' . $pid . ' 2>/dev/null');
        }
    }

    private static function isRunning(int $pid): bool
    {
        if (function_exists('posix_kill')) {
            return @posix_kill($pid, 0);
        }
        $out = @shell_exec('ps -p ' . $pid . ' -o pid= 2>/dev/null');
        return is_string($out) && trim($out) !== '';
    }
}
