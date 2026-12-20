<div class="page-header">
    <div>
        <h1>Ιστορικό ενεργειών (Audit Log)</h1>
        <p class="page-subtitle">
            Απαραβίαστη καταγραφή όλων των ενεργειών διαχείρισης, παρουσιών, εξουσιοδοτήσεων, ψηφοφοριών και email.
        </p>
    </div>
    <div>
        <?php if ($isChainIntact): ?>
            <span class="badge badge-success" style="font-size: 0.9rem; padding: 0.45rem 0.9rem;">✓ Ακεραιότητα επαληθευμένη</span>
        <?php else: ?>
            <span class="badge badge-danger" style="font-size: 0.9rem; padding: 0.45rem 0.9rem;">⚠ Εντοπίστηκε αλλοίωση αρχείου καταγραφής!</span>
        <?php endif; ?>
    </div>
</div>

<section class="card">
    <div class="card-header">
        <h2>Τελευταίες ενέργειες (έως 200)</h2>
        <span class="badge badge-secondary"><?= count($logs) ?> εγγραφές</span>
    </div>
    <div class="card-body card-body--flush">
        <table class="table table--stack">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Ενέργεια</th>
                    <th>Χρήστης</th>
                    <th>Φορέας</th>
                    <th>IP</th>
                    <th>Ώρα (UTC)</th>
                    <th>Υπογραφή ελέγχου</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $l): ?>
                    <tr>
                        <td data-label="#">#<?= (int)$l['id'] ?></td>
                        <td data-label="Ενέργεια">
                            <?php if ($l['action'] === 'email_sent'): ?>
                                <strong style="color: var(--success);">Email: ΕΠΙΤΥΧΙΑ</strong>
                            <?php elseif ($l['action'] === 'email_failed'): ?>
                                <strong style="color: var(--danger);">Email: ΑΠΟΤΥΧΙΑ</strong>
                            <?php else: ?>
                                <strong style="color: var(--primary);"><?= htmlspecialchars($l['action']) ?></strong>
                            <?php endif; ?>
                            <?php if (!empty($l['details'])): ?>
                                <?php
                                    $detailData = json_decode($l['details'], true);
                                    if (is_array($detailData) && isset($detailData['event_type'])) {
                                        $statusTxt = ($detailData['status'] ?? '') === 'FAILED' ? 'ΑΠΟΤΥΧΙΑ' : 'ΕΠΙΤΥΧΙΑ';
                                        $reasonText = !empty($detailData['reason']) ? ' | Αιτία: ' . $detailData['reason'] : '';
                                        $displayDetail = "{$detailData['event_type']} [{$statusTxt}] | Προς: " . ($detailData['recipient'] ?? '') . ' | Θέμα: ' . ($detailData['subject'] ?? '') . $reasonText;
                                    } else {
                                        $displayDetail = $l['details'];
                                    }
                                ?>
                                <div class="form-text break-anywhere" style="font-size: 0.78rem; color: <?= $l['action'] === 'email_failed' ? 'var(--danger)' : 'var(--text-muted)' ?>;" title="<?= htmlspecialchars($l['details']) ?>">
                                    <?= htmlspecialchars(mb_substr($displayDetail, 0, 140, 'UTF-8')) ?><?= mb_strlen($displayDetail, 'UTF-8') > 140 ? '…' : '' ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td data-label="Χρήστης"><?= htmlspecialchars($l['user_name'] ?? 'Σύστημα') ?></td>
                        <td data-label="Φορέας"><?= htmlspecialchars($l['organization_name'] ?? '—') ?></td>
                        <td data-label="IP"><code><?= htmlspecialchars($l['ip_address'] ?? '—') ?></code></td>
                        <td data-label="Ώρα" class="form-text"><?= htmlspecialchars($l['created_at']) ?></td>
                        <td data-label="Υπογραφή" style="font-family: monospace; font-size: 0.78rem;"><?= htmlspecialchars(substr($l['entry_hash'], 0, 16)) ?>…</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
