<div class="page-header">
    <div>
        <div class="cluster" style="margin-bottom: var(--s1);">
            <span class="badge badge-danger"><?= t('Ολοκληρωμένη ψηφοφορία', 'Closed proposal') ?></span>
            <span class="badge <?= $results['is_secret'] ? 'badge-primary' : 'badge-info' ?>">
                <?= $results['is_secret'] ? t('Μυστική', 'Secret') : t('Ονομαστική', 'Open') ?>
            </span>
        </div>
        <h1><?= t('Αποτελέσματα:', 'Results:') ?> <?= htmlspecialchars($proposal['title']) ?></h1>
    </div>

    <div class="btn-row">
        <a href="<?= url('/proposals') ?>" class="btn btn-secondary">← <?= t('Όλες οι ψηφοφορίες', 'All Proposals') ?></a>
        <button type="button" class="btn btn-secondary" onclick="window.print()"><?= t('Εκτύπωση', 'Print') ?></button>
    </div>
</div>

<!-- Quorum Status Card -->
<section class="card" style="border-left: 4px solid <?= $results['quorum_achieved'] ? 'var(--success)' : 'var(--danger)' ?>;">
    <div class="card-body">
        <div class="cluster cluster--between">
            <div>
                <h2 style="font-size: 1.1rem; font-weight: 700;">
                    <?= t('Απαρτία:', 'Quorum:') ?> <?= $results['quorum_achieved'] ? t('Έγκυρη (επιτεύχθηκε)', 'Valid (achieved)') : t('Δεν επιτεύχθηκε', 'Not achieved') ?>
                </h2>
                <p class="form-text">
                    <?= t('Συνολικό βάρος ψήφων:', 'Total weight:') ?> <strong><?= htmlspecialchars((string)$results['total_weight']) ?></strong> |
                    <?= t('Ψηφοδέλτια:', 'Ballots:') ?> <strong><?= (int)$results['total_ballots'] ?></strong> |
                    <?= t('Απαιτούμενη απαρτία:', 'Required quorum:') ?> <?= htmlspecialchars((string)$results['quorum_percentage_required']) ?>%
                </p>
            </div>
            <span class="badge <?= $results['quorum_achieved'] ? 'badge-success' : 'badge-danger' ?>">
                <?= $results['quorum_achieved'] ? t('✓ Έγκυρη', '✓ Valid') : t('Χωρίς απαρτία', 'No quorum') ?>
            </span>
        </div>
    </div>
</section>

<!-- Tabulated Results -->
<section class="card">
    <div class="card-header">
        <h2><?= t('Καταμέτρηση &amp; ποσοστά', 'Tally &amp; Percentages') ?></h2>
    </div>
    <div class="card-body">
        <?php foreach ($results['options'] as $opt): ?>
            <div>
                <div class="cluster cluster--between" style="margin-bottom: var(--s1);">
                    <div>
                        <strong style="font-size: 1.02rem;"><?= htmlspecialchars($opt['option_text']) ?></strong>
                        <span class="form-text">(<?= (int)$opt['vote_count'] ?> <?= $opt['vote_count'] == 1 ? t('ψηφοδέλτιο', 'ballot') : t('ψηφοδέλτια', 'ballots') ?>, <?= htmlspecialchars((string)$opt['total_weight']) ?> <?= t('ψήφοι', 'weight') ?>)</span>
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
            <h2><?= t('Πρακτικό ονομαστικής ψηφοφορίας', 'Roll-Call Record') ?></h2>
            <span class="badge badge-primary"><?= count($results['roll_call']) ?> <?= t('ψήφοι', 'votes') ?></span>
        </div>
        <div class="card-body card-body--flush">
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th><?= t('Φορέας', 'Organization') ?></th>
                        <th><?= t('Εκπρόσωπος', 'Representative') ?></th>
                        <th><?= t('Επιλογή', 'Choice') ?></th>
                        <th><?= t('Βαρύτητα', 'Weight') ?></th>
                        <th><?= t('Ώρα (UTC)', 'Time (UTC)') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results['roll_call'] as $rc): ?>
                        <tr>
                            <td data-label="<?= t('Φορέας', 'Organization') ?>"><strong><?= htmlspecialchars($rc['organization_name']) ?></strong></td>
                            <td data-label="<?= t('Εκπρόσωπος', 'Representative') ?>"><?= htmlspecialchars($rc['representative_name']) ?></td>
                            <td data-label="<?= t('Επιλογή', 'Choice') ?>"><span class="badge badge-info"><?= htmlspecialchars($rc['option_text']) ?></span></td>
                            <td data-label="<?= t('Βαρύτητα', 'Weight') ?>"><?= htmlspecialchars((string)$rc['vote_weight']) ?></td>
                            <td data-label="<?= t('Ώρα', 'Time') ?>"><?= htmlspecialchars($rc['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php else: ?>
    <section class="card">
        <div class="card-header">
            <h2><?= t('Ανώνυμος πίνακας επαλήθευσης', 'Anonymous Verification Table') ?></h2>
            <span class="badge badge-success"><?= t('Μυστική κάλπη', 'Secret ballot') ?></span>
        </div>
        <div class="card-body">
            <p class="form-text"><?= t('Κάθε κωδικός απόδειξης αντιστοιχεί σε μία ανώνυμη ψήφο (συμπεριλαμβανομένων τυχόν εξουσιοδοτήσεων στη βαρύτητα).', 'Each receipt hash corresponds to one anonymous ballot (including any combined proxy weights).') ?></p>
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th><?= t('Κωδικός απόδειξης', 'Receipt Hash') ?></th>
                        <th><?= t('Επιλογή', 'Choice') ?></th>
                        <th><?= t('Βαρύτητα', 'Weight') ?></th>
                        <th><?= t('Ώρα (UTC)', 'Time (UTC)') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($results['verification_receipts'] as $vr): ?>
                        <tr>
                            <td data-label="<?= t('Απόδειξη', 'Receipt') ?>" class="break-anywhere" style="font-family: monospace; font-size: 0.82rem;"><?= htmlspecialchars($vr['receipt_hash']) ?></td>
                            <td data-label="<?= t('Επιλογή', 'Choice') ?>"><span class="badge badge-secondary"><?= htmlspecialchars($vr['option_text']) ?></span></td>
                            <td data-label="<?= t('Βαρύτητα', 'Weight') ?>"><?= htmlspecialchars((string)$vr['vote_weight']) ?></td>
                            <td data-label="<?= t('Ώρα', 'Time') ?>"><?= htmlspecialchars($vr['created_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
