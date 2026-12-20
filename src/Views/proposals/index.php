<div class="page-header">
    <div>
        <h1>Ψηφοφορίες &amp; Εκλογές</h1>
        <p class="page-subtitle">
            Όλα τα θέματα προς ψήφιση, παρακολούθηση συμμετοχής και αποτελέσματα.
        </p>
    </div>
    <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
        <div class="btn-row">
            <a href="<?= url('/proposals/create') ?>" class="btn btn-success">+ Νέα ψηφοφορία</a>
        </div>
    <?php endif; ?>
</div>

<section class="card">
    <div class="card-body card-body--flush">
        <?php if (empty($proposals)): ?>
            <div class="empty-state">
                <span class="empty-state__icon" aria-hidden="true">🗳️</span>
                <div class="empty-state__title">Δεν υπάρχουν ψηφοφορίες ακόμη</div>
                <p>Μόλις δημιουργηθεί ένα θέμα προς ψήφιση, θα εμφανιστεί εδώ.</p>
                <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
                    <a href="<?= url('/proposals/create') ?>" class="btn btn-success btn-sm">+ Νέα ψηφοφορία</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th>Θέμα ψηφοφορίας</th>
                        <th>Τύπος</th>
                        <th>Κατάσταση</th>
                        <th>Συμμετοχή</th>
                        <th class="actions-cell">Ενέργειες</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($proposals as $p): ?>
                        <?php
                            $statusLabel = match ($p['status']) {
                                'open' => 'Ανοιχτή',
                                'paused' => 'Σε παύση',
                                'closed' => 'Έκλεισε',
                                'archived' => 'Αρχειοθετημένη',
                                default => 'Πρόχειρη'
                            };
                            $badgeClass = match ($p['status']) {
                                'open' => 'badge-success',
                                'closed' => 'badge-danger',
                                'paused' => 'badge-warning',
                                default => 'badge-secondary'
                            };
                        ?>
                        <tr>
                            <td data-label="Θέμα">
                                <strong><?= htmlspecialchars($p['title']) ?></strong>
                                <?php if (!empty($p['description'])): ?>
                                    <div class="form-text"><?= htmlspecialchars(mb_substr((string)$p['description'], 0, 90, 'UTF-8')) ?></div>
                                <?php endif; ?>
                            </td>
                            <td data-label="Τύπος">
                                <span class="badge <?= $p['is_secret'] ? 'badge-primary' : 'badge-info' ?>">
                                    <?= $p['is_secret'] ? 'Μυστική' : 'Ονομαστική' ?>
                                </span>
                            </td>
                            <td data-label="Κατάσταση"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
                            <td data-label="Συμμετοχή"><strong><?= (int)$p['votes_cast'] ?> από <?= (int)$p['eligible_voters'] ?></strong></td>
                            <td data-label="Ενέργειες" class="actions-cell">
                                <div class="btn-row">
                                    <?php if ($p['status'] === 'open'): ?>
                                        <a href="<?= url('/proposals/vote?id=' . (int)$p['id']) ?>" class="btn btn-success btn-sm">Ψηφίστε</a>
                                    <?php endif; ?>
                                    <a href="<?= url('/proposals/monitor?id=' . (int)$p['id']) ?>" class="btn btn-secondary btn-sm">Παρακολούθηση</a>
                                    <?php if (in_array($p['status'], ['closed', 'archived'], true)): ?>
                                        <a href="<?= url('/proposals/results?id=' . (int)$p['id']) ?>" class="btn btn-primary btn-sm">Αποτελέσματα</a>
                                    <?php endif; ?>
                                    <a href="<?= url('/proposals/projector?id=' . (int)$p['id']) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">Οθόνη αίθουσας</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
