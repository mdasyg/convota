<?php
use Convota\Security\Csrf;
?>
<div class="page-header">
    <div>
        <h1><?= t('Αλλαγή κωδικού πρόσβασης', 'Change Password') ?></h1>
        <p class="page-subtitle">
            <?= t('Επιβεβαιώστε τον τρέχοντα κωδικό σας και ορίστε έναν νέο ισχυρό κωδικό.', 'Confirm your current password and choose a new strong password.') ?>
        </p>
    </div>
    <div class="btn-row">
        <a href="<?= url('/dashboard') ?>" class="btn btn-secondary">← <?= t('Επιστροφή στην Αρχική', 'Back to Dashboard') ?></a>
    </div>
</div>

<div style="max-width: 560px; margin: 0 auto;">
    <section class="card" aria-labelledby="change-password-heading">
        <div class="card-header">
            <h2 id="change-password-heading"><?= t('Ενημέρωση προσωπικού κωδικού', 'Update Personal Password') ?></h2>
        </div>
        <div class="card-body">
            <div class="help-box" style="margin-bottom: var(--s4);">
                <strong><?= t('Τι συμβαίνει μετά την αλλαγή;', 'What happens after changing it?') ?></strong>
                <p>
                    <?= t('Για λόγους ασφάλειας, ανακαλούνται αυτόματα όλες οι αποθηκευμένες συνδέσεις «Να παραμείνω συνδεδεμένος» και τα Bearer API tokens του λογαριασμού σας.', 'For security, all saved "Keep me signed in" sessions and Bearer API tokens for your account are automatically revoked.') ?>
                </p>
            </div>

            <form action="<?= url('/auth/change-password') ?>" method="POST" data-prevent-double>
                <?= Csrf::field() ?>

                <div class="field">
                    <label class="form-label" for="current_password"><?= t('Τρέχων κωδικός πρόσβασης', 'Current password') ?> <span class="req-mark">*</span></label>
                    <div class="input-group input-group--tight">
                        <input type="password" id="current_password" name="current_password" class="form-control" autocomplete="current-password" required autofocus>
                        <button type="button" class="btn btn-secondary" data-toggle-password="current_password" aria-pressed="false" aria-label="<?= t('Εμφάνιση τρέχοντος κωδικού', 'Show current password') ?>"><?= t('Εμφάνιση', 'Show') ?></button>
                    </div>
                </div>

                <div class="field">
                    <label class="form-label" for="password"><?= t('Νέος κωδικός πρόσβασης', 'New password') ?> <span class="req-mark">*</span></label>
                    <div class="input-group input-group--tight">
                        <input type="password" id="password" name="password" class="form-control" minlength="8" autocomplete="new-password" required>
                        <button type="button" class="btn btn-secondary" data-toggle-password="password" aria-pressed="false" aria-label="<?= t('Εμφάνιση νέου κωδικού', 'Show new password') ?>"><?= t('Εμφάνιση', 'Show') ?></button>
                    </div>
                    <p class="form-text"><?= t('Τουλάχιστον 8 χαρακτήρες (προτείνεται συνδυασμός κεφαλαίων, πεζών, αριθμών και συμβόλων).', 'At least 8 characters (a mix of uppercase, lowercase, digits, and symbols is recommended).') ?></p>
                </div>

                <div class="field">
                    <label class="form-label" for="password_confirm"><?= t('Επιβεβαίωση νέου κωδικού', 'Confirm new password') ?> <span class="req-mark">*</span></label>
                    <div class="input-group input-group--tight">
                        <input type="password" id="password_confirm" name="password_confirm" class="form-control" minlength="8" autocomplete="new-password" required>
                        <button type="button" class="btn btn-secondary" data-toggle-password="password_confirm" aria-pressed="false" aria-label="<?= t('Εμφάνιση επιβεβαίωσης κωδικού', 'Show password confirmation') ?>"><?= t('Εμφάνιση', 'Show') ?></button>
                    </div>
                </div>

                <div class="btn-row" style="margin-top: var(--s4);">
                    <button type="submit" class="btn btn-primary btn-lg" data-busy-text="<?= t('Αποθήκευση…', 'Saving…') ?>">
                        <?= t('Αποθήκευση νέου κωδικού', 'Save New Password') ?>
                    </button>
                    <a href="<?= url('/dashboard') ?>" class="btn btn-secondary btn-lg"><?= t('Ακύρωση', 'Cancel') ?></a>
                </div>
            </form>
        </div>
    </section>
</div>
