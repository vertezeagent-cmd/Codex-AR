<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';

$config = Config::all();
$theme = in_array($config['theme'] ?? 'dark', ['dark', 'amoled', 'light'], true) ? $config['theme'] : 'dark';
$fontSize = in_array($config['font_size'] ?? 'medium', ['small', 'medium', 'large'], true) ? $config['font_size'] : 'medium';
?><!DOCTYPE html>
<html lang="en" data-theme="<?php echo htmlspecialchars($theme, ENT_QUOTES, 'UTF-8'); ?>" data-font-size="<?php echo htmlspecialchars($fontSize, ENT_QUOTES, 'UTF-8'); ?>">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, interactive-widget=resizes-content" />
    <meta name="theme-color" content="#0d0f12" />
    <title><?php echo htmlspecialchars((string) $config['app_name'], ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="icon" type="image/svg+xml" href="/assets/icons/favicon.svg" />
    <link rel="stylesheet" href="/assets/css/app.css" />
</head>
<body>
    <div id="appShell" class="app-shell">
        <?php require __DIR__ . '/templates/sidebar.php'; ?>

        <div class="main-column">
            <?php require __DIR__ . '/templates/header.php'; ?>
            <?php require __DIR__ . '/templates/chat.php'; ?>
            <?php require __DIR__ . '/templates/composer.php'; ?>
        </div>
    </div>

    <?php require __DIR__ . '/templates/modals.php'; ?>

    <script>
        window.CODEX_BOOTSTRAP = <?php echo json_encode([
            'config' => $config,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>;
    </script>
    <script src="/assets/js/markdown.js"></script>
    <script src="/assets/js/app.js"></script>
</body>
</html>
