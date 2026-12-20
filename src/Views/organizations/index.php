<?php
use Convota\Security\Csrf;
?>
<div class="page-header">
    <div>
        <h1><?= t('Φορείς-Μέλη', 'Member Organizations') ?></h1>
        <p class="page-subtitle">
            <?= t('Όλοι οι φορείς που συμμετέχουν στη Γενική Συνέλευση, η βαρύτητα ψήφου τους και τα μέλη τους.', 'All organizations participating in the General Assembly, their voting weights, and members.') ?>
        </p>
    </div>
    <div class="btn-row">
        <a href="<?= url('/csv/export-organizations') ?>" class="btn btn-secondary btn-sm"><?= t('Εξαγωγή φορέων (CSV)', 'Export Orgs (CSV)') ?></a>
        <a href="<?= url('/csv/export-members') ?>" id="btnIndexExportMembers" class="btn btn-secondary btn-sm"><?= t('Εξαγωγή μελών (CSV)', 'Export Members (CSV)') ?></a>
        <label style="font-size: 0.85rem; display: inline-flex; align-items: center; gap: 0.35rem; color: var(--text-muted); cursor: pointer; min-height: 2.25rem;" title="<?= t('Προσθέτει τον κοινό κωδικό φορέα σε κάθε γραμμή', 'Include the shared organization key column') ?>">
            <input type="checkbox" onchange="document.getElementById('btnIndexExportMembers').href = '<?= url('/csv/export-members') ?>' + (this.checked ? '?include_auth_hash=1' : '');">
            <?= t('Με κωδικό φορέα', 'Include key') ?>
        </label>
        <?php if (!empty($isAdmin)): ?>
            <a href="<?= url('/organizations/create') ?>" class="btn btn-primary btn-sm">+ <?= t('Νέος φορέας', 'New Organization') ?></a>
        <?php endif; ?>
    </div>
</div>

<section class="card">
    <div class="card-body card-body--flush">
        <?php if (empty($organizations)): ?>
            <div class="empty-state">
                <span class="empty-state__icon" aria-hidden="true">🏛️</span>
                <div class="empty-state__title"><?= t('Δεν υπάρχουν φορείς ακόμη', 'No organizations yet') ?></div>
                <p><?= t('Προσθέστε τον πρώτο φορέα ή εισάγετε μαζικά από αρχείο CSV.', 'Add your first organization or bulk-import from CSV.') ?></p>
                <?php if (!empty($isAdmin)): ?>
                    <a href="<?= url('/organizations/create') ?>" class="btn btn-primary btn-sm">+ <?= t('Προσθήκη φορέα', 'Add Organization') ?></a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th><?= t('Φορέας', 'Organization') ?></th>
                        <th><?= t('Χώρα', 'Country') ?></th>
                        <th><?= t('Ρόλος &amp; Κατάσταση', 'Role &amp; Status') ?></th>
                        <th><?= t('Ψήφοι', 'Votes') ?></th>
                        <th><?= t('Εκπροσώπηση', 'Delegation') ?></th>
                        <th class="actions-cell"><?= t('Ενέργειες', 'Actions') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($organizations as $org): ?>
                        <tr>
                            <td data-label="<?= t('Φορέας', 'Organization') ?>">
                                <strong><?= htmlspecialchars($org['name']) ?></strong>
                                <?php if (!empty($org['short_name'])): ?>
                                    <span class="form-text">(<?= htmlspecialchars($org['short_name']) ?>)</span>
                                <?php endif; ?>
                                <?php if (!empty($org['website'])): ?>
                                    <div class="form-text break-anywhere"><a href="<?= htmlspecialchars($org['website']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($org['website']) ?></a></div>
                                <?php endif; ?>
                            </td>
                            <td data-label="<?= t('Χώρα', 'Country') ?>"><?= htmlspecialchars($org['country'] ?? '—') ?></td>
                            <td data-label="<?= t('Ρόλος', 'Role') ?>">
                                <div class="cluster">
                                    <?php if ($org['is_president']): ?>
                                        <span class="badge badge-president"><?= t('Προεδρεύων', 'President') ?></span>
                                    <?php elseif ($org['is_observer']): ?>
                                        <span class="badge badge-warning"><?= t('Παρατηρητής', 'Observer') ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-primary"><?= t('Μέλος', 'Member') ?></span>
                                    <?php endif; ?>

                                    <span class="badge <?= $org['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>">
                                        <?= $org['status'] === 'active' ? t('Ενεργός', 'Active') : ($org['status'] === 'suspended' ? t('Σε αναστολή', 'Suspended') : t('Ανενεργός', 'Inactive')) ?>
                                    </span>
                                </div>
                            </td>
                            <td data-label="<?= t('Ψήφοι', 'Votes') ?>">
                                <strong><?= htmlspecialchars((string)$org['voting_weight']) ?></strong> <?= $org['voting_weight'] == 1 ? t('ψήφος', 'vote') : t('ψήφοι', 'votes') ?>
                            </td>
                            <td data-label="<?= t('Εκπροσώπηση', 'Delegation') ?>">
                                <div><strong><?= (int)$org['member_count'] ?></strong> <?= t('μέλη', 'members') ?></div>
                                <?php if (!empty($org['primary_member_name'])): ?>
                                    <div class="form-text"><?= t('Τακτικός:', 'Primary:') ?> <?= htmlspecialchars($org['primary_member_name']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td data-label="<?= t('Ενέργειες', 'Actions') ?>" class="actions-cell">
                                <div class="btn-row">
                                    <a href="<?= url('/organizations/portal?id=' . (int)$org['id']) ?>" class="btn btn-secondary btn-sm"><?= t('Σελίδα φορέα', 'Portal') ?></a>
                                    <?php if (!empty($isAdmin)): ?>
                                        <a href="<?= url('/organizations/edit?id=' . (int)$org['id']) ?>" class="btn btn-secondary btn-sm"><?= t('Επεξεργασία', 'Edit') ?></a>
                                        <?php if (!$org['is_president'] && !$org['is_observer']): ?>
                                            <form action="<?= url('/organizations/set-president') ?>" method="POST" onsubmit="return confirm('<?= t('Να οριστεί ο φορέας «', 'Designate ') . htmlspecialchars(addslashes($org['name'])) . t('» ως Προεδρεύων;', ' as Presiding Organization?') ?>');">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                                                <button type="submit" class="btn btn-secondary btn-sm"><?= t('Ορισμός Προέδρου', 'Set President') ?></button>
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
