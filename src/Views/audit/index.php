<div class="page-header">
    <div>
        <h1><?= t('Ιστορικό ενεργειών (Audit Log)', 'Audit Log') ?></h1>
        <p class="page-subtitle">
            <?= t('Απαραβίαστη καταγραφή όλων των ενεργειών διαχείρισης, παρουσιών, εξουσιοδοτήσεων, ψηφοφοριών και email.', 'Tamper-evident record of all administrative, attendance, proxy, voting, and email events.') ?>
        </p>
    </div>
    <div>
        <?php if ($isChainIntact): ?>
            <span class="badge badge-success" style="font-size: 0.9rem; padding: 0.45rem 0.9rem;">✓ <?= t('Ακεραιότητα επαληθευμένη', 'Chain integrity verified') ?></span>
        <?php else: ?>
            <span class="badge badge-danger" style="font-size: 0.9rem; padding: 0.45rem 0.9rem;">⚠ <?= t('Εντοπίστηκε αλλοίωση αρχείου καταγραφής!', 'Audit chain tampering detected!') ?></span>
        <?php endif; ?>
    </div>
</div>

<section class="card">
    <div class="card-header">
        <h2><?= t('Τελευταίες ενέργειες (έως 200)', 'Recent Events (up to 200)') ?></h2>
        <span class="badge badge-secondary"><?= count($logs) ?> <?= t('εγγραφές', 'entries') ?></span>
    </div>
    <div class="card-body card-body--flush">
        <table class="table table--stack">
            <thead>
                <tr>
                    <th>#</th>
                    <th><?= t('Ενέργεια', 'Action') ?></th>
                    <th><?= t('Χρήστης', 'User') ?></th>
                    <th><?= t('Φορέας', 'Organization') ?></th>
                    <th>IP</th>
                    <th><?= t('Ώρα (UTC)', 'Time (UTC)') ?></th>
                    <th><?= t('Υπογραφή ελέγχου', 'Entry Hash') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $l): ?>
                    <tr>
                        <td data-label="#">#<?= (int)$l['id'] ?></td>
                        <td data-label="<?= t('Ενέργεια', 'Action') ?>">
                            <?php if ($l['action'] === 'email_sent'): ?>
                                <strong style="color: var(--success);">Email: <?= t('ΕΠΙΤΥΧΙΑ', 'SUCCESS') ?></strong>
                            <?php elseif ($l['action'] === 'email_failed'): ?>
                                <strong style="color: var(--danger);">Email: <?= t('ΑΠΟΤΥΧΙΑ', 'FAILED') ?></strong>
                            <?php else: ?>
                                <strong style="color: var(--primary);"><?= htmlspecialchars($l['action']) ?></strong>
                            <?php endif; ?>
                            <?php if (!empty($l['details'])): ?>
                                <?php
                                    $detailData = json_decode($l['details'], true);
                                    if (is_array($detailData) && isset($detailData['event_type'])) {
                                        $statusTxt = ($detailData['status'] ?? '') === 'FAILED' ? t('ΑΠΟΤΥΧΙΑ', 'FAILED') : t('ΕΠΙΤΥΧΙΑ', 'SUCCESS');
                                        $reasonText = !empty($detailData['reason']) ? ' | ' . t('Αιτία:', 'Reason:') . ' ' . $detailData['reason'] : '';
                                        $corrText = !empty($detailData['correlation_id']) ? ' | id: ' . $detailData['correlation_id'] : '';
                                        $displayDetail = "{$detailData['event_type']} [{$statusTxt}] | " . t('Προς:', 'To:') . ' ' . ($detailData['recipient'] ?? '') . $corrText . $reasonText;
                                    } else {
                                        $displayDetail = $l['details'];
                                    }
                                ?>
                                <div class="form-text break-anywhere" style="font-size: 0.78rem; color: <?= $l['action'] === 'email_failed' ? 'var(--danger)' : 'var(--text-muted)' ?>;" title="<?= htmlspecialchars($l['details']) ?>">
                                    <?= htmlspecialchars(mb_substr($displayDetail, 0, 140, 'UTF-8')) ?><?= mb_strlen($displayDetail, 'UTF-8') > 140 ? '…' : '' ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td data-label="<?= t('Χρήστης', 'User') ?>"><?= htmlspecialchars($l['user_name'] ?? t('Σύστημα', 'System')) ?></td>
                        <td data-label="<?= t('Φορέας', 'Organization') ?>"><?= htmlspecialchars($l['organization_name'] ?? '—') ?></td>
                        <td data-label="IP"><code><?= htmlspecialchars($l['ip_address'] ?? '—') ?></code></td>
                        <td data-label="<?= t('Ώρα', 'Time') ?>" class="form-text"><?= htmlspecialchars($l['created_at']) ?></td>
                        <td data-label="<?= t('Υπογραφή', 'Hash') ?>" style="font-family: monospace; font-size: 0.78rem;"><?= htmlspecialchars(substr($l['entry_hash'], 0, 16)) ?>…</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
