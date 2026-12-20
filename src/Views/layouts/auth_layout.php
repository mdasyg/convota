<?php
use Convota\Security\Csrf;
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars(Csrf::getToken(), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="base-url" content="<?= htmlspecialchars(url('/'), ENT_QUOTES, 'UTF-8') ?>">
    <title><?= isset($title) ? htmlspecialchars($title) . ' — ' : '' ?>Είσοδος στο Convota</title>
    <link rel="icon" type="image/svg+xml" href="<?= url('/favicon.svg') ?>">
    <link rel="icon" type="image/x-icon" href="<?= url('/favicon.ico') ?>">
    <link rel="apple-touch-icon" href="<?= url('/apple-touch-icon.png') ?>">
    <link rel="stylesheet" href="<?= url('/assets/css/app.css') ?>">
</head>
<body class="auth-page">
    <main class="auth-card">
        <div class="auth-header">
            <span aria-hidden="true" style="font-size: 2.25rem;">🗳️</span>
            <h1>Convota</h1>
            <p>Γενική Συνέλευση — Παρουσίες, Εξουσιοδοτήσεις &amp; Ψηφοφορίες</p>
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
        <button type="button" data-open-about style="color: #e2e8f0; font-size: 0.9rem; text-decoration: underline; background: transparent; border: none; cursor: pointer; min-height: 2.75rem; padding: 0.5rem 0.75rem; display: inline-flex; align-items: center;">Σχετικά με το Convota</button>
    </footer>

    <!-- Convota About Modal -->
    <div id="convota-about-modal" class="convota-modal" role="dialog" aria-modal="true" aria-labelledby="convota-about-title" hidden style="display: none;">
        <div class="convota-modal-backdrop" data-close-about></div>
        <div class="convota-modal-content">
            <div class="convota-modal-header">
                <div class="cluster">
                    <span aria-hidden="true" style="font-size: 1.85rem;">🗳️</span>
                    <div>
                        <h2 id="convota-about-title" style="font-size: 1.25rem; font-weight: 800; color: var(--primary);">Convota</h2>
                        <p style="font-size: 0.85rem; color: var(--text-muted);">Ψηφίζουμε μαζί — Πλατφόρμα Γενικής Συνέλευσης</p>
                    </div>
                </div>
                <button type="button" class="convota-modal-close" data-close-about aria-label="Κλείσιμο παραθύρου">&times;</button>
            </div>
            <div class="convota-modal-body stack">
                <p style="font-size: 0.92rem; color: var(--text-main);">
                    Ένα απλό και ασφαλές σύστημα για να επιβεβαιώνετε παρουσία, να δίνετε εξουσιοδότηση και να συμμετέχετε σε ψηφοφορίες συνέλευσης χωρίς τεχνικές γνώσεις.
                </p>
                <div class="help-box">
                    <p style="font-weight: 600;">
                        Ιδέα, Αρχιτεκτονική και υλοποίηση: Μηνάς Δασυγένης, Αν. Καθηγητής, Τμήμα Ηλεκτρολόγων Μηχανικών και Μηχανικών Υπολογιστών, Πανεπιστήμιο Δυτικής Μακεδονίας<br>
                        Εργαστήριο Ρομποτικής, Ενσωματωμένων και Ολοκληρωμένων Συστημάτων<br>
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
