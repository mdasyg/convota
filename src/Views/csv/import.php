<?php
use Convota\Security\Csrf;
?>
<div style="max-width: 900px; margin: 0 auto;">
    <div class="page-header">
        <div>
            <h1><?= t('Εισαγωγή &amp; Εξαγωγή Λίστας (CSV)', 'Import &amp; Export Roster (CSV)') ?></h1>
            <p class="page-subtitle">
                <?= t('Κατεβάστε τη λίστα φορέων και μελών ή ανεβάστε μαζικά νέα μέλη από Excel/CSV με αυτόματο έλεγχο διπλοεγγραφών.', 'Download organization and member rosters or bulk-import new members from Excel/CSV with automatic duplicate detection.') ?>
            </p>
        </div>
    </div>

    <!-- Export -->
    <section class="card">
        <div class="card-header">
            <h2><?= t('Εξαγωγή σε αρχείο CSV', 'Export to CSV') ?></h2>
        </div>
        <div class="card-body">
            <p class="form-text">
                <?= t('Κατεβάστε τα τρέχοντα στοιχεία για αρχείο, έλεγχο εκτός σύνδεσης ή χρήση σε Excel.', 'Download current records for archiving, offline review, or spreadsheet use.') ?>
            </p>

            <div style="background: #f8fafc; border: 1px solid var(--border-light); border-radius: var(--radius-sm); padding: var(--s4);">
                <label style="display: flex; align-items: flex-start; gap: 0.6rem; cursor: pointer;">
                    <input type="checkbox" id="csvExportIncludeHash" style="margin-top: 0.25rem; width: 1.15rem; height: 1.15rem;" onchange="updateCsvExportLinks(this.checked)">
                    <span>
                        <strong><?= t('Συμπερίληψη κοινού κωδικού πρόσβασης φορέα', 'Include shared organization access key') ?></strong>
                        <span class="form-text" style="display: block;"><?= t('Προαιρετικά προσθέτει τον κοινό κωδικό κάθε φορέα στη λίστα μελών. (Προεπιλογή: απενεργοποιημένο)', 'Optionally adds each organization\'s shared key column to the member export. (Default: off)') ?></span>
                    </span>
                </label>
            </div>

            <div class="btn-row">
                <a href="<?= url('/csv/export-members') ?>" id="btnExportMembers" class="btn btn-primary"><?= t('Λήψη λίστας μελών (CSV)', 'Download Members (CSV)') ?></a>
                <a href="<?= url('/csv/export-organizations') ?>" class="btn btn-secondary"><?= t('Λήψη λίστας φορέων (CSV)', 'Download Organizations (CSV)') ?></a>
            </div>
        </div>
    </section>

    <!-- Import -->
    <form action="<?= url('/csv/preview') ?>" method="POST" enctype="multipart/form-data" data-prevent-double>
        <?= Csrf::field() ?>

        <section class="card">
            <div class="card-header">
                <h2><?= t('Μαζική εισαγωγή από CSV', 'Bulk Import from CSV') ?></h2>
            </div>
            <div class="card-body">
                <div class="field">
                    <label class="form-label" for="csv_file"><?= t('Ανεβάστε αρχείο CSV', 'Upload CSV file') ?></label>
                    <input type="file" id="csv_file" name="csv_file" class="form-control" accept=".csv,text/csv">
                </div>

                <div style="text-align: center; color: var(--text-muted); font-weight: 700; font-size: 0.85rem;">— <?= t('Ή ΕΠΙΚΟΛΛΗΣΤΕ ΤΟ ΚΕΙΜΕΝΟ', 'OR PASTE CSV TEXT') ?> —</div>

                <div class="field">
                    <label class="form-label" for="csv_text"><?= t('Περιεχόμενο CSV', 'CSV Content') ?></label>
                    <textarea id="csv_text" name="csv_text" class="form-control" rows="7" placeholder="A/a,name,surname,email,organization,telephone,vote_weight&#10;1,Μηνάς,Δασυγένης,convota@email.vlsi.gr,Πανεπιστήμιο Δυτικής Μακεδονίας,+30 24610 56501,1.0"></textarea>
                </div>

                <div class="help-box">
                    <strong><?= t('Υποστηριζόμενες στήλες', 'Supported columns') ?></strong>
                    <p style="font-size: 0.88rem;"><code>A/a, name, surname, email, organization, [telephone], [vote_weight]</code></p>
                    <p style="font-size: 0.86rem;"><?= t('Οι γραμμές που είναι ίδιες με τη βάση εντοπίζονται αυτόματα και δεν εμφανίζονται ως διπλότυπες στην προεπισκόπηση.', 'Rows identical to the database are detected automatically and omitted from the diff preview.') ?></p>
                </div>
            </div>
        </section>

        <div class="form-actions">
            <a href="<?= url('/organizations') ?>" class="btn btn-secondary"><?= t('Ακύρωση', 'Cancel') ?></a>
            <button type="submit" class="btn btn-primary" data-busy-text="<?= t('Έλεγχος…', 'Checking…') ?>"><?= t('Προεπισκόπηση &amp; έλεγχος →', 'Preview &amp; Check →') ?></button>
        </div>
    </form>
</div>

<script nonce="<?= \Convota\Security\SecurityHeaders::getNonce() ?>">
function updateCsvExportLinks(includeHash) {
    const baseMembersUrl = '<?= url('/csv/export-members') ?>';
    const btn = document.getElementById('btnExportMembers');
    if (btn) {
        btn.href = includeHash ? (baseMembersUrl + '?include_auth_hash=1') : baseMembersUrl;
    }
}
</script>
