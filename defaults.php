<?php
declare(strict_types=1);

return [
    'app_name' => 'Codex-AR',
    'app_version' => '1.1.2',
    'codex_bin' => getenv('CODEX_BIN') ?: 'codex',
    'model' => getenv('CODEX_MODEL') ?: 'auto',
    'available_models' => [
        'auto',
        'gpt-5',
        'codex-mini-latest',
        'o4-mini',
        'o3',
    ],
    'sandbox_mode' => 'workspace-write',
    'full_auto' => false,
    'skip_git_repo_check' => true,
    'json_stream' => true,
    'working_dir' => getenv('CODEX_AR_WORKDIR') ?: (getenv('CODEX_WEB_WORKDIR') ?: (getenv('HOME') ?: getcwd())),
    'theme' => 'dark',
    'font_size' => 'medium',
    'show_reasoning' => true,
    'show_commands' => true,
    'max_upload_size_mb' => 25,
    'allowed_image_mimes' => [
        'image/png',
        'image/jpeg',
        'image/webp',
        'image/gif',
    ],
];
