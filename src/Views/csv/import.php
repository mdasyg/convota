<?php
use Convota\Security\Csrf;
?>
<div style="max-width: 900px; margin: 0 auto;">
    <div class="page-header">
        <div>
            <h1>Εισαγωγή &amp; Εξαγωγή Λίστας (CSV)</h1>
            <p class="page-subtitle">
                Κατεβάστε τη λίστα φορέων και μελών ή ανεβάστε μαζικά νέα μέλη από Excel/CSV με αυτόματο έλεγχο διπλοεγγραφών.
            </p>
        </div>
    </div>

    <!-- Export -->
    <section class="card">
        <div class="card-header">
            <h2>Εξαγωγή σε αρχείο CSV</h2>
        </div>
        <div class="card-body">
            <p class="form-text">
                Κατεβάστε τα τρέχοντα στοιχεία για αρχείο, έλεγχο εκτός σύνδεσης ή χρήση σε Excel.
            </p>

            <div style="background: #f8fafc; border: 1px solid var(--border-light); border-radius: var(--radius-sm); padding: var(--s4);">
                <label style="display: flex; align-items: flex-start; gap: 0.6rem; cursor: pointer;">
                    <input type="checkbox" id="csvExportIncludeHash" style="margin-top: 0.25rem; width: 1.15rem; height: 1.15rem;" onchange="updateCsvExportLinks(this.checked)">
                    <span>
                        <strong>Συμπερίληψη κοινού κωδικού πρόσβασης φορέα</strong>
                        <span class="form-text" style="display: block;">Προαιρετικά προσθέτει τον κοινό κωδικό κάθε φορέα στη λίστα μελών. (Προεπιλογή: απενεργοποιημένο)</span>
                    </span>
                </label>
            </div>

            <div class="btn-row">
                <a href="<?= url('/csv/export-members') ?>" id="btnExportMembers" class="btn btn-primary">Λήψη λίστας μελών (CSV)</a>
                <a href="<?= url('/csv/export-organizations') ?>" class="btn btn-secondary">Λήψη λίστας φορέων (CSV)</a>
            </div>
        </div>
    </section>

    <!-- Import -->
    <form action="<?= url('/csv/preview') ?>" method="POST" enctype="multipart/form-data" data-prevent-double>
        <?= Csrf::field() ?>

        <section class="card">
            <div class="card-header">
                <h2>Μαζική εισαγωγή από CSV</h2>
            </div>
            <div class="card-body">
                <div class="field">
                    <label class="form-label" for="csv_file">Ανεβάστε αρχείο CSV</label>
                    <input type="file" id="csv_file" name="csv_file" class="form-control" accept=".csv,text/csv">
                </div>

                <div style="text-align: center; color: var(--text-muted); font-weight: 700; font-size: 0.85rem;">— Ή ΕΠΙΚΟΛΛΗΣΤΕ ΤΟ ΚΕΙΜΕΝΟ —</div>

                <div class="field">
                    <label class="form-label" for="csv_text">Περιεχόμενο CSV</label>
                    <textarea id="csv_text" name="csv_text" class="form-control" rows="7" placeholder="A/a,name,surname,email,organization,telephone,vote_weight&#10;1,Μηνάς,Δασυγένης,convota@email.vlsi.gr,Πανεπιστήμιο Δυτικής Μακεδονίας,+30 24610 56501,1.0"></textarea>
                </div>

                <div class="help-box">
                    <strong>Υποστηριζόμενες στήλες</strong>
                    <p style="font-size: 0.88rem;"><code>A/a, name, surname, email, organization, [telephone], [vote_weight]</code></p>
                    <p style="font-size: 0.86rem;">Οι γραμμές που είναι ίδιες με τη βάση εντοπίζονται αυτόματα και δεν εμφανίζονται ως διπλότυπες στην προεπισκόπηση.</p>
                </div>
            </div>
        </section>

        <div class="form-actions">
            <a href="<?= url('/organizations') ?>" class="btn btn-secondary">Ακύρωση</a>
            <button type="submit" class="btn btn-primary" data-busy-text="Έλεγχος…">Προεπισκόπηση &amp; έλεγχος →</button>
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
