<?php
declare(strict_types=1);

class Config
{
    private static ?array $cache = null;

    public static function defaults(): array
    {
        return require APP_ROOT . '/config/defaults.php';
    }

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $defaults = self::defaults();
        $saved = [];

        if (is_file(CONFIG_FILE)) {
            $raw = file_get_contents(CONFIG_FILE);
            if ($raw !== false) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $saved = $decoded;
                }
            }
        }

        $merged = array_merge($defaults, $saved);

        if (empty($merged['working_dir']) || !is_dir((string) $merged['working_dir'])) {
            $fallback = getenv('CODEX_AR_WORKDIR') ?: (getenv('CODEX_WEB_WORKDIR') ?: (getenv('HOME') ?: getcwd()));
            $merged['working_dir'] = is_dir((string) $fallback) ? $fallback : APP_ROOT;
        }

        $currentModel = trim((string) ($merged['model'] ?? ''));
        if ($currentModel === '' || strtolower($currentModel) === 'gpt-5-codex') {
            $merged['model'] = 'auto';
        }

        if (!is_array($merged['available_models']) || empty($merged['available_models'])) {
            $merged['available_models'] = $defaults['available_models'];
        } else {
            $cleanedModels = [];
            foreach ($merged['available_models'] as $m) {
                $m = trim((string) $m);
                if ($m !== '' && strtolower($m) !== 'gpt-5-codex') {
                    $cleanedModels[] = $m;
                }
            }
            if (!in_array('auto', $cleanedModels, true)) {
                array_unshift($cleanedModels, 'auto');
            }
            $merged['available_models'] = array_values(array_unique($cleanedModels));
        }

        self::$cache = $merged;
        return $merged;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        return $all[$key] ?? $default;
    }

    public static function update(array $input): array
    {
        $current = self::all();
        $allowedKeys = [
            'codex_bin',
            'model',
            'available_models',
            'sandbox_mode',
            'full_auto',
            'skip_git_repo_check',
            'json_stream',
            'working_dir',
            'theme',
            'font_size',
            'show_reasoning',
            'show_commands',
            'custom_instructions',
        ];

        foreach ($allowedKeys as $key) {
            if (!array_key_exists($key, $input)) {
                continue;
            }
            $value = $input[$key];

            switch ($key) {
                case 'full_auto':
                case 'skip_git_repo_check':
                case 'json_stream':
                case 'show_reasoning':
                case 'show_commands':
                    $current[$key] = (bool) $value;
                    break;

                case 'sandbox_mode':
                    $valid = ['read-only', 'workspace-write', 'danger-full-access'];
                    if (in_array($value, $valid, true)) {
                        $current[$key] = $value;
                    }
                    break;

                case 'theme':
                    $valid = ['dark', 'amoled', 'light'];
                    if (in_array($value, $valid, true)) {
                        $current[$key] = $value;
                    }
                    break;

                case 'font_size':
                    $valid = ['small', 'medium', 'large'];
                    if (in_array($value, $valid, true)) {
                        $current[$key] = $value;
                    }
                    break;

                case 'working_dir':
                    $dir = trim((string) $value);
                    if ($dir !== '' && is_dir($dir)) {
                        $real = realpath($dir);
                        $current[$key] = $real !== false ? $real : $dir;
                    }
                    break;

                case 'available_models':
                    if (is_array($value)) {
                        $clean = array_values(array_unique(array_filter(array_map(
                            static fn($m) => trim((string) $m),
                            $value
                        ), static fn($m) => $m !== '' && strtolower($m) !== 'gpt-5-codex')));
                        if (!in_array('auto', $clean, true)) {
                            array_unshift($clean, 'auto');
                        }
                        if (!empty($clean)) {
                            $current[$key] = $clean;
                        }
                    }
                    break;

                case 'model':
                    $model = trim((string) $value);
                    if ($model === '' || strtolower($model) === 'gpt-5-codex') {
                        $model = 'auto';
                    }
                    $current['model'] = $model;
                    if (!in_array($model, $current['available_models'], true)) {
                        array_unshift($current['available_models'], $model);
                    }
                    break;

                case 'codex_bin':
                    $bin = trim((string) $value);
                    if ($bin !== '') {
                        $current['codex_bin'] = $bin;
                    }
                    break;

                case 'custom_instructions':
                    $current[$key] = trim((string) $value);
                    break;
            }
        }

        self::$cache = $current;
        file_put_contents(
            CONFIG_FILE,
            json_encode($current, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );

        return $current;
    }
}
