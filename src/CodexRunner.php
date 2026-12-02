<?php
declare(strict_types=1);

class CodexRunner
{
    public static function isNonFatalWarning(string $message): bool
    {
        $lower = strtolower($message);
        $patterns = [
            'code mode is unavailable',
            'codex-code-mode-host',
            'failed to spawn code-mode host',
            'this session was recorded with model',
            'consider switching back to',
            'model metadata for',
            'defaulting to fallback metadata',
        ];

        foreach ($patterns as $pattern) {
            if (str_contains($lower, $pattern)) {
                return true;
            }
        }

        return false;
    }

    public static function buildCommand(array $options): array
    {
        $binary = resolve_codex_binary((string) ($options['codex_bin'] ?? Config::get('codex_bin', 'codex')));
        if ($binary === null) {
            throw new RuntimeException('Codex CLI binary not found. Install it with: npm install -g @openai/codex');
        }

        $threadId = trim((string) ($options['thread_id'] ?? ''));
        $rawModel = trim((string) ($options['model'] ?? Config::get('model', 'auto')));
        $model = in_array(strtolower($rawModel), ['', 'auto', 'default', 'gpt-5-codex'], true) ? '' : $rawModel;
        $workingDir = (string) ($options['working_dir'] ?? Config::get('working_dir', getcwd()));
        $sandboxMode = (string) ($options['sandbox_mode'] ?? Config::get('sandbox_mode', 'workspace-write'));
        $skipGit = (bool) ($options['skip_git_repo_check'] ?? Config::get('skip_git_repo_check', true));
        $jsonStream = (bool) ($options['json_stream'] ?? Config::get('json_stream', true));
        $attachments = is_array($options['attachments'] ?? null) ? $options['attachments'] : [];
        $prompt = (string) ($options['prompt'] ?? '');

        $cmd = [$binary, 'exec'];

        if ($threadId !== '') {
            $cmd[] = 'resume';
            if ($jsonStream) {
                $cmd[] = '--json';
            }
            if ($model !== '') {
                $cmd[] = '-m';
                $cmd[] = $model;
            }
            if ($skipGit) {
                $cmd[] = '--skip-git-repo-check';
            }
            foreach ($attachments as $att) {
                if (!empty($att['is_image']) && !empty($att['path']) && is_file((string) $att['path'])) {
                    $cmd[] = '-i';
                    $cmd[] = (string) $att['path'];
                }
            }
            $cmd[] = $threadId;
            $cmd[] = '--';
            $cmd[] = self::composePrompt($prompt, $attachments);
            return $cmd;
        }

        if ($jsonStream) {
            $cmd[] = '--json';
        }
        if ($model !== '') {
            $cmd[] = '-m';
            $cmd[] = $model;
        }
        if ($workingDir !== '' && is_dir($workingDir)) {
            $cmd[] = '-C';
            $cmd[] = $workingDir;
        }
        if ($sandboxMode !== '') {
            $cmd[] = '-s';
            $cmd[] = $sandboxMode;
        }
        if ($skipGit) {
            $cmd[] = '--skip-git-repo-check';
        }

        foreach ($attachments as $att) {
            if (!empty($att['is_image']) && !empty($att['path']) && is_file((string) $att['path'])) {
                $cmd[] = '-i';
                $cmd[] = (string) $att['path'];
            }
        }

        $cmd[] = '--';
        $cmd[] = self::composePrompt($prompt, $attachments);
        return $cmd;
    }

    public static function composePrompt(string $prompt, array $attachments): string
    {
        $parts = [];
        $custom = trim((string) Config::get('custom_instructions', ''));
        if ($custom !== '') {
            $parts[] = "[System instructions]\n" . $custom;
        }

        $fileNotes = [];
        foreach ($attachments as $att) {
            if (empty($att['is_image']) && !empty($att['path'])) {
                $fileNotes[] = sprintf(
                    '- %s (%s, %d bytes): %s',
                    (string) ($att['name'] ?? basename((string) $att['path'])),
                    (string) ($att['mime'] ?? 'file'),
                    (int) ($att['size'] ?? 0),
                    (string) $att['path']
                );
            }
        }

        if (!empty($fileNotes)) {
            $parts[] = "[Attached files available on local filesystem]\n" . implode("\n", $fileNotes);
        }

        $trimmed = trim($prompt);
        if ($trimmed !== '') {
            $parts[] = $trimmed;
        } elseif (!empty($attachments)) {
            $parts[] = 'Please analyze the attached file(s) and help with them.';
        }

        return implode("\n\n", $parts);
    }

    public static function parseJsonEvent(array $event): array
    {
        $type = (string) ($event['type'] ?? '');
        $normalized = [];

        switch ($type) {
            case 'thread.started':
                $tid = (string) ($event['thread_id'] ?? $event['id'] ?? '');
                if ($tid !== '') {
                    $normalized[] = ['event' => 'thread', 'data' => ['thread_id' => $tid]];
                }
                break;

            case 'turn.started':
                $normalized[] = ['event' => 'status', 'data' => ['state' => 'thinking']];
                break;

            case 'item.started':
            case 'item.updated':
            case 'item.completed':
                $item = is_array($event['item'] ?? null) ? $event['item'] : [];
                $itemType = (string) ($item['type'] ?? '');
                $itemId = (string) ($item['id'] ?? generate_id('itm'));
                $phase = substr($type, 5);

                if ($itemType === 'agent_message' || $itemType === 'message') {
                    $text = self::extractText($item);
                    if ($text !== '') {
                        $normalized[] = [
                            'event' => 'assistant_text',
                            'data' => [
                                'item_id' => $itemId,
                                'phase' => $phase,
                                'text' => $text,
                                'replace' => true,
                            ],
                        ];
                    }
                } elseif ($itemType === 'reasoning') {
                    $text = self::extractText($item);
                    if ($text !== '') {
                        $normalized[] = [
                            'event' => 'reasoning',
                            'data' => [
                                'item_id' => $itemId,
                                'phase' => $phase,
                                'text' => $text,
                            ],
                        ];
                    }
                } elseif ($itemType === 'command_execution') {
                    $normalized[] = [
                        'event' => 'command',
                        'data' => [
                            'item_id' => $itemId,
                            'phase' => $phase,
                            'command' => (string) ($item['command'] ?? ''),
                            'output' => (string) ($item['aggregated_output'] ?? $item['output'] ?? ''),
                            'exit_code' => $item['exit_code'] ?? null,
                            'status' => (string) ($item['status'] ?? $phase),
                        ],
                    ];
                } elseif ($itemType === 'file_change') {
                    $changes = is_array($item['changes'] ?? null) ? $item['changes'] : [];
                    $normalized[] = [
                        'event' => 'file_change',
                        'data' => [
                            'item_id' => $itemId,
                            'phase' => $phase,
                            'changes' => $changes,
                            'status' => (string) ($item['status'] ?? $phase),
                        ],
                    ];
                } elseif ($itemType === 'mcp_tool_call' || $itemType === 'web_search') {
                    $normalized[] = [
                        'event' => 'tool',
                        'data' => [
                            'item_id' => $itemId,
                            'phase' => $phase,
                            'tool_type' => $itemType,
                            'name' => (string) ($item['tool'] ?? $item['query'] ?? $itemType),
                            'status' => (string) ($item['status'] ?? $phase),
                        ],
                    ];
                } elseif ($itemType === 'error') {
                    $msg = (string) ($item['message'] ?? 'Codex item error');
                    if (!self::isNonFatalWarning($msg)) {
                        $normalized[] = [
                            'event' => 'error',
                            'data' => ['message' => $msg],
                        ];
                    }
                }
                break;

            case 'agent_message_delta':
            case 'response.output_text.delta':
            case 'delta':
                $delta = (string) ($event['delta'] ?? $event['text'] ?? '');
                if ($delta !== '') {
                    $normalized[] = [
                        'event' => 'assistant_delta',
                        'data' => ['delta' => $delta],
                    ];
                }
                break;

            case 'reasoning_delta':
            case 'response.reasoning_summary_text.delta':
                $delta = (string) ($event['delta'] ?? $event['text'] ?? '');
                if ($delta !== '') {
                    $normalized[] = [
                        'event' => 'reasoning_delta',
                        'data' => ['delta' => $delta],
                    ];
                }
                break;

            case 'turn.completed':
                $normalized[] = [
                    'event' => 'usage',
                    'data' => [
                        'usage' => is_array($event['usage'] ?? null) ? $event['usage'] : [],
                    ],
                ];
                break;

            case 'error':
                $msg = (string) ($event['error']['message'] ?? $event['message'] ?? 'Codex execution error');
                if (!self::isNonFatalWarning($msg)) {
                    $normalized[] = [
                        'event' => 'error',
                        'data' => ['message' => $msg],
                    ];
                }
                break;

            case 'turn.failed':
                $msg = (string) ($event['error']['message'] ?? $event['message'] ?? 'Codex execution failed');
                $normalized[] = [
                    'event' => 'error',
                    'data' => ['message' => $msg],
                ];
                break;

            default:
                if (isset($event['text']) && is_string($event['text']) && $event['text'] !== '') {
                    $normalized[] = [
                        'event' => 'assistant_delta',
                        'data' => ['delta' => $event['text']],
                    ];
                }
                break;
        }

        return $normalized;
    }

    private static function extractText(array $item): string
    {
        if (isset($item['text']) && is_string($item['text'])) {
            return $item['text'];
        }
        if (isset($item['summary']) && is_string($item['summary'])) {
            return $item['summary'];
        }
        if (isset($item['content']) && is_array($item['content'])) {
            $chunks = [];
            foreach ($item['content'] as $part) {
                if (is_string($part)) {
                    $chunks[] = $part;
                } elseif (is_array($part) && isset($part['text']) && is_string($part['text'])) {
                    $chunks[] = $part['text'];
                }
            }
            return implode("\n", $chunks);
        }
        return '';
    }
}
