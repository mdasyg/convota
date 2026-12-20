<?php
use Convota\Security\Csrf;

$statusLabel = match ($proposal['status']) {
    'open' => 'Ανοιχτή',
    'paused' => 'Σε παύση',
    'closed' => 'Έκλεισε',
    'archived' => 'Αρχειοθετημένη',
    default => 'Πρόχειρη'
};
?>
<div class="page-header">
    <div>
        <div class="cluster" style="margin-bottom: var(--s1);">
            <span class="badge badge-<?= $proposal['status'] === 'open' ? 'success' : ($proposal['status'] === 'closed' ? 'danger' : 'secondary') ?>">
                <?= htmlspecialchars($statusLabel) ?>
            </span>
            <span class="badge <?= $proposal['is_secret'] ? 'badge-primary' : 'badge-info' ?>">
                <?= $proposal['is_secret'] ? 'Μυστική ψηφοφορία' : 'Ονομαστική ψηφοφορία' ?>
            </span>
        </div>
        <h1><?= htmlspecialchars($proposal['title']) ?></h1>
    </div>

    <div class="btn-row">
        <a href="<?= url('/proposals/projector?id=' . (int)$proposal['id']) ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm">Οθόνη αίθουσας</a>

        <form action="<?= url('/proposals/status') ?>" method="POST" class="btn-row">
            <?= Csrf::field() ?>
            <input type="hidden" name="id" value="<?= (int)$proposal['id'] ?>">

            <?php if ($proposal['status'] === 'draft'): ?>
                <button type="submit" name="status" value="open" class="btn btn-success btn-sm">Έναρξη ψηφοφορίας</button>
            <?php elseif ($proposal['status'] === 'open'): ?>
                <button type="submit" name="status" value="paused" class="btn btn-warning btn-sm">Παύση</button>
                <button type="submit" name="status" value="closed" class="btn btn-danger btn-sm" onclick="return confirm('Να κλείσει η ψηφοφορία και να αποκαλυφθούν τα αποτελέσματα;');">Λήξη &amp; αποτελέσματα</button>
            <?php elseif ($proposal['status'] === 'paused'): ?>
                <button type="submit" name="status" value="open" class="btn btn-success btn-sm">Συνέχιση</button>
                <button type="submit" name="status" value="closed" class="btn btn-danger btn-sm" onclick="return confirm('Να κλείσει η ψηφοφορία;');">Λήξη &amp; αποτελέσματα</button>
            <?php elseif ($proposal['status'] === 'closed'): ?>
                <a href="<?= url('/proposals/results?id=' . (int)$proposal['id']) ?>" class="btn btn-primary btn-sm">Προβολή αποτελεσμάτων</a>
                <button type="submit" name="status" value="archived" class="btn btn-secondary btn-sm" onclick="return confirm('Αρχειοθέτηση ψηφοφορίας;');">Αρχειοθέτηση</button>
            <?php elseif ($proposal['status'] === 'archived'): ?>
                <a href="<?= url('/proposals/results?id=' . (int)$proposal['id']) ?>" class="btn btn-primary btn-sm">Προβολή αποτελεσμάτων</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Live Participation Monitor -->
<section id="live-vote-monitor" data-proposal-id="<?= (int)$proposal['id'] ?>" class="card">
    <div class="card-header">
        <h2>Ζωντανή παρακολούθηση συμμετοχής</h2>
        <span class="badge badge-info">Οι επιλογές μένουν σφραγισμένες</span>
    </div>
    <div class="card-body">
        <div class="grid-stats" style="text-align: center; margin-bottom: var(--s2);">
            <div class="stat-box">
                <div class="title">Φορείς που ψήφισαν</div>
                <div class="value" id="monitor-voted-count"><?= (int)$monitor['total_voted'] ?></div>
            </div>
            <div class="stat-box">
                <div class="title">Φορείς με δικαίωμα ψήφου</div>
                <div class="value" id="monitor-eligible-count"><?= (int)$monitor['total_eligible'] ?></div>
            </div>
            <div class="stat-box">
                <div class="title">Ποσοστό συμμετοχής</div>
                <div class="value" id="monitor-percentage"><?= htmlspecialchars((string)$monitor['participation_percentage']) ?>%</div>
            </div>
        </div>

        <div class="progress-bar-container" style="height: 16px;">
            <div id="monitor-progress-bar" class="progress-bar success" style="width: <?= (float)$monitor['participation_percentage'] ?>%;"></div>
        </div>

        <p class="form-text" style="text-align: center;">
            Για λόγους ακεραιότητας, οι επιλογές ψήφου δεν φαίνονται όσο η ψηφοφορία είναι ανοιχτή.
        </p>
    </div>
</section>

<!-- Organization Participation Table -->
<section class="card">
    <div class="card-header">
        <h2>Κατάσταση ανά φορέα</h2>
        <span class="badge badge-secondary"><?= count($monitor['organizations']) ?> φορείς</span>
    </div>
    <div class="card-body card-body--flush">
        <table class="table table--stack">
            <thead>
                <tr>
                    <th>Φορέας</th>
                    <th>Ψήφοι</th>
                    <th>Κατάσταση</th>
                    <th>Ψήφισε από</th>
                    <th>Ώρα (UTC)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($monitor['organizations'] as $org): ?>
                    <tr>
                        <td data-label="Φορέας">
                            <strong><?= htmlspecialchars($org['organization_name']) ?></strong>
                            <?php if (!empty($org['short_name'])): ?>
                                <span class="form-text">(<?= htmlspecialchars($org['short_name']) ?>)</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Ψήφοι"><?= htmlspecialchars((string)$org['voting_weight']) ?></td>
                        <td data-label="Κατάσταση">
                            <span id="org-badge-<?= (int)$org['organization_id'] ?>" class="badge <?= $org['has_voted'] ? 'badge-success' : 'badge-warning' ?>">
                                <?= $org['has_voted'] ? (!empty($org['via_proxy']) ? '✓ ΨΗΦΙΣΕ (ΕΞΟΥΣ.)' : '✓ ΨΗΦΙΣΕ') : 'ΕΚΚΡΕΜΕΙ' ?>
                            </span>
                        </td>
                        <td data-label="Εκπρόσωπος"><?= htmlspecialchars($org['voter_name_snapshot'] ?? '—') ?></td>
                        <td data-label="Ώρα" class="form-text"><?= htmlspecialchars($org['voted_at'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
