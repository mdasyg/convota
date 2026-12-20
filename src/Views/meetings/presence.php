<?php
use Convota\Security\Csrf;

$meetingStatusLabel = match ($meeting['status']) {
    'draft' => 'Πρόχειρη',
    'registration' => 'Σε εγγραφή παρουσιών',
    'in_session' => 'Σε εξέλιξη',
    'concluded' => 'Ολοκληρώθηκε',
    default => $meeting['status']
};
?>
<div class="page-header">
    <div>
        <h1><?= htmlspecialchars($meeting['title']) ?></h1>
        <p class="page-subtitle">
            <?= htmlspecialchars($meeting['scheduled_at']) ?> UTC | <?= htmlspecialchars($meeting['location'] ?? 'Διαδικτυακά') ?>
        </p>
    </div>

    <div class="btn-row">
        <a href="<?= url('/proxies') ?>" class="btn btn-secondary">Εξουσιοδοτήσεις</a>
        <a href="<?= url('/meetings/export-csv?id=' . (int)$meeting['id']) ?>" class="btn btn-secondary">Εξαγωγή παρουσιών</a>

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
                    <button type="submit" class="btn btn-warning" onclick="return confirm('Αποστολή υπενθύμισης παρουσίας σε <?= $unconfiguredCount ?> φορείς που δεν έχουν δηλώσει εκπρόσωπο;');">
                        Υπενθύμιση σε απόντες (<?= $unconfiguredCount ?>)
                    </button>
                </form>
            <?php endif; ?>

            <form action="<?= url('/meetings/status') ?>" method="POST">
                <?= Csrf::field() ?>
                <input type="hidden" name="id" value="<?= (int)$meeting['id'] ?>">

                <?php if ($meeting['status'] === 'draft'): ?>
                    <button type="submit" name="status" value="registration" class="btn btn-warning">Άνοιγμα εγγραφών</button>
                <?php elseif ($meeting['status'] === 'registration'): ?>
                    <button type="submit" name="status" value="in_session" class="btn btn-success">Έναρξη συνεδρίασης</button>
                <?php elseif ($meeting['status'] === 'in_session'): ?>
                    <button type="submit" name="status" value="concluded" class="btn btn-danger" onclick="return confirm('Να κλείσει οριστικά η συνεδρίαση;');">Λήξη συνεδρίασης</button>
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
                <?= $quorum['is_quorum_reached'] ? '✓ Υπάρχει απαρτία' : 'Εκκρεμεί απαρτία' ?>
            </span>
            <span class="form-text">Απαιτούμενο όριο: <?= htmlspecialchars((string)$quorum['quorum_threshold']) ?>%</span>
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
            <h2>Γρήγορη καταγραφή παρουσίας (Προεδρείο)</h2>
        </div>
        <div class="card-body">
            <form action="<?= url('/meetings/set-presence') ?>" method="POST">
                <?= Csrf::field() ?>
                <input type="hidden" name="meeting_id" value="<?= (int)$meeting['id'] ?>">

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="rollcall_org_select">Επιλογή φορέα</label>
                        <select name="organization_id" id="rollcall_org_select" class="form-control" required onchange="updateMemberOptions(this.value)">
                            <option value="">— Επιλέξτε φορέα —</option>
                            <?php foreach ($allOrgs as $o): ?>
                                <option value="<?= (int)$o['id'] ?>"><?= htmlspecialchars($o['name']) ?> (<?= $o['is_observer'] ? 'Παρατηρητής' : $o['voting_weight'] . ' ψήφος/οι' ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label class="form-label" for="rollcall_user_select">Εκπρόσωπος που παρίσταται</label>
                        <select name="representative_user_id" id="rollcall_user_select" class="form-control">
                            <option value="">— Τακτικός εκπρόσωπος —</option>
                        </select>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Καταγραφή παρουσίας</button>
                </div>
            </form>
        </div>
    </section>

    <script nonce="<?= \Convota\Security\SecurityHeaders::getNonce() ?>">
        const orgMembersData = <?= json_encode(array_column($allOrgs, 'members', 'id')) ?>;
        function updateMemberOptions(orgId) {
            const userSelect = document.getElementById('rollcall_user_select');
            userSelect.innerHTML = '<option value="">— Τακτικός εκπρόσωπος —</option>';
            if (orgMembersData[orgId]) {
                orgMembersData[orgId].forEach(m => {
                    const opt = document.createElement('option');
                    opt.value = m.id;
                    opt.textContent = `${m.name} ${m.surname} (${m.email})${m.is_primary ? ' [Τακτικός]' : ''}`;
                    userSelect.appendChild(opt);
                });
            }
        }
    </script>
<?php endif; ?>

<!-- Detailed Attendance Roster -->
<section class="card">
    <div class="card-header">
        <h2>Λίστα παρουσιών &amp; εξουσιοδοτήσεων</h2>
        <span class="badge badge-info"><?= (int)$quorum['present_voting_organizations'] ?> / <?= (int)$quorum['total_voting_organizations'] ?> με δικαίωμα ψήφου</span>
    </div>
    <div class="card-body card-body--flush">
        <table class="table table--stack">
            <thead>
                <tr>
                    <th>Φορέας</th>
                    <th>Ψήφοι</th>
                    <th>Κατάσταση</th>
                    <th>Εκπρόσωπος / Εξουσιοδότηση</th>
                    <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
                        <th class="actions-cell">Ενέργεια</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($roster as $r): ?>
                    <tr style="<?= $r['is_present'] ? 'background: #f0fdf4;' : (!empty($r['proxy_outgoing']) ? 'background: #f0f9ff;' : '') ?>">
                        <td data-label="Φορέας">
                            <strong><?= htmlspecialchars($r['organization_name']) ?></strong>
                            <?php if ($r['is_president']): ?>
                                <span class="badge badge-president">Πρόεδρος</span>
                            <?php elseif ($r['is_observer']): ?>
                                <span class="badge badge-warning">Παρατηρητής</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Ψήφοι">
                            <?php if ($r['is_observer']): ?>
                                0
                            <?php elseif (!empty($r['proxy_incoming_weight']) && $r['proxy_incoming_weight'] > 0): ?>
                                <strong><?= htmlspecialchars((string)$r['effective_voting_weight']) ?></strong>
                                <div class="form-text">(<?= htmlspecialchars((string)$r['voting_weight']) ?> + <?= htmlspecialchars((string)$r['proxy_incoming_weight']) ?> εξουσ.)</div>
                            <?php else: ?>
                                <?= htmlspecialchars((string)$r['voting_weight']) ?>
                            <?php endif; ?>
                        </td>
                        <td data-label="Κατάσταση">
                            <?php if ($r['is_present']): ?>
                                <span class="badge badge-success">✓ Παρών</span>
                            <?php elseif (!empty($r['proxy_outgoing'])): ?>
                                <span class="badge badge-info">Με εξουσιοδότηση</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Απών</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Εκπρόσωπος">
                            <?php if ($r['is_present']): ?>
                                <strong><?= htmlspecialchars($r['representative_name'] ?? 'Εκπρόσωπος') ?></strong>
                                <?php if (!empty($r['checked_in_at'])): ?>
                                    <div class="form-text"><?= htmlspecialchars((string)$r['checked_in_at']) ?> UTC</div>
                                <?php endif; ?>
                            <?php elseif (!empty($r['proxy_outgoing'])): ?>
                                <strong><?= htmlspecialchars($r['proxy_outgoing']['proxy_name'] ?: $r['proxy_outgoing']['proxy_email']) ?></strong>
                                <div class="form-text">Ενεργή εξουσιοδότηση</div>
                            <?php else: ?>
                                <span class="form-text">Δεν έχει δηλωθεί</span>
                                <?php if (!empty($r['primary_member_name'])): ?>
                                    <div class="form-text">Τακτικός: <?= htmlspecialchars($r['primary_member_name']) ?></div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
                            <td data-label="Ενέργεια" class="actions-cell">
                                <div class="btn-row">
                                    <?php if ($r['is_present']): ?>
                                        <form action="<?= url('/meetings/set-presence') ?>" method="POST">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="meeting_id" value="<?= (int)$meeting['id'] ?>">
                                            <input type="hidden" name="organization_id" value="<?= (int)$r['organization_id'] ?>">
                                            <input type="hidden" name="mark_absent" value="1">
                                            <button type="submit" class="btn btn-secondary btn-sm" onclick="return confirm('Να σημειωθεί ως απών;');">Απών</button>
                                        </form>
                                    <?php else: ?>
                                        <form action="<?= url('/meetings/send-presence-reminders') ?>" method="POST">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="meeting_id" value="<?= (int)$meeting['id'] ?>">
                                            <input type="hidden" name="organization_id" value="<?= (int)$r['organization_id'] ?>">
                                            <button type="submit" class="btn btn-warning btn-sm" onclick="return confirm('Αποστολή υπενθύμισης στα μέλη του φορέα <?= htmlspecialchars(addslashes($r['organization_name'])) ?>;');">Υπενθύμιση</button>
                                        </form>
                                        <form action="<?= url('/meetings/set-presence') ?>" method="POST">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="meeting_id" value="<?= (int)$meeting['id'] ?>">
                                            <input type="hidden" name="organization_id" value="<?= (int)$r['organization_id'] ?>">
                                            <button type="submit" class="btn btn-primary btn-sm">Παρών</button>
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
