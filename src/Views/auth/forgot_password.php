<?php
use Convota\Security\Csrf;
?>
<h2 style="font-size: 1.2rem; font-weight: 700; margin-bottom: var(--s2);">Επαναφορά κωδικού πρόσβασης</h2>
<p class="form-text" style="margin-bottom: var(--s4);">
    Εισάγετε το email σας και θα σας στείλουμε σύνδεσμο για να ορίσετε νέο κωδικό.
</p>

<form action="<?= url('/auth/forgot-password') ?>" method="POST" data-prevent-double>
    <?= Csrf::field() ?>

    <div class="field">
        <label class="form-label" for="email">Ηλεκτρονικό ταχυδρομείο (Email)</label>
        <input type="email" id="email" name="email" class="form-control" placeholder="convota@email.vlsi.gr" autocomplete="email" required autofocus>
    </div>

    <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: var(--s3);" data-busy-text="Αποστολή…">
        Αποστολή συνδέσμου επαναφοράς
    </button>

    <div style="text-align: center; margin-top: var(--s4);">
        <a href="<?= url('/login') ?>" class="auth-helper-link">← Επιστροφή στην είσοδο</a>
    </div>
</form>
