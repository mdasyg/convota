<?php
use Convota\Security\Csrf;
?>
<div class="page-header">
    <div>
        <h1>Φορείς-Μέλη</h1>
        <p class="page-subtitle">
            Όλοι οι φορείς που συμμετέχουν στη Γενική Συνέλευση, η βαρύτητα ψήφου τους και τα μέλη τους.
        </p>
    </div>
    <div class="btn-row">
        <a href="<?= url('/csv/export-organizations') ?>" class="btn btn-secondary btn-sm">Εξαγωγή φορέων (CSV)</a>
        <a href="<?= url('/csv/export-members') ?>" id="btnIndexExportMembers" class="btn btn-secondary btn-sm">Εξαγωγή μελών (CSV)</a>
        <label style="font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.35rem; color: var(--text-muted); cursor: pointer; min-height: 2.25rem;" title="Προσθέτει τον κοινό κωδικό φορέα σε κάθε γραμμή">
            <input type="checkbox" onchange="document.getElementById('btnIndexExportMembers').href = '<?= url('/csv/export-members') ?>' + (this.checked ? '?include_auth_hash=1' : '');">
            Με κωδικό φορέα
        </label>
        <?php if (!empty($isAdmin)): ?>
            <a href="<?= url('/organizations/create') ?>" class="btn btn-primary btn-sm">+ Νέος φορέας</a>
        <?php endif; ?>
    </div>
</div>

<section class="card">
    <div class="card-body card-body--flush">
        <?php if (empty($organizations)): ?>
            <div class="empty-state">
                <span class="empty-state__icon" aria-hidden="true">🏛️</span>
                <div class="empty-state__title">Δεν υπάρχουν φορείς ακόμη</div>
                <p>Προσθέστε τον πρώτο φορέα ή εισάγετε μαζικά από αρχείο CSV.</p>
                <?php if (!empty($isAdmin)): ?>
                    <a href="<?= url('/organizations/create') ?>" class="btn btn-primary btn-sm">+ Προσθήκη φορέα</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th>Φορέας</th>
                        <th>Χώρα</th>
                        <th>Ρόλος &amp; Κατάσταση</th>
                        <th>Ψήφοι</th>
                        <th>Εκπροσώπηση</th>
                        <th class="actions-cell">Ενέργειες</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($organizations as $org): ?>
                        <tr>
                            <td data-label="Φορέας">
                                <strong><?= htmlspecialchars($org['name']) ?></strong>
                                <?php if (!empty($org['short_name'])): ?>
                                    <span class="form-text">(<?= htmlspecialchars($org['short_name']) ?>)</span>
                                <?php endif; ?>
                                <?php if (!empty($org['website'])): ?>
                                    <div class="form-text break-anywhere"><a href="<?= htmlspecialchars($org['website']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($org['website']) ?></a></div>
                                <?php endif; ?>
                            </td>
                            <td data-label="Χώρα"><?= htmlspecialchars($org['country'] ?? '—') ?></td>
                            <td data-label="Ρόλος">
                                <div class="cluster">
                                    <?php if ($org['is_president']): ?>
                                        <span class="badge badge-president">Προεδρεύων</span>
                                    <?php elseif ($org['is_observer']): ?>
                                        <span class="badge badge-warning">Παρατηρητής</span>
                                    <?php else: ?>
                                        <span class="badge badge-primary">Μέλος</span>
                                    <?php endif; ?>

                                    <span class="badge <?= $org['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>">
                                        <?= $org['status'] === 'active' ? 'Ενεργός' : ($org['status'] === 'suspended' ? 'Σε αναστολή' : 'Ανενεργός') ?>
                                    </span>
                                </div>
                            </td>
                            <td data-label="Ψήφοι">
                                <strong><?= htmlspecialchars((string)$org['voting_weight']) ?></strong> <?= $org['voting_weight'] == 1 ? 'ψήφος' : 'ψήφοι' ?>
                            </td>
                            <td data-label="Εκπροσώπηση">
                                <div><strong><?= (int)$org['member_count'] ?></strong> μέλη</div>
                                <?php if (!empty($org['primary_member_name'])): ?>
                                    <div class="form-text">Τακτικός: <?= htmlspecialchars($org['primary_member_name']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td data-label="Ενέργειες" class="actions-cell">
                                <div class="btn-row">
                                    <a href="<?= url('/organizations/portal?id=' . (int)$org['id']) ?>" class="btn btn-secondary btn-sm">Σελίδα φορέα</a>
                                    <?php if (!empty($isAdmin)): ?>
                                        <a href="<?= url('/organizations/edit?id=' . (int)$org['id']) ?>" class="btn btn-secondary btn-sm">Επεξεργασία</a>
                                        <?php if (!$org['is_president'] && !$org['is_observer']): ?>
                                            <form action="<?= url('/organizations/set-president') ?>" method="POST" onsubmit="return confirm('Να οριστεί ο φορέας «<?= htmlspecialchars(addslashes($org['name'])) ?>» ως Προεδρεύων;');">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                                                <button type="submit" class="btn btn-secondary btn-sm">Ορισμός Προέδρου</button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
