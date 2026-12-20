<?php
use Convota\Security\Csrf;
$summary = $preview['summary'];
$rows = $preview['rows'];
$differentRows = array_values(array_filter($rows, fn($r) => empty($r['is_identical'])));
$identicalCount = (int)($summary['identical_rows'] ?? 0);
?>
<div class="page-header">
    <div>
        <h1><?= t('Προεπισκόπηση εισαγωγής CSV', 'CSV Import Preview') ?></h1>
        <p class="page-subtitle">
            <?= t('Ελέγξτε τις νέες εγγραφές και τυχόν διπλοεγγραφές πριν την οριστική αποθήκευση.', 'Review new entries and any conflicts before committing to the database.') ?>
        </p>
    </div>
</div>

<div class="grid-stats">
    <div class="stat-box">
        <div class="title"><?= t('Σύνολο γραμμών', 'Total Rows') ?></div>
        <div class="value"><?= (int)$summary['total'] ?></div>
    </div>
    <div class="stat-box">
        <div class="title"><?= t('Νέα μέλη', 'New Members') ?></div>
        <div class="value" style="color: var(--success);"><?= (int)$summary['new_members'] ?></div>
    </div>
    <div class="stat-box">
        <div class="title"><?= t('Ίδιες με τη βάση', 'Identical Rows') ?></div>
        <div class="value"><?= $identicalCount ?></div>
    </div>
    <div class="stat-box">
        <div class="title"><?= t('Συγκρούσεις', 'Conflicts') ?></div>
        <div class="value" style="color: var(--danger);"><?= (int)$summary['conflicts'] ?></div>
    </div>
</div>

<?php if ($identicalCount > 0): ?>
    <div class="help-box" style="margin-bottom: var(--s5);">
        <strong><?= $identicalCount ?> <?= $identicalCount === 1 ? t('γραμμή ήταν ίδια', 'row matched') : t('γραμμές ήταν ίδιες', 'rows matched') ?> <?= t('με τη βάση.', 'the database.') ?></strong>
        <p><?= t('Οι ίδιες εγγραφές δεν χρειάζονται αλλαγή και παραλείπονται από τον παρακάτω πίνακα.', 'Identical records need no changes and are omitted from the table below.') ?></p>
    </div>
<?php endif; ?>

<?php if ($summary['conflicts'] > 0): ?>
    <div class="conflict-box">
        <?= t('Προσοχή: εντοπίστηκαν', 'Warning: detected') ?> <strong><?= (int)$summary['conflicts'] ?></strong> <?= t('συγκρούσεις. Κάποια email ανήκουν ήδη σε άλλον φορέα και θα παραλειφθούν αυτόματα.', 'conflicts. Some emails already belong to a different organization and will be skipped automatically.') ?>
    </div>
<?php endif; ?>

<form action="<?= url('/csv/commit') ?>" method="POST" data-prevent-double>
    <?= Csrf::field() ?>
    <input type="hidden" name="rows_json" value="<?= htmlspecialchars(json_encode($rows), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="rows_hash" value="<?= htmlspecialchars($rowsHash ?? '', ENT_QUOTES, 'UTF-8') ?>">

    <section class="card">
        <div class="card-header">
            <h2><?= t('Γραμμές με διαφορές', 'Changed Rows') ?> (<?= count($differentRows) ?>)</h2>
        </div>
        <div class="card-body card-body--flush">
            <?php if (empty($differentRows)): ?>
                <div class="empty-state">
                    <span class="empty-state__icon" aria-hidden="true">✅</span>
                    <div class="empty-state__title"><?= t('Όλες οι γραμμές ταιριάζουν με τη βάση', 'All rows match the database') ?></div>
                    <p><?= t('Δεν υπάρχουν νέες εγγραφές ή αλλαγές για αποθήκευση.', 'There are no new records or changes to commit.') ?></p>
                </div>
            <?php else: ?>
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th><?= t('Ενημέρωση;', 'Apply?') ?></th>
                            <th><?= t('Κατάσταση', 'Status') ?></th>
                            <th><?= t('Ονοματεπώνυμο', 'Full Name') ?></th>
                            <th>Email</th>
                            <th><?= t('Φορέας', 'Organization') ?></th>
                            <th><?= t('Λεπτομέρειες', 'Details') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($differentRows as $r): ?>
                            <tr style="<?= $r['status'] === 'conflict_different_org' ? 'background: #fef2f2;' : ($r['status'] === 'existing_same_org' ? 'background: #fffbeb;' : '') ?>">
                                <td data-label="<?= t('Ενημέρωση;', 'Apply?') ?>">
                                    <?php if ($r['status'] === 'existing_same_org'): ?>
                                        <input type="checkbox" name="update_emails[]" value="<?= htmlspecialchars($r['email']) ?>" checked>
                                    <?php elseif ($r['status'] === 'conflict_different_org'): ?>
                                        <span class="badge badge-danger"><?= t('Παράλειψη', 'Skip') ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-success"><?= t('Νέο', 'New') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="<?= t('Κατάσταση', 'Status') ?>">
                                    <?php if ($r['status'] === 'new'): ?>
                                        <span class="badge badge-success"><?= $r['org_is_new'] ? t('Νέος φορέας & μέλος', 'New org & member') : t('Νέο μέλος', 'New member') ?></span>
                                    <?php elseif ($r['status'] === 'existing_same_org'): ?>
                                        <span class="badge badge-warning"><?= t('Υπάρχον (αλλαγή)', 'Existing (update)') ?></span>
                                    <?php elseif ($r['status'] === 'conflict_different_org'): ?>
                                        <span class="badge badge-danger"><?= t('Σύγκρουση φορέα', 'Org conflict') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="<?= t('Ονοματεπώνυμο', 'Name') ?>"><strong><?= htmlspecialchars("{$r['name']} {$r['surname']}") ?></strong></td>
                                <td data-label="Email" class="break-anywhere"><?= htmlspecialchars($r['email']) ?></td>
                                <td data-label="<?= t('Φορέας', 'Organization') ?>"><?= htmlspecialchars($r['organization']) ?></td>
                                <td data-label="<?= t('Λεπτομέρειες', 'Details') ?>" class="form-text">
                                    <?= htmlspecialchars($r['warning'] ?: t('Έτοιμο για εισαγωγή', 'Ready to import')) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </section>

    <div class="form-actions" style="justify-content: space-between;">
        <a href="<?= url('/csv/import') ?>" class="btn btn-secondary">← <?= t('Ακύρωση &amp; επιστροφή', 'Cancel &amp; Back') ?></a>
        <button type="submit" class="btn btn-primary btn-lg" data-busy-text="<?= t('Εισαγωγή…', 'Importing…') ?>" onclick="return confirm('<?= t('Να αποθηκευτούν οι ελεγμένες εγγραφές στη βάση;', 'Commit the reviewed records to the database?') ?>');">
            <?= t('Οριστική εισαγωγή', 'Commit Import') ?>
        </button>
    </div>
</form>
