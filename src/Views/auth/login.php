<?php
use Convota\Security\Csrf;
?>
<div data-tab-group>
    <div class="auth-tabs" role="tablist" aria-label="<?= t('Τρόπος εισόδου', 'Sign-in method') ?>">
        <button type="button" role="tab" aria-selected="<?= ($activeTab ?? 'member') === 'member' ? 'true' : 'false' ?>" class="auth-tab-btn <?= ($activeTab ?? 'member') === 'member' ? 'active' : '' ?>" data-tab-target="tab-member">
            <?= t('Με Email', 'With Email') ?>
        </button>
        <button type="button" role="tab" aria-selected="<?= ($activeTab ?? '') === 'hash' ? 'true' : 'false' ?>" class="auth-tab-btn <?= ($activeTab ?? '') === 'hash' ? 'active' : '' ?>" data-tab-target="tab-hash">
            <?= t('Κωδικός Φορέα', 'Organization Key') ?>
        </button>
    </div>

    <!-- Tab 1: Member Email & Password -->
    <div id="tab-member" class="tab-content" role="tabpanel" style="<?= ($activeTab ?? 'member') === 'member' ? 'display: block;' : 'display: none;' ?>">
        <form action="<?= url('/auth/login') ?>" method="POST" data-prevent-double class="auth-form">
            <?= Csrf::field() ?>

            <div class="field auth-field">
                <label class="form-label" for="email"><?= t('Ηλεκτρονικό ταχυδρομείο (Email)', 'Email address') ?></label>
                <input type="email" id="email" name="email" class="form-control" placeholder="convota@email.vlsi.gr" autocomplete="username" required autofocus>
            </div>

            <div class="field auth-field">
                <div class="cluster cluster--between auth-label-row">
                    <label class="form-label" for="password"><?= t('Κωδικός πρόσβασης', 'Password') ?></label>
                    <a href="<?= url('/auth/forgot-password') ?>" class="auth-helper-link"><?= t('Ξεχάσατε τον κωδικό;', 'Forgot password?') ?></a>
                </div>
                <div class="input-group input-group--tight">
                    <input type="password" id="password" name="password" class="form-control" placeholder="<?= t('Εισάγετε τον κωδικό σας', 'Enter your password') ?>" autocomplete="current-password" required>
                    <button type="button" class="btn btn-secondary" data-toggle-password="password" aria-pressed="false" aria-label="<?= t('Εμφάνιση κωδικού', 'Show password') ?>"><?= t('Εμφάνιση', 'Show') ?></button>
                </div>
            </div>

            <label class="auth-remember">
                <input type="checkbox" id="remember_me" name="remember_me" value="1">
                <span><?= t('Να παραμείνω συνδεδεμένος (30 ημέρες)', 'Keep me signed in (30 days)') ?></span>
            </label>

            <button type="submit" class="btn btn-primary btn-block btn-lg" data-busy-text="<?= t('Σύνδεση…', 'Signing in…') ?>">
                <?= t('Είσοδος στη Συνέλευση', 'Sign in to Assembly') ?>
            </button>
        </form>
    </div>

    <!-- Tab 2: Organization Shared Access Code -->
    <div id="tab-hash" class="tab-content" role="tabpanel" style="<?= ($activeTab ?? '') === 'hash' ? 'display: block;' : 'display: none;' ?>">
        <form action="<?= url('/auth/hash-login') ?>" method="POST" data-prevent-double class="auth-form">
            <?= Csrf::field() ?>

            <div class="field auth-field">
                <label class="form-label" for="hash"><?= t('Κοινός κωδικός πρόσβασης φορέα', 'Shared organization access key') ?></label>
                <div class="input-group">
                    <input type="password" id="hash" name="hash" class="form-control" placeholder="<?= t('Επικολλήστε τον κωδικό που λάβατε', 'Paste the access key you received') ?>" required>
                    <button type="button" class="btn btn-secondary" data-toggle-password="hash" aria-pressed="false" aria-label="<?= t('Εμφάνιση κωδικού φορέα', 'Show organization key') ?>"><?= t('Εμφάνιση', 'Show') ?></button>
                </div>
                <p class="form-text">
                    <?= t('Χρησιμοποιήστε αυτόν τον τρόπο αν ο φορέας σας σάς έδωσε τον κοινό κωδικό για να δηλώσετε ποιος θα ψηφίσει.', 'Use this tab if your organization shared its common access key so you can designate who will vote.') ?>
                </p>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg" data-busy-text="<?= t('Έλεγχος κωδικού…', 'Verifying key…') ?>">
                <?= t('Είσοδος στον Φορέα μου', 'Enter My Organization') ?>
            </button>
        </form>
    </div>
</div>
