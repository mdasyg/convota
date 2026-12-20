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
            <strong>Προσοχή ασφάλειας:</strong> Χρησιμοποιείτε ακόμη τον προεπιλεγμένο κωδικό διαχειριστή. Αλλάξτε τον άμεσα.
        </div>
        <a href="<?= url('/auth/change-password') ?>" class="btn btn-warning btn-sm">Αλλαγή κωδικού</a>
    </div>
<?php endif; ?>

<div class="page-header">
    <div>
        <h1>Καλώς ήρθατε στη Γενική Συνέλευση</h1>
        <p class="page-subtitle">
            Επιβεβαιώστε την παρουσία σας, διαχειριστείτε εξουσιοδοτήσεις και ψηφίστε εύκολα με ασφάλεια.
        </p>
    </div>

    <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
        <div class="btn-row">
            <a href="<?= url('/meetings/create') ?>" class="btn btn-primary">+ Νέα συνεδρίαση</a>
            <a href="<?= url('/proposals/create') ?>" class="btn btn-success">+ Νέα ψηφοφορία</a>
            <a href="<?= url('/proxies') ?>" class="btn btn-secondary">Εξουσιοδοτήσεις</a>
        </div>
    <?php elseif (empty($proxyAuth)): ?>
        <div class="btn-row">
            <a href="<?= url('/proxies') ?>" class="btn btn-primary">Παροχή Εξουσιοδότησης</a>
        </div>
    <?php endif; ?>
</div>

<!-- External Email Proxy Session Banner -->
<?php if (!empty($proxyAuth)): ?>
    <div class="help-box" style="margin-bottom: var(--s6); border-left-color: var(--success);">
        <strong>Σύνδεση με Εξουσιοδότηση</strong>
        <p>Εκπροσωπείτε τον φορέα <strong><?= htmlspecialchars($proxyAuth['grantor_org_name']) ?></strong> (<?= htmlspecialchars((string)$proxyAuth['voting_weight']) ?> ψήφος/οι). Μπορείτε να ψηφίσετε απευθείας στις ανοιχτές ψηφοφορίες παρακάτω.</p>
    </div>
<?php endif; ?>

<!-- 3-Step Friendly Onboarding Guide (especially for non-IT users) -->
<?php if (empty($proxyAuth)): ?>
    <section aria-label="Οδηγός 3 βημάτων" class="step-guide">
        <article class="step-card">
            <div class="step-card__head">
                <span class="step-num" aria-hidden="true">1</span>
                <h3>Δηλώστε παρουσία</h3>
            </div>
            <p>Δείτε ποιος εκπροσωπεί τον φορέα σας στη σημερινή συνεδρίαση και ελέγξτε την απαρτία.</p>
            <div class="card-actions">
                <?php if (!empty($activeMeeting)): ?>
                    <a href="<?= url('/meetings/presence?id=' . (int)$activeMeeting['id']) ?>" class="btn btn-secondary btn-sm">Παρουσίες &amp; Απαρτία</a>
                <?php else: ?>
                    <a href="<?= url('/meetings') ?>" class="btn btn-secondary btn-sm">Δείτε τις συνεδριάσεις</a>
                <?php endif; ?>
            </div>
        </article>

        <article class="step-card">
            <div class="step-card__head">
                <span class="step-num" aria-hidden="true">2</span>
                <h3>Δεν μπορείτε να είστε εκεί;</h3>
            </div>
            <p>Δώστε εξουσιοδότηση σε άλλο μέλος ή σε email για μία συνεδρίαση ή για όλο το έτος.</p>
            <div class="card-actions">
                <a href="<?= url('/proxies') ?>" class="btn btn-secondary btn-sm">Παροχή Εξουσιοδότησης</a>
            </div>
        </article>

        <article class="step-card">
            <div class="step-card__head">
                <span class="step-num" aria-hidden="true">3</span>
                <h3>Ψηφίστε με ένα κλικ</h3>
            </div>
            <p>Όταν ανοίξει μια ψηφοφορία, εμφανίζεται παρακάτω. Η ψήφος σας μετράει μαζί με τυχόν εξουσιοδοτήσεις.</p>
            <div class="card-actions">
                <a href="<?= url('/proposals') ?>" class="btn btn-secondary btn-sm">Όλες οι ψηφοφορίες</a>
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
                    <?= $quorumData['is_quorum_reached'] ? '✓ Υπάρχει απαρτία' : 'Εκκρεμεί απαρτία' ?>
                </span>
                <strong>Ενεργή συνεδρίαση: <?= htmlspecialchars($activeMeeting['title']) ?></strong>
            </div>
            <a href="<?= url('/meetings/presence?id=' . (int)$activeMeeting['id']) ?>" class="btn btn-secondary btn-sm">Προβολή παρουσιών →</a>
        </div>

        <div style="font-size: 1.08rem; font-weight: 700; color: var(--primary);">
            <span id="quorum-banner-message"><?= htmlspecialchars($quorumData['status_message']) ?></span>
        </div>

        <div class="progress-bar-container" aria-label="Ποσοστό απαρτίας">
            <div id="quorum-progress-bar" class="progress-bar <?= $quorumData['is_quorum_reached'] ? 'success' : 'warning' ?>" style="width: <?= (float)$quorumData['attendance_percentage'] ?>%;"></div>
        </div>
    </div>
<?php endif; ?>

<!-- Organization Delegation Status & Active Proxy Summary -->
<?php if (!empty($currentOrg) && empty($proxyAuth)): ?>
    <section class="card" style="border-left: 4px solid var(--accent);">
        <div class="card-header">
            <h2>Ο φορέας μου: <?= htmlspecialchars($currentOrg['name']) ?></h2>
            <div class="cluster">
                <?php
                    $ownW = $currentOrg['is_observer'] ? 0.0 : (float)$currentOrg['voting_weight'];
                    $pxW = !empty($effectiveWeight) ? (float)$effectiveWeight['proxy_weight'] : 0.0;
                    $totW = $ownW + $pxW;
                ?>
                <span class="badge badge-info">
                    <?= $pxW > 0 ? "Σύνολο: {$totW} ψήφοι ({$ownW} + {$pxW} από εξουσιοδότηση)" : "Βάρος: {$ownW} " . ($ownW == 1.0 ? 'ψήφος' : 'ψήφοι') ?>
                </span>
                <?php if ($currentOrg['is_observer']): ?>
                    <span class="badge badge-warning">Παρατηρητής</span>
                <?php endif; ?>
                <?php if ($currentOrg['is_president']): ?>
                    <span class="badge badge-president">Προεδρεύων φορέας</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <?php if (!empty($outgoingProxy)): ?>
                <div class="alert alert-warning" style="margin-bottom: 0;">
                    <span>
                        <strong>Ενεργή εξουσιοδότηση:</strong> Έχετε δώσει την ψήφο σας στον/στην <strong><?= htmlspecialchars($outgoingProxy['proxy_name'] ?: $outgoingProxy['proxy_email']) ?></strong>. Για να ψηφίσετε αυτοπροσώπως, πρέπει πρώτα να την αποσύρετε.
                    </span>
                    <a href="<?= url('/proxies') ?>" class="btn btn-secondary btn-sm">Διαχείριση</a>
                </div>
            <?php endif; ?>

            <?php if (!empty($incomingProxies)): ?>
                <div class="alert alert-success" style="margin-bottom: 0;">
                    <span>
                        <strong>Έχετε λάβει <?= count($incomingProxies) ?> <?= count($incomingProxies) === 1 ? 'εξουσιοδότηση' : 'εξουσιοδοτήσεις' ?>:</strong>
                        Όταν ψηφίζετε, προστίθενται αυτόματα οι ψήφοι από:
                        <strong><?= htmlspecialchars(implode(', ', array_column($incomingProxies, 'grantor_org_name'))) ?></strong>.
                    </span>
                    <a href="<?= url('/proxies') ?>" class="btn btn-secondary btn-sm">Λεπτομέρειες</a>
                </div>
            <?php endif; ?>

            <p style="color: var(--text-muted); font-size: 0.92rem;">
                Η ψήφος ανήκει στον φορέα. Ο ορισμένος εκπρόσωπος ψηφίζει εκ μέρους του στη συνεδρίαση.
            </p>
            <div class="btn-row">
                <a href="<?= url('/organizations/portal') ?>" class="btn btn-primary btn-sm">Διαχείριση μελών &amp; κωδικού</a>
                <a href="<?= url('/proxies') ?>" class="btn btn-secondary btn-sm">Εξουσιοδοτήσεις</a>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Active Open Proposals -->
<section class="card">
    <div class="card-header">
        <h2>Ανοιχτές ψηφοφορίες</h2>
        <span class="badge badge-success"><?= count($openProposals) ?> ενεργές</span>
    </div>
    <div class="card-body card-body--flush">
        <?php if (empty($openProposals)): ?>
            <div class="empty-state">
                <span class="empty-state__icon" aria-hidden="true">🗳️</span>
                <div class="empty-state__title">Δεν υπάρχει ανοιχτή ψηφοφορία αυτή τη στιγμή</div>
                <p>Μόλις ο Πρόεδρος ανοίξει μια ψηφοφορία, θα εμφανιστεί εδώ για να συμμετάσχετε.</p>
                <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
                    <a href="<?= url('/proposals/create') ?>" class="btn btn-success btn-sm">+ Δημιουργία ψηφοφορίας</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th>Θέμα ψηφοφορίας</th>
                        <th>Τύπος</th>
                        <th>Συμμετοχή</th>
                        <th>Ο φορέας σας</th>
                        <th class="actions-cell">Ενέργεια</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($openProposals as $p): ?>
                        <tr>
                            <td data-label="Θέμα">
                                <strong><?= htmlspecialchars($p['title']) ?></strong>
                                <?php if (!empty($p['description'])): ?>
                                    <div class="form-text"><?= htmlspecialchars(mb_substr((string)$p['description'], 0, 100, 'UTF-8')) ?><?= mb_strlen((string)$p['description'], 'UTF-8') > 100 ? '…' : '' ?></div>
                                <?php endif; ?>
                                <?php if ($p['timing_mode'] === 'scheduled' && !empty($p['end_time'])): ?>
                                    <div class="form-text">Λήξη: <?= htmlspecialchars($formatDateGr((string)$p['end_time'])) ?></div>
                                <?php endif; ?>
                            </td>
                            <td data-label="Τύπος">
                                <span class="badge <?= $p['is_secret'] ? 'badge-primary' : 'badge-info' ?>">
                                    <?= $p['is_secret'] ? 'Μυστική' : 'Ονομαστική' ?>
                                </span>
                            </td>
                            <td data-label="Συμμετοχή">
                                <strong><?= (int)$p['votes_cast'] ?> από <?= (int)$p['eligible_voters'] ?></strong> φορείς ψήφισαν
                            </td>
                            <td data-label="Κατάσταση">
                                <?php if ($p['has_voted']): ?>
                                    <span class="badge badge-success">✓ Ψηφίσατε</span>
                                    <div class="form-text">Από: <?= htmlspecialchars((string)$p['voted_by']) ?></div>
                                <?php else: ?>
                                    <span class="badge badge-warning">Εκκρεμεί ψήφος</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Ενέργεια" class="actions-cell">
                                <div class="btn-row">
                                    <?php if ($p['has_voted']): ?>
                                        <a href="<?= url('/proposals/monitor?id=' . (int)$p['id']) ?>" class="btn btn-secondary btn-sm">Παρακολούθηση</a>
                                    <?php else: ?>
                                        <a href="<?= url('/proposals/vote?id=' . (int)$p['id']) ?>" class="btn btn-success btn-sm">Ψηφίστε →</a>
                                    <?php endif; ?>

                                    <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
                                        <a href="<?= url('/proposals/monitor?id=' . (int)$p['id']) ?>" class="btn btn-secondary btn-sm">Διαχείριση</a>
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
    <section class="grid-stats" aria-label="Σύνοψη συνέλευσης">
        <div class="stat-box">
            <div class="title">Σύνολο φορέων</div>
            <div class="value"><?= (int)$stats['total_orgs'] ?></div>
        </div>
        <div class="stat-box">
            <div class="title">Φορείς με ψήφο</div>
            <div class="value"><?= (int)$stats['voting_orgs'] ?></div>
        </div>
        <div class="stat-box">
            <div class="title">Ενεργές εξουσιοδοτήσεις</div>
            <div class="value"><?= (int)($stats['active_proxies'] ?? 0) ?></div>
        </div>
        <div class="stat-box">
            <div class="title">Εγγεγραμμένα μέλη</div>
            <div class="value"><?= (int)$stats['total_members'] ?></div>
        </div>
    </section>
<?php endif; ?>
