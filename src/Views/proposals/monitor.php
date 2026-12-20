<?php
use Convota\Security\Csrf;

$statusLabel = match ($proposal['status']) {
    'open' => t('Ανοιχτή', 'Open'),
    'paused' => t('Σε παύση', 'Paused'),
    'closed' => t('Έκλεισε', 'Closed'),
    'archived' => t('Αρχειοθετημένη', 'Archived'),
    default => t('Πρόχειρη', 'Draft')
};
?>
<div class="page-header">
    <div>
        <div class="cluster" style="margin-bottom: var(--s1);">
            <span class="badge badge-<?= $proposal['status'] === 'open' ? 'success' : ($proposal['status'] === 'closed' ? 'danger' : 'secondary') ?>">
                <?= htmlspecialchars($statusLabel) ?>
            </span>
            <span class="badge <?= $proposal['is_secret'] ? 'badge-primary' : 'badge-info' ?>">
                <?= $proposal['is_secret'] ? t('Μυστική ψηφοφορία', 'Secret ballot') : t('Ονομαστική ψηφοφορία', 'Open ballot') ?>
            </span>
        </div>
        <h1><?= htmlspecialchars($proposal['title']) ?></h1>
    </div>

    <div class="btn-row">
        <a href="<?= url('/proposals/projector?id=' . (int)$proposal['id']) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm"><?= t('Οθόνη αίθουσας', 'Projector') ?></a>

        <form action="<?= url('/proposals/status') ?>" method="POST" class="btn-row">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= (int)$proposal['id'] ?>">

            <?php if ($proposal['status'] === 'draft'): ?>
                <button type="submit" name="status" value="open" class="btn btn-success btn-sm"><?= t('Έναρξη ψηφοφορίας', 'Open Voting') ?></button>
            <?php elseif ($proposal['status'] === 'open'): ?>
                <button type="submit" name="status" value="paused" class="btn btn-warning btn-sm"><?= t('Παύση', 'Pause') ?></button>
                <button type="submit" name="status" value="closed" class="btn btn-danger btn-sm" onclick="return confirm('<?= t('Να κλείσει η ψηφοφορία και να αποκαλυφθούν τα αποτελέσματα;', 'Close voting and reveal results?') ?>');"><?= t('Λήξη &amp; αποτελέσματα', 'Close &amp; Results') ?></button>
            <?php elseif ($proposal['status'] === 'paused'): ?>
                <button type="submit" name="status" value="open" class="btn btn-success btn-sm"><?= t('Συνέχιση', 'Resume') ?></button>
                <button type="submit" name="status" value="closed" class="btn btn-danger btn-sm" onclick="return confirm('<?= t('Να κλείσει η ψηφοφορία;', 'Close voting?') ?>');"><?= t('Λήξη &amp; αποτελέσματα', 'Close &amp; Results') ?></button>
            <?php elseif ($proposal['status'] === 'closed'): ?>
                <a href="<?= url('/proposals/results?id=' . (int)$proposal['id']) ?>" class="btn btn-primary btn-sm"><?= t('Προβολή αποτελεσμάτων', 'View Results') ?></a>
                <button type="submit" name="status" value="archived" class="btn btn-secondary btn-sm" onclick="return confirm('<?= t('Αρχειοθέτηση ψηφοφορίας;', 'Archive proposal?') ?>');"><?= t('Αρχειοθέτηση', 'Archive') ?></button>
            <?php elseif ($proposal['status'] === 'archived'): ?>
                <a href="<?= url('/proposals/results?id=' . (int)$proposal['id']) ?>" class="btn btn-primary btn-sm"><?= t('Προβολή αποτελεσμάτων', 'View Results') ?></a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Live Participation Monitor -->
<section id="live-vote-monitor" data-proposal-id="<?= (int)$proposal['id'] ?>" class="card">
    <div class="card-header">
        <h2><?= t('Ζωντανή παρακολούθηση συμμετοχής', 'Live Turnout Monitor') ?></h2>
        <span class="badge badge-info"><?= t('Οι επιλογές μένουν σφραγισμένες', 'Selections remain sealed') ?></span>
    </div>
    <div class="card-body">
        <div class="grid-stats" style="text-align: center; margin-bottom: var(--s2);">
            <div class="stat-box">
                <div class="title"><?= t('Φορείς που ψήφισαν', 'Organizations Voted') ?></div>
                <div class="value" id="monitor-voted-count"><?= (int)$monitor['total_voted'] ?></div>
            </div>
            <div class="stat-box">
                <div class="title"><?= t('Φορείς με δικαίωμα ψήφου', 'Eligible Organizations') ?></div>
                <div class="value" id="monitor-eligible-count"><?= (int)$monitor['total_eligible'] ?></div>
            </div>
            <div class="stat-box">
                <div class="title"><?= t('Ποσοστό συμμετοχής', 'Turnout Rate') ?></div>
                <div class="value" id="monitor-percentage"><?= htmlspecialchars((string)$monitor['participation_percentage']) ?>%</div>
            </div>
        </div>

        <div class="progress-bar-container" style="height: 16px;">
            <div id="monitor-progress-bar" class="progress-bar success" style="width: <?= (float)$monitor['participation_percentage'] ?>%;"></div>
        </div>

        <p class="form-text" style="text-align: center;">
            <?= t('Για λόγους ακεραιότητας, οι επιλογές ψήφου δεν φαίνονται όσο η ψηφοφορία είναι ανοιχτή.', 'For integrity, ballot selections stay hidden until voting closes.') ?>
        </p>
    </div>
</section>

<!-- Organization Participation Table -->
<section class="card">
    <div class="card-header">
        <h2><?= t('Κατάσταση ανά φορέα', 'Status by Organization') ?></h2>
        <span class="badge badge-secondary"><?= count($monitor['organizations']) ?> <?= t('φορείς', 'orgs') ?></span>
    </div>
    <div class="card-body card-body--flush">
        <table class="table table--stack">
            <thead>
                <tr>
                    <th><?= t('Φορέας', 'Organization') ?></th>
                    <th><?= t('Ψήφοι', 'Votes') ?></th>
                    <th><?= t('Κατάσταση', 'Status') ?></th>
                    <th><?= t('Ψήφισε από', 'Cast by') ?></th>
                    <th><?= t('Ώρα (UTC)', 'Time (UTC)') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($monitor['organizations'] as $org): ?>
                    <tr>
                        <td data-label="<?= t('Φορέας', 'Organization') ?>">
                            <strong><?= htmlspecialchars($org['organization_name']) ?></strong>
                            <?php if (!empty($org['short_name'])): ?>
                                <span class="form-text">(<?= htmlspecialchars($org['short_name']) ?>)</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="<?= t('Ψήφοι', 'Votes') ?>"><?= htmlspecialchars((string)$org['voting_weight']) ?></td>
                        <td data-label="<?= t('Κατάσταση', 'Status') ?>">
                            <span id="org-badge-<?= (int)$org['organization_id'] ?>" class="badge <?= $org['has_voted'] ? 'badge-success' : 'badge-warning' ?>">
                                <?= $org['has_voted'] ? (!empty($org['via_proxy']) ? t('✓ ΨΗΦΙΣΕ (ΕΞΟΥΣ.)', '✓ VOTED (PROXY)') : t('✓ ΨΗΦΙΣΕ', '✓ VOTED')) : t('ΕΚΚΡΕΜΕΙ', 'PENDING') ?>
                            </span>
                        </td>
                        <td data-label="<?= t('Εκπρόσωπος', 'Representative') ?>"><?= htmlspecialchars($org['voter_name_snapshot'] ?? '—') ?></td>
                        <td data-label="<?= t('Ώρα', 'Time') ?>" class="form-text"><?= htmlspecialchars($org['voted_at'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
