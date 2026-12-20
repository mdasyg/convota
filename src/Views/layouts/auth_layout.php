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
            <div style="display: flex; justify-content: center; margin-bottom: var(--s2);">
                <?= lang_switcher_html('auth') ?>
            </div>
            <img src="<?= url('/assets/images/convota-logo.svg') ?>?v=2" alt="<?= t('Λογότυπο Convota', 'Convota Logo') ?>" width="72" height="72" class="brand-logo brand-logo--auth">
            <h1>Convota</h1>
            <p><?= t('Γενική Συνέλευση — Παρουσίες, Εξουσιοδοτήσεις &amp; Ψηφοφορίες', 'General Assembly — Presence, Proxies &amp; Voting') ?></p>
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

    <footer style="text-align: center;">
        <button type="button" data-open-about style="color: #e2e8f0; font-size: 0.9rem; text-decoration: underline; background: transparent; border: none; cursor: pointer; min-height: 2.75rem; padding: 0.5rem 0.75rem; display: inline-flex; align-items: center;"><?= t('Σχετικά με το Convota', 'About Convota') ?></button>
    </footer>

    <!-- Convota About Modal -->
    <div id="convota-about-modal" class="convota-modal" role="dialog" aria-modal="true" aria-labelledby="convota-about-title" hidden style="display: none;">
        <div class="convota-modal-backdrop" data-close-about></div>
        <div class="convota-modal-content">
            <div class="convota-modal-header">
                <div class="cluster">
                    <img src="<?= url('/assets/images/convota-logo.svg') ?>?v=2" alt="<?= t('Λογότυπο Convota', 'Convota Logo') ?>" width="48" height="48" class="brand-logo brand-logo--modal">
                    <div>
                        <h2 id="convota-about-title" style="font-size: 1.25rem; font-weight: 800; color: var(--primary);">Convota</h2>
                        <p style="font-size: 0.85rem; color: var(--text-muted);"><?= t('Ψηφίζουμε μαζί — Πλατφόρμα Γενικής Συνέλευσης', 'Voting Together — General Assembly Platform') ?></p>
                    </div>
                </div>
                <button type="button" class="convota-modal-close" data-close-about aria-label="<?= t('Κλείσιμο παραθύρου', 'Close dialog') ?>">&times;</button>
            </div>
            <div class="convota-modal-body stack">
                <p style="font-size: 0.92rem; color: var(--text-main);">
                    <?= t('Ένα απλό και ασφαλές σύστημα για όλους, για να επιβεβαιώνετε παρουσία, να δίνετε εξουσιοδότηση και να συμμετέχετε σε ψηφοφορίες συνέλευσης.', 'A simple and secure system for everyone to confirm attendance, grant proxy authorizations, and participate in assembly voting.') ?>
                </p>
                <div class="help-box">
                    <p style="font-weight: 600;">
                        <?= t('Ιδέα, Αρχιτεκτονική και υλοποίηση: Μηνάς Δασυγένης, Αν. Καθηγητής, Τμήμα Ηλεκτρολόγων Μηχανικών και Μηχανικών Υπολογιστών, Πανεπιστήμιο Δυτικής Μακεδονίας', 'Idea, Architecture & Implementation: Minas Dasygenis, Associate Professor, Dept. of Electrical & Computer Engineering, University of Western Macedonia') ?><br>
                        <?= t('Εργαστήριο Ρομποτικής, Ενσωματωμένων και Ολοκληρωμένων Συστημάτων', 'Laboratory of Robotics, Embedded and Integrated Systems (ROBIS)') ?><br>
                        <a href="http://arch.ece.uowm.gr" target="_blank" rel="noopener">http://arch.ece.uowm.gr</a>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script nonce="<?= \Convota\Security\SecurityHeaders::getNonce() ?>" src="<?= url('/assets/js/app.js') ?>" defer></script>
    <?php if (isset($_GET['uiaudit'])): ?>
        <script nonce="<?= \Convota\Security\SecurityHeaders::getNonce() ?>" src="<?= url('/assets/js/dev/ui_audit.js') ?>" defer></script>
    <?php endif; ?>
</body>
</html>
