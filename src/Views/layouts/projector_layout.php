<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="base-url" content="<?= htmlspecialchars(url('/'), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="app-lang" content="<?= current_lang() ?>">
    <title>Convota — <?= t('Οθόνη Αίθουσας Συνέλευσης', 'Assembly Hall Display') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= url('/favicon.svg') ?>?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= url('/favicon.png') ?>?v=2">
    <link rel="icon" type="image/x-icon" href="<?= url('/favicon.ico') ?>?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= url('/apple-touch-icon.png') ?>?v=2">
    <link rel="stylesheet" href="<?= url('/assets/css/projector.css') ?>">
</head>
<body class="projector-body">
    <div style="display: flex; justify-content: flex-end; margin-bottom: 1rem;">
        <?= lang_switcher_html('projector') ?>
    </div>
    <?= $content ?>
    <script nonce="<?= \Convota\Security\SecurityHeaders::getNonce() ?>" src="<?= url('/assets/js/projector.js') ?>"></script>
</body>

</html>
