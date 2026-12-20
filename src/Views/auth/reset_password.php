<?php
use Convota\Security\Csrf;
?>
<h2 style="font-size: 1.2rem; font-weight: 700; margin-bottom: var(--s2);"><?= t('Ορισμός νέου κωδικού', 'Set a new password') ?></h2>
<p class="form-text" style="margin-bottom: var(--s4);">
    <?= t('Εισάγετε και επιβεβαιώστε τον νέο σας κωδικό πρόσβασης (τουλάχιστον 8 χαρακτήρες).', 'Enter and confirm your new password (at least 8 characters).') ?>
</p>

<form action="<?= url('/auth/reset-password') ?>" method="POST" data-prevent-double>
    <?= Csrf::field() ?>
    <input type="hidden" name="token" value="<?= htmlspecialchars($token ?? '', ENT_QUOTES, 'UTF-8') ?>">

    <div class="field">
        <label class="form-label" for="password"><?= t('Νέος κωδικός', 'New password') ?></label>
        <input type="password" id="password" name="password" class="form-control" minlength="8" autocomplete="new-password" required autofocus>
    </div>

    <div class="field">
        <label class="form-label" for="password_confirm"><?= t('Επιβεβαίωση νέου κωδικού', 'Confirm new password') ?></label>
        <input type="password" id="password_confirm" name="password_confirm" class="form-control" minlength="8" autocomplete="new-password" required>
    </div>

    <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: var(--s3);" data-busy-text="<?= t('Αποθήκευση…', 'Saving…') ?>">
        <?= t('Αποθήκευση νέου κωδικού', 'Save new password') ?>
    </button>
</form>
