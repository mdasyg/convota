<?php
$formatDateGr = static function (?string $date): string {
    if (!$date) return '—';
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:\s+(\d{2}:\d{2}))?/', $date, $m)) {
        return "{$m[3]}/{$m[2]}/{$m[1]}" . (!empty($m[4]) ? " {$m[4]}" : '');
    }
    return $date;
};
?>

<?php if (!empty($defaultPasswordWarning)): ?>
    <div class="alert alert-warning" role="alert">
        <div>
            <strong><?= t('Προσοχή ασφάλειας:', 'Security warning:') ?></strong> <?= t('Χρησιμοποιείτε ακόμη τον προεπιλεγμένο κωδικό διαχειριστή. Αλλάξτε τον άμεσα.', 'You are still using the default administrator password. Please change it immediately.') ?>
        </div>
        <a href="<?= url('/auth/change-password') ?>" class="btn btn-warning btn-sm"><?= t('Αλλαγή κωδικού', 'Change Password') ?></a>
    </div>
<?php endif; ?>

<div class="page-header">
    <div>
        <h1><?= t('Καλώς ήρθατε στη Γενική Συνέλευση', 'Welcome to the General Assembly') ?></h1>
        <p class="page-subtitle">
            <?= t('Επιβεβαιώστε την παρουσία σας, διαχειριστείτε εξουσιοδοτήσεις και ψηφίστε εύκολα με ασφάλεια.', 'Confirm your attendance, manage proxy authorizations, and vote easily and securely.') ?>
        </p>
    </div>

    <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
        <div class="btn-row">
            <a href="<?= url('/meetings/create') ?>" class="btn btn-primary">+ <?= t('Νέα συνεδρίαση', 'New Meeting') ?></a>
            <a href="<?= url('/proposals/create') ?>" class="btn btn-success">+ <?= t('Νέα ψηφοφορία', 'New Proposal') ?></a>
            <a href="<?= url('/proxies') ?>" class="btn btn-secondary"><?= t('Εξουσιοδοτήσεις', 'Proxies') ?></a>
        </div>
    <?php elseif (empty($proxyAuth)): ?>
        <div class="btn-row">
            <a href="<?= url('/proxies') ?>" class="btn btn-primary"><?= t('Παροχή Εξουσιοδότησης', 'Grant Proxy') ?></a>
        </div>
    <?php endif; ?>
</div>

<!-- External Email Proxy Session Banner -->
<?php if (!empty($proxyAuth)): ?>
    <div class="help-box" style="margin-bottom: var(--s6); border-left-color: var(--success);">
        <strong><?= t('Σύνδεση με Εξουσιοδότηση', 'Signed in via Proxy Authorization') ?></strong>
        <p><?= t('Εκπροσωπείτε τον φορέα', 'You represent') ?> <strong><?= htmlspecialchars($proxyAuth['grantor_org_name']) ?></strong> (<?= htmlspecialchars((string)$proxyAuth['voting_weight']) ?> <?= t('ψήφος/οι', 'vote(s)') ?>). <?= t('Μπορείτε να ψηφίσετε απευθείας στις ανοιχτές ψηφοφορίες παρακάτω.', 'You can vote directly on the open proposals below.') ?></p>
    </div>
<?php endif; ?>

<!-- 3-Step Friendly Onboarding Guide -->
<?php if (empty($proxyAuth)): ?>
    <section aria-label="<?= t('Οδηγός 3 βημάτων', '3-step guide') ?>" class="step-guide">
        <article class="step-card">
            <div class="step-card__head">
                <span class="step-num" aria-hidden="true">1</span>
                <h3><?= t('Δηλώστε παρουσία', 'Check in') ?></h3>
            </div>
            <p><?= t('Δείτε ποιος εκπροσωπεί τον φορέα σας στη σημερινή συνεδρίαση και ελέγξτε την απαρτία.', 'See who represents your organization at today\'s meeting and check live quorum.') ?></p>
            <div class="card-actions">
                <?php if (!empty($activeMeeting)): ?>
                    <a href="<?= url('/meetings/presence?id=' . (int)$activeMeeting['id']) ?>" class="btn btn-secondary btn-sm"><?= t('Παρουσίες &amp; Απαρτία', 'Attendance &amp; Quorum') ?></a>
                <?php else: ?>
                    <a href="<?= url('/meetings') ?>" class="btn btn-secondary btn-sm"><?= t('Δείτε τις συνεδριάσεις', 'View Meetings') ?></a>
                <?php endif; ?>
            </div>
        </article>

        <article class="step-card">
            <div class="step-card__head">
                <span class="step-num" aria-hidden="true">2</span>
                <h3><?= t('Δεν μπορείτε να είστε εκεί;', 'Cannot attend?') ?></h3>
            </div>
            <p><?= t('Δώστε εξουσιοδότηση σε άλλο μέλος ή σε email για μία συνεδρίαση ή για όλο το έτος.', 'Grant a proxy to another member or an external email for one meeting or a date range.') ?></p>
            <div class="card-actions">
                <a href="<?= url('/proxies') ?>" class="btn btn-secondary btn-sm"><?= t('Παροχή Εξουσιοδότησης', 'Grant Proxy') ?></a>
            </div>
        </article>

        <article class="step-card">
            <div class="step-card__head">
                <span class="step-num" aria-hidden="true">3</span>
                <h3><?= t('Ψηφίστε με ένα κλικ', 'Vote in one click') ?></h3>
            </div>
            <p><?= t('Όταν ανοίξει μια ψηφοφορία, εμφανίζεται παρακάτω. Η ψήφος σας μετράει μαζί με τυχόν εξουσιοδοτήσεις.', 'When a vote opens, it appears below. Your ballot automatically includes any active proxies.') ?></p>
            <div class="card-actions">
                <a href="<?= url('/proposals') ?>" class="btn btn-secondary btn-sm"><?= t('Όλες οι ψηφοφορίες', 'All Proposals') ?></a>
            </div>
        </article>
    </section>
<?php endif; ?>

<!-- Active Meeting Dynamic Quorum Banner -->
<?php if (!empty($activeMeeting) && !empty($quorumData)): ?>
    <div id="live-quorum-monitor" data-meeting-id="<?= (int)$activeMeeting['id'] ?>" class="quorum-banner <?= $quorumData['is_quorum_reached'] ? 'met' : 'unmet' ?>">
        <div class="cluster cluster--between">
            <div class="cluster">
                <span class="badge <?= $quorumData['is_quorum_reached'] ? 'badge-success' : 'badge-warning' ?>">
                    <?= $quorumData['is_quorum_reached'] ? t('✓ Υπάρχει απαρτία', '✓ Quorum met') : t('Εκκρεμεί απαρτία', 'Quorum pending') ?>
                </span>
                <strong><?= t('Ενεργή συνεδρίαση:', 'Active meeting:') ?> <?= htmlspecialchars($activeMeeting['title']) ?></strong>
            </div>
            <a href="<?= url('/meetings/presence?id=' . (int)$activeMeeting['id']) ?>" class="btn btn-secondary btn-sm"><?= t('Προβολή παρουσιών →', 'View attendance →') ?></a>
        </div>

        <div style="font-size: 1.08rem; font-weight: 700; color: var(--primary);">
            <span id="quorum-banner-message"><?= htmlspecialchars($quorumData['status_message']) ?></span>
        </div>

        <div class="progress-bar-container" aria-label="<?= t('Ποσοστό απαρτίας', 'Quorum percentage') ?>">
            <div id="quorum-progress-bar" class="progress-bar <?= $quorumData['is_quorum_reached'] ? 'success' : 'warning' ?>" style="width: <?= (float)$quorumData['attendance_percentage'] ?>%;"></div>
        </div>
    </div>
<?php endif; ?>

<!-- Organization Delegation Status & Active Proxy Summary -->
<?php if (!empty($currentOrg) && empty($proxyAuth)): ?>
    <section class="card" style="border-left: 4px solid var(--accent);">
        <div class="card-header">
            <h2><?= t('Ο φορέας μου:', 'My Organization:') ?> <?= htmlspecialchars($currentOrg['name']) ?></h2>
            <div class="cluster">
                <?php
                    $ownW = $currentOrg['is_observer'] ? 0.0 : (float)$currentOrg['voting_weight'];
                    $pxW = !empty($effectiveWeight) ? (float)$effectiveWeight['proxy_weight'] : 0.0;
                    $totW = $ownW + $pxW;
                ?>
                <span class="badge badge-info">
                    <?php if ($pxW > 0): ?>
                        <?= t("Σύνολο: {$totW} ψήφοι ({$ownW} + {$pxW} από εξουσιοδότηση)", "Total: {$totW} votes ({$ownW} + {$pxW} via proxy)") ?>
                    <?php else: ?>
                        <?= t("Βάρος: {$ownW} " . ($ownW == 1.0 ? 'ψήφος' : 'ψήφοι'), "Weight: {$ownW} " . ($ownW == 1.0 ? 'vote' : 'votes')) ?>
                    <?php endif; ?>
                </span>
                <?php if ($currentOrg['is_observer']): ?>
                    <span class="badge badge-warning"><?= t('Παρατηρητής', 'Observer') ?></span>
                <?php endif; ?>
                <?php if ($currentOrg['is_president']): ?>
                    <span class="badge badge-president"><?= t('Προεδρεύων φορέας', 'Presiding Org') ?></span>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <?php if (!empty($outgoingProxy)): ?>
                <div class="alert alert-warning" style="margin-bottom: 0;">
                    <span>
                        <strong><?= t('Ενεργή εξουσιοδότηση:', 'Active outgoing proxy:') ?></strong> <?= t('Έχετε δώσει την ψήφο σας στον/στην', 'You have delegated your vote to') ?> <strong><?= htmlspecialchars($outgoingProxy['proxy_name'] ?: $outgoingProxy['proxy_email']) ?></strong>. <?= t('Για να ψηφίσετε αυτοπροσώπως, πρέπει πρώτα να την αποσύρετε.', 'To vote directly, please revoke it first.') ?>
                    </span>
                    <a href="<?= url('/proxies') ?>" class="btn btn-secondary btn-sm"><?= t('Διαχείριση', 'Manage') ?></a>
                </div>
            <?php endif; ?>

            <?php if (!empty($incomingProxies)): ?>
                <div class="alert alert-success" style="margin-bottom: 0;">
                    <span>
                        <strong><?= t('Έχετε λάβει ' . count($incomingProxies) . ' ' . (count($incomingProxies) === 1 ? 'εξουσιοδότηση' : 'εξουσιοδοτήσεις') . ':', 'You hold ' . count($incomingProxies) . ' incoming ' . (count($incomingProxies) === 1 ? 'proxy' : 'proxies') . ':') ?></strong>
                        <?= t('Όταν ψηφίζετε, προστίθενται αυτόματα οι ψήφοι από:', 'When you vote, weights are automatically added from:') ?>
                        <strong><?= htmlspecialchars(implode(', ', array_column($incomingProxies, 'grantor_org_name'))) ?></strong>.
                    </span>
                    <a href="<?= url('/proxies') ?>" class="btn btn-secondary btn-sm"><?= t('Λεπτομέρειες', 'Details') ?></a>
                </div>
            <?php endif; ?>

            <p style="color: var(--text-muted); font-size: 0.92rem;">
                <?= t('Η ψήφος ανήκει στον φορέα. Ο ορισμένος εκπρόσωπος ψηφίζει εκ μέρους του στη συνεδρίαση.', 'Voting rights belong to the organization. The designated representative votes on its behalf during the session.') ?>
            </p>
            <div class="btn-row">
                <a href="<?= url('/organizations/portal') ?>" class="btn btn-primary btn-sm"><?= t('Διαχείριση μελών &amp; κωδικού', 'Manage members &amp; key') ?></a>
                <a href="<?= url('/proxies') ?>" class="btn btn-secondary btn-sm"><?= t('Εξουσιοδοτήσεις', 'Proxies') ?></a>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Active Open Proposals -->
<section class="card">
    <div class="card-header">
        <h2><?= t('Ανοιχτές ψηφοφορίες', 'Open Proposals') ?></h2>
        <span class="badge badge-success"><?= count($openProposals) ?> <?= t('ενεργές', 'active') ?></span>
    </div>
    <div class="card-body card-body--flush">
        <?php if (empty($openProposals)): ?>
            <div class="empty-state">
                <span class="empty-state__icon" aria-hidden="true">🗳️</span>
                <div class="empty-state__title"><?= t('Δεν υπάρχει ανοιχτή ψηφοφορία αυτή τη στιγμή', 'No open proposals right now') ?></div>
                <p><?= t('Μόλις ο Πρόεδρος ανοίξει μια ψηφοφορία, θα εμφανιστεί εδώ για να συμμετάσχετε.', 'As soon as the President opens a proposal, it will appear here for you to vote.') ?></p>
                <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
                    <a href="<?= url('/proposals/create') ?>" class="btn btn-success btn-sm">+ <?= t('Δημιουργία ψηφοφορίας', 'Create Proposal') ?></a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th><?= t('Θέμα ψηφοφορίας', 'Proposal') ?></th>
                        <th><?= t('Τύπος', 'Type') ?></th>
                        <th><?= t('Συμμετοχή', 'Turnout') ?></th>
                        <th><?= t('Ο φορέας σας', 'Your Organization') ?></th>
                        <th class="actions-cell"><?= t('Ενέργεια', 'Action') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($openProposals as $p): ?>
                        <tr>
                            <td data-label="<?= t('Θέμα', 'Proposal') ?>">
                                <strong><?= htmlspecialchars($p['title']) ?></strong>
                                <?php if (!empty($p['description'])): ?>
                                    <div class="form-text"><?= htmlspecialchars(mb_substr((string)$p['description'], 0, 100, 'UTF-8')) ?><?= mb_strlen((string)$p['description'], 'UTF-8') > 100 ? '…' : '' ?></div>
                                <?php endif; ?>
                                <?php if ($p['timing_mode'] === 'scheduled' && !empty($p['end_time'])): ?>
                                    <div class="form-text"><?= t('Λήξη:', 'Closes:') ?> <?= htmlspecialchars($formatDateGr((string)$p['end_time'])) ?></div>
                                <?php endif; ?>
                            </td>
                            <td data-label="<?= t('Τύπος', 'Type') ?>">
                                <span class="badge <?= $p['is_secret'] ? 'badge-primary' : 'badge-info' ?>">
                                    <?= $p['is_secret'] ? t('Μυστική', 'Secret') : t('Ονομαστική', 'Open') ?>
                                </span>
                            </td>
                            <td data-label="<?= t('Συμμετοχή', 'Turnout') ?>">
                                <strong><?= (int)$p['votes_cast'] ?> <?= t('από', 'of') ?> <?= (int)$p['eligible_voters'] ?></strong> <?= t('φορείς ψήφισαν', 'orgs voted') ?>
                            </td>
                            <td data-label="<?= t('Κατάσταση', 'Status') ?>">
                                <?php if ($p['has_voted']): ?>
                                    <span class="badge badge-success">✓ <?= t('Ψηφίσατε', 'Voted') ?></span>
                                    <div class="form-text"><?= t('Από:', 'By:') ?> <?= htmlspecialchars((string)$p['voted_by']) ?></div>
                                <?php else: ?>
                                    <span class="badge badge-warning"><?= t('Εκκρεμεί ψήφος', 'Vote pending') ?></span>
                                <?php endif; ?>
                            </td>
                            <td data-label="<?= t('Ενέργεια', 'Action') ?>" class="actions-cell">
                                <div class="btn-row">
                                    <?php if ($p['has_voted']): ?>
                                        <a href="<?= url('/proposals/monitor?id=' . (int)$p['id']) ?>" class="btn btn-secondary btn-sm"><?= t('Παρακολούθηση', 'Monitor') ?></a>
                                    <?php else: ?>
                                        <a href="<?= url('/proposals/vote?id=' . (int)$p['id']) ?>" class="btn btn-success btn-sm"><?= t('Ψηφίστε →', 'Vote →') ?></a>
                                    <?php endif; ?>

                                    <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
                                        <a href="<?= url('/proposals/monitor?id=' . (int)$p['id']) ?>" class="btn btn-secondary btn-sm"><?= t('Διαχείριση', 'Manage') ?></a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>

<!-- Collective Overview Stats (Admin & President) -->
<?php if (!empty($isAdmin) || !empty($isPresident)): ?>
    <section class="grid-stats" aria-label="<?= t('Σύνοψη συνέλευσης', 'Assembly summary') ?>">
        <div class="stat-box">
            <div class="title"><?= t('Σύνολο φορέων', 'Total Organizations') ?></div>
            <div class="value"><?= (int)$stats['total_orgs'] ?></div>
        </div>
        <div class="stat-box">
            <div class="title"><?= t('Φορείς με ψήφο', 'Voting Organizations') ?></div>
            <div class="value"><?= (int)$stats['voting_orgs'] ?></div>
        </div>
        <div class="stat-box">
            <div class="title"><?= t('Ενεργές εξουσιοδοτήσεις', 'Active Proxies') ?></div>
            <div class="value"><?= (int)($stats['active_proxies'] ?? 0) ?></div>
        </div>
        <div class="stat-box">
            <div class="title"><?= t('Εγγεγραμμένα μέλη', 'Registered Members') ?></div>
            <div class="value"><?= (int)$stats['total_members'] ?></div>
        </div>
    </section>
<?php endif; ?>
