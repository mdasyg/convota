<div class="page-header">
    <div>
        <h1><?= t('Ψηφοφορίες &amp; Εκλογές', 'Proposals &amp; Voting') ?></h1>
        <p class="page-subtitle">
            <?= t('Όλα τα θέματα προς ψήφιση, παρακολούθηση συμμετοχής και αποτελέσματα.', 'All voting topics, turnout tracking, and results.') ?>
        </p>
    </div>
    <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
        <div class="btn-row">
            <a href="<?= url('/proposals/create') ?>" class="btn btn-success">+ <?= t('Νέα ψηφοφορία', 'New Proposal') ?></a>
        </div>
    <?php endif; ?>
</div>

<section class="card">
    <div class="card-body card-body--flush">
        <?php if (empty($proposals)): ?>
            <div class="empty-state">
                <span class="empty-state__icon" aria-hidden="true">🗳️</span>
                <div class="empty-state__title"><?= t('Δεν υπάρχουν ψηφοφορίες ακόμη', 'No proposals yet') ?></div>
                <p><?= t('Μόλις δημιουργηθεί ένα θέμα προς ψήφιση, θα εμφανιστεί εδώ.', 'Once a voting topic is created, it will appear here.') ?></p>
                <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
                    <a href="<?= url('/proposals/create') ?>" class="btn btn-success btn-sm">+ <?= t('Νέα ψηφοφορία', 'New Proposal') ?></a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th><?= t('Θέμα ψηφοφορίας', 'Proposal') ?></th>
                        <th><?= t('Τύπος', 'Type') ?></th>
                        <th><?= t('Κατάσταση', 'Status') ?></th>
                        <th><?= t('Συμμετοχή', 'Turnout') ?></th>
                        <th class="actions-cell"><?= t('Ενέργειες', 'Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($proposals as $p): ?>
                        <?php
                            $statusLabel = match ($p['status']) {
                                'open' => t('Ανοιχτή', 'Open'),
                                'paused' => t('Σε παύση', 'Paused'),
                                'closed' => t('Έκλεισε', 'Closed'),
                                'archived' => t('Αρχειοθετημένη', 'Archived'),
                                default => t('Πρόχειρη', 'Draft')
                            };
                            $badgeClass = match ($p['status']) {
                                'open' => 'badge-success',
                                'closed' => 'badge-danger',
                                'paused' => 'badge-warning',
                                default => 'badge-secondary'
                            };
                        ?>
                        <tr>
                            <td data-label="<?= t('Θέμα', 'Proposal') ?>">
                                <strong><?= htmlspecialchars($p['title']) ?></strong>
                                <?php if (!empty($p['description'])): ?>
                                    <div class="form-text"><?= htmlspecialchars(mb_substr((string)$p['description'], 0, 90, 'UTF-8')) ?></div>
                                <?php endif; ?>
                            </td>
                            <td data-label="<?= t('Τύπος', 'Type') ?>">
                                <span class="badge <?= $p['is_secret'] ? 'badge-primary' : 'badge-info' ?>">
                                    <?= $p['is_secret'] ? t('Μυστική', 'Secret') : t('Ονομαστική', 'Open') ?>
                                </span>
                            </td>
                            <td data-label="<?= t('Κατάσταση', 'Status') ?>"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
                            <td data-label="<?= t('Συμμετοχή', 'Turnout') ?>"><strong><?= (int)$p['votes_cast'] ?> <?= t('από', 'of') ?> <?= (int)$p['eligible_voters'] ?></strong></td>
                            <td data-label="<?= t('Ενέργειες', 'Actions') ?>" class="actions-cell">
                                <div class="btn-row">
                                    <?php if ($p['status'] === 'open'): ?>
                                        <a href="<?= url('/proposals/vote?id=' . (int)$p['id']) ?>" class="btn btn-success btn-sm"><?= t('Ψηφίστε', 'Vote') ?></a>
                                    <?php endif; ?>
                                    <a href="<?= url('/proposals/monitor?id=' . (int)$p['id']) ?>" class="btn btn-secondary btn-sm"><?= t('Παρακολούθηση', 'Monitor') ?></a>
                                    <?php if (in_array($p['status'], ['closed', 'archived'], true)): ?>
                                        <a href="<?= url('/proposals/results?id=' . (int)$p['id']) ?>" class="btn btn-primary btn-sm"><?= t('Αποτελέσματα', 'Results') ?></a>
                                    <?php endif; ?>
                                    <a href="<?= url('/proposals/projector?id=' . (int)$p['id']) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm"><?= t('Οθόνη αίθουσας', 'Projector') ?></a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
