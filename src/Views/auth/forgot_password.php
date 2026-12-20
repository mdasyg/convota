<?php
use Convota\Security\Csrf;
?>
<h2 style="font-size: 1.2rem; font-weight: 700; margin-bottom: var(--s2);"><?= t('Επαναφορά κωδικού πρόσβασης', 'Reset your password') ?></h2>
<p class="form-text" style="margin-bottom: var(--s4);">
    <?= t('Εισάγετε το email σας και θα σας στείλουμε σύνδεσμο για να ορίσετε νέο κωδικό.', 'Enter your email address and we will send you a link to set a new password.') ?>
</p>

<form action="<?= url('/auth/forgot-password') ?>" method="POST" data-prevent-double>
    <?= Csrf::field() ?>

    <div class="field">
        <label class="form-label" for="email"><?= t('Ηλεκτρονικό ταχυδρομείο (Email)', 'Email address') ?></label>
        <input type="email" id="email" name="email" class="form-control" placeholder="convota@email.vlsi.gr" autocomplete="email" required autofocus>
    </div>

    <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: var(--s3);" data-busy-text="<?= t('Αποστολή…', 'Sending…') ?>">
        <?= t('Αποστολή συνδέσμου επαναφοράς', 'Send reset link') ?>
    </button>

    <div style="text-align: center; margin-top: var(--s4);">
        <a href="<?= url('/login') ?>" class="auth-helper-link">← <?= t('Επιστροφή στην είσοδο', 'Back to sign in') ?></a>
    </div>
</form>
