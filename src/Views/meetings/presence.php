<?php
use Convota\Security\Csrf;

$meetingStatusLabel = match ($meeting['status']) {
    'draft' => t('Πρόχειρη', 'Draft'),
    'registration' => t('Σε εγγραφή παρουσιών', 'Registration open'),
    'in_session' => t('Σε εξέλιξη', 'In session'),
    'concluded' => t('Ολοκληρώθηκε', 'Concluded'),
    default => $meeting['status']
};
?>
<div class="page-header">
    <div>
        <h1><?= htmlspecialchars($meeting['title']) ?></h1>
        <p class="page-subtitle">
            <?= htmlspecialchars($meeting['scheduled_at']) ?> UTC | <?= htmlspecialchars($meeting['location'] ?? t('Διαδικτυακά', 'Online')) ?>
        </p>
    </div>

    <div class="btn-row">
        <a href="<?= url('/proxies') ?>" class="btn btn-secondary"><?= t('Εξουσιοδοτήσεις', 'Proxies') ?></a>
        <a href="<?= url('/meetings/export-csv?id=' . (int)$meeting['id']) ?>" class="btn btn-secondary"><?= t('Εξαγωγή παρουσιών', 'Export Attendance') ?></a>

        <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
            <?php
                $unconfiguredCount = 0;
                foreach ($roster as $r) {
                    if (empty($r['is_present']) && empty($r['proxy_outgoing'])) {
                        $unconfiguredCount++;
                    }
                }
            ?>
            <?php if ($unconfiguredCount > 0): ?>
                <form action="<?= url('/meetings/send-presence-reminders') ?>" method="POST">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="meeting_id" value="<?= (int)$meeting['id'] ?>">
                    <button type="submit" class="btn btn-warning" onclick="return confirm('<?= t("Αποστολή υπενθύμισης παρουσίας σε {$unconfiguredCount} φορείς που δεν έχουν δηλώσει εκπρόσωπο;", "Send attendance reminder to {$unconfiguredCount} organizations with no representative yet?") ?>');">
                        <?= t('Υπενθύμιση σε απόντες', 'Remind Absent') ?> (<?= $unconfiguredCount ?>)
                    </button>
                </form>
            <?php endif; ?>

            <form action="<?= url('/meetings/status') ?>" method="POST">
                <?= Csrf::field() ?>
                <input type="hidden" name="id" value="<?= (int)$meeting['id'] ?>">

                <?php if ($meeting['status'] === 'draft'): ?>
                    <button type="submit" name="status" value="registration" class="btn btn-warning"><?= t('Άνοιγμα εγγραφών', 'Open Registration') ?></button>
                <?php elseif ($meeting['status'] === 'registration'): ?>
                    <button type="submit" name="status" value="in_session" class="btn btn-success"><?= t('Έναρξη συνεδρίασης', 'Start Session') ?></button>
                <?php elseif ($meeting['status'] === 'in_session'): ?>
                    <button type="submit" name="status" value="concluded" class="btn btn-danger" onclick="return confirm('<?= t('Να κλείσει οριστικά η συνεδρίαση;', 'Conclude this meeting?') ?>');"><?= t('Λήξη συνεδρίασης', 'Conclude Meeting') ?></button>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>
</div>

<!-- Dynamic Quorum Banner -->
<div id="live-quorum-monitor" data-meeting-id="<?= (int)$meeting['id'] ?>" class="quorum-banner <?= $quorum['is_quorum_reached'] ? 'met' : 'unmet' ?>">
    <div class="cluster cluster--between">
        <div class="cluster">
            <span class="badge <?= $quorum['is_quorum_reached'] ? 'badge-success' : 'badge-warning' ?>">
                <?= $quorum['is_quorum_reached'] ? t('✓ Υπάρχει απαρτία', '✓ Quorum met') : t('Εκκρεμεί απαρτία', 'Quorum pending') ?>
            </span>
            <span class="form-text"><?= t('Απαιτούμενο όριο:', 'Required threshold:') ?> <?= htmlspecialchars((string)$quorum['quorum_threshold']) ?>%</span>
        </div>
        <span class="badge badge-secondary"><?= htmlspecialchars($meetingStatusLabel) ?></span>
    </div>

    <div style="font-size: 1.2rem; font-weight: 800; color: var(--primary);">
        <span id="quorum-banner-message"><?= htmlspecialchars($quorum['status_message']) ?></span>
    </div>

    <div class="progress-bar-container">
        <div id="quorum-progress-bar" class="progress-bar <?= $quorum['is_quorum_reached'] ? 'success' : 'warning' ?>" style="width: <?= (float)$quorum['attendance_percentage'] ?>%;"></div>
    </div>
</div>

<!-- Presidium Quick Check-in -->
<?php if (!empty($isAdmin) || !empty($isPresident)): ?>
    <section class="card">
        <div class="card-header">
            <h2><?= t('Γρήγορη καταγραφή παρουσίας (Προεδρείο)', 'Quick Check-in (Presidium)') ?></h2>
        </div>
        <div class="card-body">
            <form action="<?= url('/meetings/set-presence') ?>" method="POST">
                <?= Csrf::field() ?>
                <input type="hidden" name="meeting_id" value="<?= (int)$meeting['id'] ?>">

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="rollcall_org_select"><?= t('Επιλογή φορέα', 'Select organization') ?></label>
                        <select name="organization_id" id="rollcall_org_select" class="form-control" required onchange="updateMemberOptions(this.value)">
                            <option value="">— <?= t('Επιλέξτε φορέα', 'Select organization') ?> —</option>
                            <?php foreach ($allOrgs as $o): ?>
                                <option value="<?= (int)$o['id'] ?>"><?= htmlspecialchars($o['name']) ?> (<?= $o['is_observer'] ? t('Παρατηρητής', 'Observer') : $o['voting_weight'] . ' ' . t('ψήφος/οι', 'vote(s)') ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label class="form-label" for="rollcall_user_select"><?= t('Εκπρόσωπος που παρίσταται', 'Attending representative') ?></label>
                        <select name="representative_user_id" id="rollcall_user_select" class="form-control">
                            <option value="">— <?= t('Τακτικός εκπρόσωπος', 'Primary delegate') ?> —</option>
                        </select>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= t('Καταγραφή παρουσίας', 'Record Check-in') ?></button>
                </div>
            </form>
        </div>
    </section>

    <script nonce="<?= \Convota\Security\SecurityHeaders::getNonce() ?>">
        const orgMembersData = <?= json_encode(array_column($allOrgs, 'members', 'id')) ?>;
        function updateMemberOptions(orgId) {
            const userSelect = document.getElementById('rollcall_user_select');
            userSelect.innerHTML = '<option value="">— <?= t('Τακτικός εκπρόσωπος', 'Primary delegate') ?> —</option>';
            if (orgMembersData[orgId]) {
                orgMembersData[orgId].forEach(m => {
                    const opt = document.createElement('option');
                    opt.value = m.id;
                    opt.textContent = `${m.name} ${m.surname} (${m.email})${m.is_primary ? ' [<?= t('Τακτικός', 'Primary') ?>]' : ''}`;
                    userSelect.appendChild(opt);
                });
            }
        }
    </script>
<?php endif; ?>

<!-- Detailed Attendance Roster -->
<section class="card">
    <div class="card-header">
        <h2><?= t('Λίστα παρουσιών &amp; εξουσιοδοτήσεων', 'Attendance &amp; Proxy Roster') ?></h2>
        <span class="badge badge-info"><?= (int)$quorum['present_voting_organizations'] ?> / <?= (int)$quorum['total_voting_organizations'] ?> <?= t('με δικαίωμα ψήφου', 'voting orgs') ?></span>
    </div>
    <div class="card-body card-body--flush">
        <table class="table table--stack">
            <thead>
                <tr>
                    <th><?= t('Φορέας', 'Organization') ?></th>
                    <th><?= t('Ψήφοι', 'Votes') ?></th>
                    <th><?= t('Κατάσταση', 'Status') ?></th>
                    <th><?= t('Εκπρόσωπος / Εξουσιοδότηση', 'Representative / Proxy') ?></th>
                    <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
                        <th class="actions-cell"><?= t('Ενέργεια', 'Action') ?></th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($roster as $r): ?>
                    <tr style="<?= $r['is_present'] ? 'background: #f0fdf4;' : (!empty($r['proxy_outgoing']) ? 'background: #f0f9ff;' : '') ?>">
                        <td data-label="<?= t('Φορέας', 'Organization') ?>">
                            <strong><?= htmlspecialchars($r['organization_name']) ?></strong>
                            <?php if ($r['is_president']): ?>
                                <span class="badge badge-president"><?= t('Πρόεδρος', 'President') ?></span>
                            <?php elseif ($r['is_observer']): ?>
                                <span class="badge badge-warning"><?= t('Παρατηρητής', 'Observer') ?></span>
                            <?php endif; ?>
                        </td>
                        <td data-label="<?= t('Ψήφοι', 'Votes') ?>">
                            <?php if ($r['is_observer']): ?>
                                0
                            <?php elseif (!empty($r['proxy_incoming_weight']) && $r['proxy_incoming_weight'] > 0): ?>
                                <strong><?= htmlspecialchars((string)$r['effective_voting_weight']) ?></strong>
                                <div class="form-text">(<?= htmlspecialchars((string)$r['voting_weight']) ?> + <?= htmlspecialchars((string)$r['proxy_incoming_weight']) ?> <?= t('εξουσ.', 'proxy') ?>)</div>
                            <?php else: ?>
                                <?= htmlspecialchars((string)$r['voting_weight']) ?>
                            <?php endif; ?>
                        </td>
                        <td data-label="<?= t('Κατάσταση', 'Status') ?>">
                            <?php if ($r['is_present']): ?>
                                <span class="badge badge-success">✓ <?= t('Παρών', 'Present') ?></span>
                            <?php elseif (!empty($r['proxy_outgoing'])): ?>
                                <span class="badge badge-info"><?= t('Με εξουσιοδότηση', 'Represented via proxy') ?></span>
                            <?php else: ?>
                                <span class="badge badge-danger"><?= t('Απών', 'Absent') ?></span>
                            <?php endif; ?>
                        </td>
                        <td data-label="<?= t('Εκπρόσωπος', 'Representative') ?>">
                            <?php if ($r['is_present']): ?>
                                <strong><?= htmlspecialchars($r['representative_name'] ?? t('Εκπρόσωπος', 'Representative')) ?></strong>
                                <?php if (!empty($r['checked_in_at'])): ?>
                                    <div class="form-text"><?= htmlspecialchars((string)$r['checked_in_at']) ?> UTC</div>
                                <?php endif; ?>
                            <?php elseif (!empty($r['proxy_outgoing'])): ?>
                                <strong><?= htmlspecialchars($r['proxy_outgoing']['proxy_name'] ?: $r['proxy_outgoing']['proxy_email']) ?></strong>
                                <div class="form-text"><?= t('Ενεργή εξουσιοδότηση', 'Active proxy') ?></div>
                            <?php else: ?>
                                <span class="form-text"><?= t('Δεν έχει δηλωθεί', 'Not designated') ?></span>
                                <?php if (!empty($r['primary_member_name'])): ?>
                                    <div class="form-text"><?= t('Τακτικός:', 'Primary:') ?> <?= htmlspecialchars($r['primary_member_name']) ?></div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
                            <td data-label="<?= t('Ενέργεια', 'Action') ?>" class="actions-cell">
                                <div class="btn-row">
                                    <?php if ($r['is_present']): ?>
                                        <form action="<?= url('/meetings/set-presence') ?>" method="POST">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="meeting_id" value="<?= (int)$meeting['id'] ?>">
                                            <input type="hidden" name="organization_id" value="<?= (int)$r['organization_id'] ?>">
                                            <input type="hidden" name="mark_absent" value="1">
                                            <button type="submit" class="btn btn-secondary btn-sm" onclick="return confirm('<?= t('Να σημειωθεί ως απών;', 'Mark as absent?') ?>');"><?= t('Απών', 'Absent') ?></button>
                                        </form>
                                    <?php else: ?>
                                        <form action="<?= url('/meetings/send-presence-reminders') ?>" method="POST">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="meeting_id" value="<?= (int)$meeting['id'] ?>">
                                            <input type="hidden" name="organization_id" value="<?= (int)$r['organization_id'] ?>">
                                            <button type="submit" class="btn btn-warning btn-sm" onclick="return confirm('<?= t('Αποστολή υπενθύμισης στα μέλη του φορέα ', 'Send reminder to members of ') . htmlspecialchars(addslashes($r['organization_name'])) ?>;');"><?= t('Υπενθύμιση', 'Remind') ?></button>
                                        </form>
                                        <form action="<?= url('/meetings/set-presence') ?>" method="POST">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="meeting_id" value="<?= (int)$meeting['id'] ?>">
                                            <input type="hidden" name="organization_id" value="<?= (int)$r['organization_id'] ?>">
                                            <button type="submit" class="btn btn-primary btn-sm"><?= t('Παρών', 'Present') ?></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
