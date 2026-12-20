<?php
use Convota\Security\Csrf;
?>
<div data-tab-group>
    <div class="auth-tabs" role="tablist" aria-label="Τρόπος εισόδου">
        <button type="button" role="tab" aria-selected="<?= ($activeTab ?? 'member') === 'member' ? 'true' : 'false' ?>" class="auth-tab-btn <?= ($activeTab ?? 'member') === 'member' ? 'active' : '' ?>" data-tab-target="tab-member">
            Με Email
        </button>
        <button type="button" role="tab" aria-selected="<?= ($activeTab ?? '') === 'hash' ? 'true' : 'false' ?>" class="auth-tab-btn <?= ($activeTab ?? '') === 'hash' ? 'active' : '' ?>" data-tab-target="tab-hash">
            Κωδικός Φορέα
        </button>
    </div>

    <!-- Tab 1: Member Email & Password -->
    <div id="tab-member" class="tab-content" role="tabpanel" style="<?= ($activeTab ?? 'member') === 'member' ? 'display: block;' : 'display: none;' ?>">
        <form action="<?= url('/auth/login') ?>" method="POST" data-prevent-double>
            <?= Csrf::field() ?>

            <div class="field">
                <label class="form-label" for="email">Ηλεκτρονικό ταχυδρομείο (Email)</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="convota@email.vlsi.gr" autocomplete="username" required autofocus>
            </div>

            <div class="field">
                <div class="cluster cluster--between">
                    <label class="form-label" for="password">Κωδικός πρόσβασης</label>
                    <a href="<?= url('/auth/forgot-password') ?>" class="auth-helper-link">Ξεχάσατε τον κωδικό;</a>
                </div>
                <div class="input-group input-group--tight">
                    <input type="password" id="password" name="password" class="form-control" placeholder="Εισάγετε τον κωδικό σας" autocomplete="current-password" required>
                    <button type="button" class="btn btn-secondary" data-toggle-password="password" aria-pressed="false" aria-label="Εμφάνιση κωδικού">Εμφάνιση</button>
                </div>
            </div>

            <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; min-height: 2.75rem; font-size: 0.92rem; color: var(--text-main);">
                <input type="checkbox" id="remember_me" name="remember_me" value="1" style="width: 1.15rem; height: 1.15rem; accent-color: var(--primary);">
                <span>Να παραμείνω συνδεδεμένος (30 ημέρες)</span>
            </label>

            <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top: var(--s2);" data-busy-text="Σύνδεση…">
                Είσοδος στη Συνέλευση
            </button>
        </form>
    </div>

    <!-- Tab 2: Organization Shared Access Code -->
    <div id="tab-hash" class="tab-content" role="tabpanel" style="<?= ($activeTab ?? '') === 'hash' ? 'display: block;' : 'display: none;' ?>">
        <form action="<?= url('/auth/hash-login') ?>" method="POST" data-prevent-double>
            <?= Csrf::field() ?>

            <div class="field">
                <label class="form-label" for="hash">Κοινός κωδικός πρόσβασης φορέα</label>
                <div class="input-group">
                    <input type="password" id="hash" name="hash" class="form-control" placeholder="Επικολλήστε τον κωδικό που λάβατε" required>
                    <button type="button" class="btn btn-secondary" data-toggle-password="hash" aria-pressed="false" aria-label="Εμφάνιση κωδικού φορέα">Εμφάνιση</button>
                </div>
                <p class="form-text">
                    Χρησιμοποιήστε αυτόν τον τρόπο αν ο φορέας σας σάς έδωσε τον κοινό κωδικό για να δηλώσετε ποιος θα ψηφίσει.
                </p>
            </div>

            <button type="submit" class="btn btn-success btn-block btn-lg" style="margin-top: var(--s3);" data-busy-text="Είσοδος…">
                Είσοδος στον Φορέα μου
            </button>
        </form>
    </div>

    <div class="help-box" style="margin-top: var(--s5);">
        <strong>Δεν ξέρετε ποια καρτέλα να διαλέξετε;</strong>
        <p style="font-size: 0.86rem;">
            Χρησιμοποιήστε <strong>Με Email</strong> αν έχετε προσωπικό λογαριασμό. Αν λάβατε ειδικό σύνδεσμο εξουσιοδότησης στο email σας, απλώς πατήστε τον σύνδεσμο απευθείας από το μήνυμα.
        </p>
    </div>
</div>
