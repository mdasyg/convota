<?php
use Convota\Security\Csrf;
$summary = $preview['summary'];
$rows = $preview['rows'];
$differentRows = array_values(array_filter($rows, fn($r) => empty($r['is_identical'])));
$identicalCount = (int)($summary['identical_rows'] ?? 0);
?>
<div class="page-header">
    <div>
        <h1>Προεπισκόπηση εισαγωγής CSV</h1>
        <p class="page-subtitle">
            Ελέγξτε τις νέες εγγραφές και τυχόν διπλοεγγραφές πριν την οριστική αποθήκευση.
        </p>
    </div>
</div>

<div class="grid-stats">
    <div class="stat-box">
        <div class="title">Σύνολο γραμμών</div>
        <div class="value"><?= (int)$summary['total'] ?></div>
    </div>
    <div class="stat-box">
        <div class="title">Νέα μέλη</div>
        <div class="value" style="color: var(--success);"><?= (int)$summary['new_members'] ?></div>
    </div>
    <div class="stat-box">
        <div class="title">Ίδιες με τη βάση</div>
        <div class="value"><?= $identicalCount ?></div>
    </div>
    <div class="stat-box">
        <div class="title">Συγκρούσεις</div>
        <div class="value" style="color: var(--danger);"><?= (int)$summary['conflicts'] ?></div>
    </div>
</div>

<?php if ($identicalCount > 0): ?>
    <div class="help-box" style="margin-bottom: var(--s5);">
        <strong><?= $identicalCount ?> <?= $identicalCount === 1 ? 'γραμμή ήταν ίδια' : 'γραμμές ήταν ίδιες' ?> με τη βάση.</strong>
        <p>Οι ίδιες εγγραφές δεν χρειάζονται αλλαγή και παραλείπονται από τον παρακάτω πίνακα.</p>
    </div>
<?php endif; ?>

<?php if ($summary['conflicts'] > 0): ?>
    <div class="conflict-box">
        Προσοχή: εντοπίστηκαν <strong><?= (int)$summary['conflicts'] ?></strong> συγκρούσεις. Κάποια email ανήκουν ήδη σε άλλον φορέα και θα παραλειφθούν αυτόματα.
    </div>
<?php endif; ?>

<form action="<?= url('/csv/commit') ?>" method="POST" data-prevent-double>
    <?= Csrf::field() ?>
    <input type="hidden" name="rows_json" value="<?= htmlspecialchars(json_encode($rows), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="rows_hash" value="<?= htmlspecialchars($rowsHash ?? '', ENT_QUOTES, 'UTF-8') ?>">

    <section class="card">
        <div class="card-header">
            <h2>Γραμμές με διαφορές (<?= count($differentRows) ?>)</h2>
        </div>
        <div class="card-body card-body--flush">
            <?php if (empty($differentRows)): ?>
                <div class="empty-state">
                    <span class="empty-state__icon" aria-hidden="true">✅</span>
                    <div class="empty-state__title">Όλες οι γραμμές ταιριάζουν με τη βάση</div>
                    <p>Δεν υπάρχουν νέες εγγραφές ή αλλαγές για αποθήκευση.</p>
                </div>
            <?php else: ?>
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th>Ενημέρωση;</th>
                            <th>Κατάσταση</th>
                            <th>Ονοματεπώνυμο</th>
                            <th>Email</th>
                            <th>Φορέας</th>
                            <th>Λεπτομέρειες</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($differentRows as $r): ?>
                            <tr style="<?= $r['status'] === 'conflict_different_org' ? 'background: #fef2f2;' : ($r['status'] === 'existing_same_org' ? 'background: #fffbeb;' : '') ?>">
                                <td data-label="Ενημέρωση;">
                                    <?php if ($r['status'] === 'existing_same_org'): ?>
                                        <input type="checkbox" name="update_emails[]" value="<?= htmlspecialchars($r['email']) ?>" checked>
                                    <?php elseif ($r['status'] === 'conflict_different_org'): ?>
                                        <span class="badge badge-danger">Παράλειψη</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Νέο</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Κατάσταση">
                                    <?php if ($r['status'] === 'new'): ?>
                                        <span class="badge badge-success"><?= $r['org_is_new'] ? 'Νέος φορέας & μέλος' : 'Νέο μέλος' ?></span>
                                    <?php elseif ($r['status'] === 'existing_same_org'): ?>
                                        <span class="badge badge-warning">Υπάρχον (αλλαγή)</span>
                                    <?php elseif ($r['status'] === 'conflict_different_org'): ?>
                                        <span class="badge badge-danger">Σύγκρουση φορέα</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Ονοματεπώνυμο"><strong><?= htmlspecialchars("{$r['name']} {$r['surname']}") ?></strong></td>
                                <td data-label="Email" class="break-anywhere"><?= htmlspecialchars($r['email']) ?></td>
                                <td data-label="Φορέας"><?= htmlspecialchars($r['organization']) ?></td>
                                <td data-label="Λεπτομέρειες" class="form-text">
                                    <?= htmlspecialchars($r['warning'] ?: 'Έτοιμο για εισαγωγή') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </section>

    <div class="form-actions" style="justify-content: space-between;">
        <a href="<?= url('/csv/import') ?>" class="btn btn-secondary">← Ακύρωση &amp; επιστροφή</a>
        <button type="submit" class="btn btn-primary btn-lg" data-busy-text="Εισαγωγή…" onclick="return confirm('Να αποθηκευτούν οι ελεγμένες εγγραφές στη βάση;');">
            Οριστική εισαγωγή
        </button>
    </div>
</form>
