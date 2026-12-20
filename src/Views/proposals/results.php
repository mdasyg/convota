<div class="page-header">
    <div>
        <div class="cluster" style="margin-bottom: var(--s1);">
            <span class="badge badge-danger">Ολοκληρωμένη ψηφοφορία</span>
            <span class="badge <?= $results['is_secret'] ? 'badge-primary' : 'badge-info' ?>">
                <?= $results['is_secret'] ? 'Μυστική' : 'Ονομαστική' ?>
            </span>
        </div>
        <h1>Αποτελέσματα: <?= htmlspecialchars($proposal['title']) ?></h1>
    </div>

    <div class="btn-row">
        <a href="<?= url('/proposals') ?>" class="btn btn-secondary">← Όλες οι ψηφοφορίες</a>
        <button type="button" class="btn btn-secondary" onclick="window.print()">Εκτύπωση</button>
    </div>
</div>

<!-- Quorum Status Card -->
<section class="card" style="border-left: 4px solid <?= $results['quorum_achieved'] ? 'var(--success)' : 'var(--danger)' ?>;">
    <div class="card-body">
        <div class="cluster cluster--between">
            <div>
                <h2 style="font-size: 1.1rem; font-weight: 700;">
                    Απαρτία: <?= $results['quorum_achieved'] ? 'Έγκυρη (επιτεύχθηκε)' : 'Δεν επιτεύχθηκε' ?>
                </h2>
                <p class="form-text">
                    Συνολικό βάρος ψήφων: <strong><?= htmlspecialchars((string)$results['total_weight']) ?></strong> |
                    Ψηφοδέλτια: <strong><?= (int)$results['total_ballots'] ?></strong> |
                    Απαιτούμενη απαρτία: <?= htmlspecialchars((string)$results['quorum_percentage_required']) ?>%
                </p>
            </div>
            <span class="badge <?= $results['quorum_achieved'] ? 'badge-success' : 'badge-danger' ?>">
                <?= $results['quorum_achieved'] ? '✓ Έγκυρη' : 'Χωρίς απαρτία' ?>
            </span>
        </div>
    </div>
</section>

<!-- Tabulated Results -->
<section class="card">
    <div class="card-header">
        <h2>Καταμέτρηση &amp; ποσοστά</h2>
    </div>
    <div class="card-body">
        <?php foreach ($results['options'] as $opt): ?>
            <div>
                <div class="cluster cluster--between" style="margin-bottom: var(--s1);">
                    <div>
                        <strong style="font-size: 1.02rem;"><?= htmlspecialchars($opt['option_text']) ?></strong>
                        <span class="form-text">(<?= (int)$opt['vote_count'] ?> <?= $opt['vote_count'] == 1 ? 'ψηφοδέλτιο' : 'ψηφοδέλτια' ?>, <?= htmlspecialchars((string)$opt['total_weight']) ?> ψήφοι)</span>
                    </div>
                    <strong style="font-size: 1.15rem; color: var(--primary);"><?= htmlspecialchars((string)$opt['percentage']) ?>%</strong>
                </div>
                <div class="progress-bar-container" style="height: 16px;">
                    <div class="progress-bar success" style="width: <?= (float)$opt['percentage'] ?>%;"></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php if (!$results['is_secret']): ?>
    <section class="card">
        <div class="card-header">
            <h2>Πρακτικό ονομαστικής ψηφοφορίας</h2>
            <span class="badge badge-primary"><?= count($results['roll_call']) ?> ψήφοι</span>
        </div>
        <div class="card-body card-body--flush">
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th>Φορέας</th>
                        <th>Εκπρόσωπος</th>
                        <th>Επιλογή</th>
                        <th>Βαρύτητα</th>
                        <th>Ώρα (UTC)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results['roll_call'] as $rc): ?>
                        <tr>
                            <td data-label="Φορέας"><strong><?= htmlspecialchars($rc['organization_name']) ?></strong></td>
                            <td data-label="Εκπρόσωπος"><?= htmlspecialchars($rc['representative_name']) ?></td>
                            <td data-label="Επιλογή"><span class="badge badge-info"><?= htmlspecialchars($rc['option_text']) ?></span></td>
                            <td data-label="Βαρύτητα"><?= htmlspecialchars((string)$rc['vote_weight']) ?></td>
                            <td data-label="Ώρα"><?= htmlspecialchars($rc['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php else: ?>
    <section class="card">
        <div class="card-header">
            <h2>Ανώνυμος πίνακας επαλήθευσης</h2>
            <span class="badge badge-success">Μυστική κάλπη</span>
        </div>
        <div class="card-body">
            <p class="form-text">Κάθε κωδικός απόδειξης αντιστοιχεί σε μία ανώνυμη ψήφο (συμπεριλαμβανομένων τυχόν εξουσιοδοτήσεων στη βαρύτητα).</p>
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th>Κωδικός απόδειξης</th>
                        <th>Επιλογή</th>
                        <th>Βαρύτητα</th>
                        <th>Ώρα (UTC)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results['verification_receipts'] as $vr): ?>
                        <tr>
                            <td data-label="Απόδειξη" class="break-anywhere" style="font-family: monospace; font-size: 0.82rem;"><?= htmlspecialchars($vr['receipt_hash']) ?></td>
                            <td data-label="Επιλογή"><span class="badge badge-secondary"><?= htmlspecialchars($vr['option_text']) ?></span></td>
                            <td data-label="Βαρύτητα"><?= htmlspecialchars((string)$vr['vote_weight']) ?></td>
                            <td data-label="Ώρα"><?= htmlspecialchars($vr['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
