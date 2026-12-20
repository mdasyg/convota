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

$roleLabel = t('Μέλος', 'Member');
if (!empty($currentUser)) {
    $roleLabel = match ($currentUser['system_role']) {
        'admin' => t('Διαχειριστής', 'Admin'),
        'president' => t('Πρόεδρος', 'President'),
        default => t('Μέλος', 'Member')
    };
}
?>
<!DOCTYPE html>
<html lang="<?= current_lang() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars(Csrf::getToken(), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="base-url" content="<?= htmlspecialchars(url('/'), ENT_QUOTES, 'UTF-8') ?>">
    <meta name="app-lang" content="<?= current_lang() ?>">
    <title><?= isset($title) ? htmlspecialchars($title) . ' — ' : '' ?>Convota</title>
    <link rel="icon" type="image/svg+xml" href="<?= url('/favicon.svg') ?>?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= url('/favicon.png') ?>?v=2">
    <link rel="icon" type="image/x-icon" href="<?= url('/favicon.ico') ?>?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= url('/apple-touch-icon.png') ?>?v=2">
    <link rel="stylesheet" href="<?= url('/assets/css/app.css') ?>">
</head>
<body>
    <a href="#main-content" class="skip-link"><?= t('Μετάβαση στο κυρίως περιεχόμενο', 'Skip to main content') ?></a>

    <header class="navbar">
        <a href="<?= url('/dashboard') ?>" class="navbar-brand">
            <img src="<?= url('/assets/images/convota-logo.svg') ?>?v=2" alt="" width="34" height="34" class="brand-logo brand-logo--nav" aria-hidden="true">
            <span>Convota</span>
        </a>

        <nav aria-label="<?= t('Κύριο μενού', 'Main navigation') ?>">
            <ul class="navbar-nav">
                <li><a href="<?= url('/dashboard') ?>" class="nav-link<?= $isNavActive('/dashboard') ?>"><?= t('Αρχική', 'Dashboard') ?></a></li>

                <?php if (!empty($currentUser) && in_array($currentUser['system_role'], ['admin', 'president'], true)): ?>
                    <li><a href="<?= url('/meetings') ?>" class="nav-link<?= $isNavActive('/meetings') ?>"><?= t('Συνεδριάσεις', 'Meetings') ?></a></li>
                    <li><a href="<?= url('/proposals') ?>" class="nav-link<?= $isNavActive('/proposals') ?>"><?= t('Ψηφοφορίες', 'Proposals') ?></a></li>
                    <li><a href="<?= url('/proxies') ?>" class="nav-link<?= $isNavActive('/proxies') ?>"><?= t('Εξουσιοδοτήσεις', 'Proxies') ?></a></li>
                    <li><a href="<?= url('/organizations') ?>" class="nav-link<?= $isNavActive('/organizations') ?>"><?= t('Φορείς', 'Organizations') ?></a></li>
                    <li><a href="<?= url('/csv') ?>" class="nav-link<?= $isNavActive('/csv') ?>"><?= t('Εισαγωγή λίστας', 'CSV Import') ?></a></li>
                    <?php if ($currentUser['system_role'] === 'admin'): ?>
                        <li><a href="<?= url('/audit') ?>" class="nav-link<?= $isNavActive('/audit') ?>"><?= t('Ιστορικό', 'Audit') ?></a></li>
                    <?php endif; ?>
                <?php elseif (!empty($proxyAuth)): ?>
                    <li><a href="<?= url('/proxies') ?>" class="nav-link<?= $isNavActive('/proxies') ?>"><?= t('Η εξουσιοδότησή μου', 'My Proxy') ?></a></li>
                <?php else: ?>
                    <li><a href="<?= url('/proxies') ?>" class="nav-link<?= $isNavActive('/proxies') ?>"><?= t('Εξουσιοδοτήσεις', 'Proxies') ?></a></li>
                    <?php if (!empty($currentUser['organization_id']) || !empty($orgAuth['organization_id'])): ?>
                        <li><a href="<?= url('/organizations/portal') ?>" class="nav-link<?= $isNavActive('/organizations/portal') ?>"><?= t('Ο φορέας μου', 'My Organization') ?></a></li>
                    <?php endif; ?>
                <?php endif; ?>

                <li><a href="<?= url('/proposals/verify-receipt') ?>" class="nav-link<?= $isNavActive('/proposals/verify-receipt') ?>"><?= t('Έλεγχος ψήφου', 'Verify Receipt') ?></a></li>

                <li class="nav-lang"><?= lang_switcher_html('nav') ?></li>

                <?php if (!empty($currentUser)): ?>
                    <li class="nav-user">
                        <span><?= htmlspecialchars($currentUser['name']) ?></span>
                        <span class="badge"><?= htmlspecialchars($roleLabel) ?></span>
                    </li>
                    <li><a href="<?= url('/logout') ?>" class="btn btn-secondary btn-sm"><?= t('Έξοδος', 'Sign Out') ?></a></li>
                <?php elseif (!empty($orgAuth)): ?>
                    <li class="nav-user">
                        <span><?= htmlspecialchars($orgAuth['organization_name']) ?></span>
                        <span class="badge"><?= t('Κωδικός φορέα', 'Org Key') ?></span>
                    </li>
                    <li><a href="<?= url('/logout') ?>" class="btn btn-secondary btn-sm"><?= t('Έξοδος', 'Sign Out') ?></a></li>
                <?php elseif (!empty($proxyAuth)): ?>
                    <li class="nav-user">
                        <span><?= htmlspecialchars($proxyAuth['proxy_name']) ?></span>
                        <span class="badge"><?= t('Εξουσιοδοτημένος', 'Proxy') ?></span>
                    </li>
                    <li><a href="<?= url('/logout') ?>" class="btn btn-secondary btn-sm"><?= t('Έξοδος', 'Sign Out') ?></a></li>
                <?php else: ?>
                    <li><a href="<?= url('/login') ?>" class="btn btn-secondary btn-sm"><?= t('Είσοδος', 'Sign In') ?></a></li>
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
                <a href="<?= url('/auth/change-password') ?>"><?= t('Αλλαγή κωδικού', 'Change Password') ?></a>
            <?php endif; ?>
            <span aria-hidden="true">·</span>
            <a href="<?= url('/docs/ODIGOS_MELON_EL.pdf') ?>" target="_blank" rel="noopener"><?= t('Οδηγός Μελών (PDF)', 'Member Guide (PDF)') ?></a>
            <?php if (!empty($currentUser) && in_array($currentUser['system_role'], ['admin', 'president'], true)): ?>
                <span aria-hidden="true">·</span>
                <a href="<?= url('/docs/ODIGOS_DIACHEIRISTON_EL.pdf') ?>" target="_blank" rel="noopener"><?= t('Οδηγός Διαχειριστών (PDF)', 'Admin Guide (PDF)') ?></a>
                <span aria-hidden="true">·</span>
                <a href="<?= url('/docs/API_M2M.md') ?>" target="_blank" rel="noopener">API / M2M</a>
            <?php endif; ?>
        </div>
        <p style="font-size: 0.85rem;"><?= t('Εύκολο και ασφαλές σύστημα Γενικής Συνέλευσης, παρουσιών, εξουσιοδοτήσεων και ψηφοφοριών.', 'Simple and secure General Assembly, presence, proxy authorization, and voting platform.') ?></p>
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
                <div>
                    <h3 style="font-size: 0.98rem; font-weight: 700; color: var(--primary); margin-bottom: 0.25rem;"><?= t('Τι είναι το Convota;', 'What is Convota?') ?></h3>
                    <p style="font-size: 0.92rem; color: var(--text-main);">
                        <?= t('Το Convota είναι ένα απλό και αξιόπιστο σύστημα για τη διαχείριση συνελεύσεων, την καταγραφή παρουσιών και απαρτίας, την παροχή εξουσιοδοτήσεων και τη διεξαγωγή μυστικών ή ονομαστικών ψηφοφοριών.', 'Convota is a simple, reliable system for managing assemblies, tracking attendance and quorum, handling proxy authorizations, and running secret or roll-call votes.') ?>
                    </p>
                </div>
                <div>
                    <h3 style="font-size: 0.98rem; font-weight: 700; color: var(--primary); margin-bottom: 0.25rem;"><?= t('Προέλευση ονόματος', 'Name Origin') ?></h3>
                    <p style="font-size: 0.92rem; color: var(--text-main);">
                        <?= t('Από το λατινικό <em>con-</em> (μαζί) + <em>vota</em> (ψήφοι) → <strong>Ψηφίζουμε μαζί</strong>.', 'From Latin <em>con-</em> (together) + <em>vota</em> (votes) → <strong>Voting together</strong>.') ?>
                    </p>
                </div>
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
