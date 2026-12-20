<?php
use Convota\Security\Csrf;

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
if (!empty($basePath) && str_starts_with($currentPath, $basePath)) {
    $currentPath = substr($currentPath, strlen($basePath)) ?: '/';
}
$isNavActive = static function (string $prefix) use ($currentPath): string {
    if ($prefix === '/dashboard') {
        return ($currentPath === '/' || $currentPath === '/dashboard') ? ' active' : '';
    }
    return str_starts_with($currentPath, $prefix) ? ' active' : '';
};

$roleLabel = 'Μέλος';
if (!empty($currentUser)) {
    $roleLabel = match ($currentUser['system_role']) {
        'admin' => 'Διαχειριστής',
        'president' => 'Πρόεδρος',
        default => 'Μέλος'
    };
}
?>
<!DOCTYPE html>
<html lang="el">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars(Csrf::getToken(), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="base-url" content="<?= htmlspecialchars(url('/'), ENT_QUOTES, 'UTF-8') ?>">
    <title><?= isset($title) ? htmlspecialchars($title) . ' — ' : '' ?>Convota</title>
    <link rel="icon" type="image/svg+xml" href="<?= url('/favicon.svg') ?>?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= url('/favicon.png') ?>?v=2">
    <link rel="icon" type="image/x-icon" href="<?= url('/favicon.ico') ?>?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= url('/apple-touch-icon.png') ?>?v=2">
    <link rel="stylesheet" href="<?= url('/assets/css/app.css') ?>">
</head>
<body>
    <a href="#main-content" class="skip-link">Μετάβαση στο κυρίως περιεχόμενο</a>

    <header class="navbar">
        <a href="<?= url('/dashboard') ?>" class="navbar-brand">
            <img src="<?= url('/assets/images/convota-logo.svg') ?>?v=2" alt="" width="34" height="34" class="brand-logo brand-logo--nav" aria-hidden="true">
            <span>Convota</span>
        </a>

        <nav aria-label="Κύριο μενού">
            <ul class="navbar-nav">
                <li><a href="<?= url('/dashboard') ?>" class="nav-link<?= $isNavActive('/dashboard') ?>">Αρχική</a></li>

                <?php if (!empty($currentUser) && in_array($currentUser['system_role'], ['admin', 'president'], true)): ?>
                    <li><a href="<?= url('/meetings') ?>" class="nav-link<?= $isNavActive('/meetings') ?>">Συνεδριάσεις</a></li>
                    <li><a href="<?= url('/proposals') ?>" class="nav-link<?= $isNavActive('/proposals') ?>">Ψηφοφορίες</a></li>
                    <li><a href="<?= url('/proxies') ?>" class="nav-link<?= $isNavActive('/proxies') ?>">Εξουσιοδοτήσεις</a></li>
                    <li><a href="<?= url('/organizations') ?>" class="nav-link<?= $isNavActive('/organizations') ?>">Φορείς</a></li>
                    <li><a href="<?= url('/csv') ?>" class="nav-link<?= $isNavActive('/csv') ?>">Εισαγωγή λίστας</a></li>
                    <?php if ($currentUser['system_role'] === 'admin'): ?>
                        <li><a href="<?= url('/audit') ?>" class="nav-link<?= $isNavActive('/audit') ?>">Ιστορικό</a></li>
                    <?php endif; ?>
                <?php elseif (!empty($proxyAuth)): ?>
                    <li><a href="<?= url('/proxies') ?>" class="nav-link<?= $isNavActive('/proxies') ?>">Η εξουσιοδότησή μου</a></li>
                <?php else: ?>
                    <li><a href="<?= url('/proxies') ?>" class="nav-link<?= $isNavActive('/proxies') ?>">Εξουσιοδοτήσεις</a></li>
                    <?php if (!empty($currentUser['organization_id']) || !empty($orgAuth['organization_id'])): ?>
                        <li><a href="<?= url('/organizations/portal') ?>" class="nav-link<?= $isNavActive('/organizations/portal') ?>">Ο φορέας μου</a></li>
                    <?php endif; ?>
                <?php endif; ?>

                <li><a href="<?= url('/proposals/verify-receipt') ?>" class="nav-link<?= $isNavActive('/proposals/verify-receipt') ?>">Έλεγχος ψήφου</a></li>

                <?php if (!empty($currentUser)): ?>
                    <li class="nav-user">
                        <span><?= htmlspecialchars($currentUser['name']) ?></span>
                        <span class="badge"><?= htmlspecialchars($roleLabel) ?></span>
                    </li>
                    <li><a href="<?= url('/logout') ?>" class="btn btn-secondary btn-sm">Έξοδος</a></li>
                <?php elseif (!empty($orgAuth)): ?>
                    <li class="nav-user">
                        <span><?= htmlspecialchars($orgAuth['organization_name']) ?></span>
                        <span class="badge">Κωδικός φορέα</span>
                    </li>
                    <li><a href="<?= url('/logout') ?>" class="btn btn-secondary btn-sm">Έξοδος</a></li>
                <?php elseif (!empty($proxyAuth)): ?>
                    <li class="nav-user">
                        <span><?= htmlspecialchars($proxyAuth['proxy_name']) ?></span>
                        <span class="badge">Εξουσιοδοτημένος</span>
                    </li>
                    <li><a href="<?= url('/logout') ?>" class="btn btn-secondary btn-sm">Έξοδος</a></li>
                <?php else: ?>
                    <li><a href="<?= url('/login') ?>" class="btn btn-secondary btn-sm">Είσοδος</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>

    <main id="main-content" class="container">
        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>" role="<?= $flash['type'] === 'danger' ? 'alert' : 'status' ?>" aria-live="polite">
                <span><?= htmlspecialchars($flash['message']) ?></span>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>

    <footer class="footer">
        <div class="cluster" style="justify-content: center; gap: 0.75rem; margin-bottom: 0.35rem; flex-wrap: wrap;">
            <button type="button" class="btn-ghost" data-open-about style="font-weight: 700; color: var(--primary); text-decoration: underline; border: none; background: transparent; cursor: pointer; padding: 0.25rem 0.5rem; min-height: 2rem; display: inline-flex; align-items: center;">Convota</button>
            <?php if (!empty($currentUser)): ?>
                <span aria-hidden="true">·</span>
                <a href="<?= url('/auth/change-password') ?>">Αλλαγή κωδικού</a>
            <?php endif; ?>
            <span aria-hidden="true">·</span>
            <a href="<?= url('/docs/ODIGOS_MELON_EL.pdf') ?>" target="_blank" rel="noopener">Οδηγός Μελών (PDF)</a>
            <?php if (!empty($currentUser) && in_array($currentUser['system_role'], ['admin', 'president'], true)): ?>
                <span aria-hidden="true">·</span>
                <a href="<?= url('/docs/ODIGOS_DIACHEIRISTON_EL.pdf') ?>" target="_blank" rel="noopener">Οδηγός Διαχειριστών (PDF)</a>
                <span aria-hidden="true">·</span>
                <a href="<?= url('/docs/API_M2M.md') ?>" target="_blank" rel="noopener">API / M2M</a>
            <?php endif; ?>
        </div>
        <p style="font-size: 0.85rem;">Εύκολο και ασφαλές σύστημα Γενικής Συνέλευσης, παρουσιών, εξουσιοδοτήσεων και ψηφοφοριών.</p>
    </footer>

    <!-- Convota About Modal -->
    <div id="convota-about-modal" class="convota-modal" role="dialog" aria-modal="true" aria-labelledby="convota-about-title" hidden style="display: none;">
        <div class="convota-modal-backdrop" data-close-about></div>
        <div class="convota-modal-content">
            <div class="convota-modal-header">
                <div class="cluster">
                    <img src="<?= url('/assets/images/convota-logo.svg') ?>?v=2" alt="Λογότυπο Convota" width="48" height="48" class="brand-logo brand-logo--modal">
                    <div>
                        <h2 id="convota-about-title" style="font-size: 1.25rem; font-weight: 800; color: var(--primary);">Convota</h2>
                        <p style="font-size: 0.85rem; color: var(--text-muted);">Ψηφίζουμε μαζί — Πλατφόρμα Γενικής Συνέλευσης</p>
                    </div>
                </div>
                <button type="button" class="convota-modal-close" data-close-about aria-label="Κλείσιμο παραθύρου">&times;</button>
            </div>
            <div class="convota-modal-body stack">
                <div>
                    <h3 style="font-size: 0.98rem; font-weight: 700; color: var(--primary); margin-bottom: 0.25rem;">Τι είναι το Convota;</h3>
                    <p style="font-size: 0.92rem; color: var(--text-main);">
                        Το Convota είναι ένα απλό και αξιόπιστο σύστημα για τη διαχείριση συνελεύσεων, την καταγραφή παρουσιών και απαρτίας, την παροχή εξουσιοδοτήσεων και τη διεξαγωγή μυστικών ή ονομαστικών ψηφοφοριών.
                    </p>
                </div>
                <div>
                    <h3 style="font-size: 0.98rem; font-weight: 700; color: var(--primary); margin-bottom: 0.25rem;">Προέλευση ονόματος</h3>
                    <p style="font-size: 0.92rem; color: var(--text-main);">
                        Από το λατινικό <em>con-</em> (μαζί) + <em>vota</em> (ψήφοι) → <strong>Ψηφίζουμε μαζί</strong>.
                    </p>
                </div>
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
