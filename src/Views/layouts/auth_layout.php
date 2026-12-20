<?php
use Convota\Security\Csrf;
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars(Csrf::getToken(), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="base-url" content="<?= htmlspecialchars(url('/'), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="app-lang" content="<?= current_lang() ?>">
    <title><?= isset($title) ? htmlspecialchars($title) . ' — ' : '' ?><?= t('Είσοδος στο Convota', 'Sign in to Convota') ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= url('/favicon.svg') ?>?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= url('/favicon.png') ?>?v=2">
    <link rel="icon" type="image/x-icon" href="<?= url('/favicon.ico') ?>?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= url('/apple-touch-icon.png') ?>?v=2">
    <link rel="stylesheet" href="<?= url('/assets/css/app.css') ?>">
</head>
<body class="auth-page">
    <main class="auth-card">
        <div class="auth-header">
            <div class="auth-top-row">
                <div class="auth-brand">
                    <img src="<?= url('/assets/images/convota-logo.svg') ?>?v=2" alt="<?= t('Λογότυπο Convota', 'Convota Logo') ?>" width="56" height="56" class="brand-logo brand-logo--auth">
                    <div>
                        <h1>Convota</h1>
                        <p class="auth-subtitle"><?= t('Γενική Συνέλευση — Παρουσίες, Εξουσιοδοτήσεις &amp; Ψηφοφορίες', 'General Assembly — Presence, Proxies &amp; Voting') ?></p>
                    </div>
                </div>
                <div class="auth-lang-wrap">
                    <?= lang_switcher_html('auth') ?>
                </div>
            </div>
            <div class="help-box auth-help-box">
                <strong><?= t('Δεν ξέρετε ποια καρτέλα να διαλέξετε;', 'Not sure which tab to choose?') ?></strong>
                <p><?= t('Χρησιμοποιήστε <strong>Με Email</strong> για προσωπικό λογαριασμό ή <strong>Κωδικό Φορέα</strong> για κοινή πρόσβαση. Αν λάβατε σύνδεσμο εξουσιοδότησης στο email σας, πατήστε τον απευθείας από το μήνυμα.', 'Use <strong>With Email</strong> for a personal account or <strong>Organization Key</strong> for shared access. If you received a proxy link by email, click it directly from that message.') ?></p>
            </div>
        </div>
        <div class="auth-body">
            <?php if (!empty($flash)): ?>
                <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>" role="<?= $flash['type'] === 'danger' ? 'alert' : 'status' ?>">
                    <span><?= htmlspecialchars($flash['message']) ?></span>
                </div>
            <?php endif; ?>

            <?= $content ?>
        </div>
    </main>

    <footer class="auth-footer">
        <button type="button" data-open-about class="auth-about-btn"><?= t('Σχετικά με το Convota', 'About Convota') ?></button>
    </footer>

    <?php require __DIR__ . '/../partials/about_modal.php'; ?>

    <script nonce="<?= \Convota\Security\SecurityHeaders::getNonce() ?>" src="<?= url('/assets/js/app.js') ?>" defer></script>
    <?php if (isset($_GET['uiaudit'])): ?>
        <script nonce="<?= \Convota\Security\SecurityHeaders::getNonce() ?>" src="<?= url('/assets/js/dev/ui_audit.js') ?>" defer></script>
    <?php endif; ?>
</body>
</html>
