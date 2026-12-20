<?php
use Convota\Security\Csrf;
?>
<div class="page-header">
    <div>
        <h1>Αλλαγή κωδικού πρόσβασης</h1>
        <p class="page-subtitle">
            Επιβεβαιώστε τον τρέχοντα κωδικό σας και ορίστε έναν νέο ισχυρό κωδικό.
        </p>
    </div>
    <div class="btn-row">
        <a href="<?= url('/dashboard') ?>" class="btn btn-secondary">← Επιστροφή στην Αρχική</a>
    </div>
</div>

<div style="max-width: 560px; margin: 0 auto;">
    <section class="card" aria-labelledby="change-password-heading">
        <div class="card-header">
            <h2 id="change-password-heading">Ενημέρωση προσωπικού κωδικού</h2>
        </div>
        <div class="card-body">
            <div class="help-box" style="margin-bottom: var(--s4);">
                <strong>Τι συμβαίνει μετά την αλλαγή;</strong>
                <p>
                    Για λόγους ασφάλειας, ανακαλούνται αυτόματα όλες οι αποθηκευμένες συνδέσεις «Να παραμείνω συνδεδεμένος» και τα Bearer API tokens του λογαριασμού σας.
                </p>
            </div>

            <form action="<?= url('/auth/change-password') ?>" method="POST" data-prevent-double>
                <?= Csrf::field() ?>

                <div class="field">
                    <label class="form-label" for="current_password">Τρέχων κωδικός πρόσβασης <span class="req-mark">*</span></label>
                    <div class="input-group input-group--tight">
                        <input type="password" id="current_password" name="current_password" class="form-control" autocomplete="current-password" required autofocus>
                        <button type="button" class="btn btn-secondary" data-toggle-password="current_password" aria-pressed="false" aria-label="Εμφάνιση τρέχοντος κωδικού">Εμφάνιση</button>
                    </div>
                </div>

                <div class="field">
                    <label class="form-label" for="password">Νέος κωδικός πρόσβασης <span class="req-mark">*</span></label>
                    <div class="input-group input-group--tight">
                        <input type="password" id="password" name="password" class="form-control" minlength="8" autocomplete="new-password" required>
                        <button type="button" class="btn btn-secondary" data-toggle-password="password" aria-pressed="false" aria-label="Εμφάνιση νέου κωδικού">Εμφάνιση</button>
                    </div>
                    <p class="form-text">Τουλάχιστον 8 χαρακτήρες (προτείνεται συνδυασμός κεφαλαίων, πεζών, αριθμών και συμβόλων).</p>
                </div>

                <div class="field">
                    <label class="form-label" for="password_confirm">Επιβεβαίωση νέου κωδικού <span class="req-mark">*</span></label>
                    <div class="input-group input-group--tight">
                        <input type="password" id="password_confirm" name="password_confirm" class="form-control" minlength="8" autocomplete="new-password" required>
                        <button type="button" class="btn btn-secondary" data-toggle-password="password_confirm" aria-pressed="false" aria-label="Εμφάνιση επιβεβαίωσης κωδικού">Εμφάνιση</button>
                    </div>
                </div>

                <div class="btn-row" style="margin-top: var(--s4);">
                    <button type="submit" class="btn btn-primary btn-lg" data-busy-text="Αποθήκευση…">
                        Αποθήκευση νέου κωδικού
                    </button>
                    <a href="<?= url('/dashboard') ?>" class="btn btn-secondary btn-lg">Ακύρωση</a>
                </div>
            </form>
        </div>
    </section>
</div>
