<?php
use Convota\Security\Csrf;
?>
<div style="max-width: 820px; margin: 0 auto;">
    <div class="page-header">
        <div>
            <h1><?= t('Προσθήκη νέου φορέα', 'Add New Organization') ?></h1>
            <p class="page-subtitle">
                <?= t('Μόνο το όνομα του φορέα και τα στοιχεία του πρώτου μέλους είναι υποχρεωτικά. Όλα τα υπόλοιπα είναι προαιρετικά.', 'Only the organization name and first member details are required. Everything else is optional.') ?>
            </p>
        </div>
        <div class="btn-row">
            <a href="<?= url('/organizations') ?>" class="btn btn-secondary btn-sm">← <?= t('Επιστροφή', 'Back') ?></a>
        </div>
    </div>

    <form action="<?= url('/organizations/create') ?>" method="POST" data-prevent-double>
        <?= Csrf::field() ?>

        <section class="card">
            <div class="card-header">
                <h2><?= t('Στοιχεία φορέα', 'Organization Details') ?></h2>
            </div>
            <div class="card-body">
                <div class="field">
                    <label class="form-label" for="name"><?= t('Επωνυμία φορέα', 'Organization Name') ?> <span class="req-mark">*</span></label>
                    <input type="text" id="name" name="name" class="form-control" placeholder="<?= t('π.χ. Πανεπιστήμιο Δυτικής Μακεδονίας', 'e.g. University of Western Macedonia') ?>" required autofocus>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="short_name"><?= t('Σύντομο όνομα / Ακρωνύμιο', 'Short Name / Acronym') ?></label>
                        <input type="text" id="short_name" name="short_name" class="form-control" placeholder="<?= t('π.χ. ΠΔΜ', 'e.g. UOWM') ?>">
                    </div>
                    <div class="field">
                        <label class="form-label" for="country"><?= t('Χώρα', 'Country') ?></label>
                        <input type="text" id="country" name="country" class="form-control" placeholder="<?= t('π.χ. Ελλάδα', 'e.g. Greece') ?>">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="website"><?= t('Ιστοσελίδα', 'Website') ?></label>
                        <input type="url" id="website" name="website" class="form-control" placeholder="https://...">
                    </div>
                    <div class="field">
                        <label class="form-label" for="voting_weight"><?= t('Βαρύτητα ψήφου', 'Voting Weight') ?></label>
                        <input type="number" id="voting_weight" name="voting_weight" class="form-control" value="1.0" step="0.1" min="0">
                        <p class="form-text"><?= t('Προεπιλογή: 1 ψήφος (μπορεί να αλλάξει, π.χ. 2 ψήφοι).', 'Default: 1 vote (adjustable, e.g. 2 votes).') ?></p>
                    </div>
                </div>

                <div class="field">
                    <label class="form-label" for="description"><?= t('Περιγραφή / Σημειώσεις', 'Description / Notes') ?></label>
                    <textarea id="description" name="description" class="form-control" rows="2" placeholder="<?= t('Σύντομη περιγραφή του φορέα...', 'Brief organization notes...') ?>"></textarea>
                </div>

                <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; min-height: 2.5rem;">
                    <input type="checkbox" name="is_observer" value="1" style="width: 1.15rem; height: 1.15rem;">
                    <span><strong><?= t('Παρατηρητής', 'Observer') ?></strong> <?= t('(0 ψήφοι — συμμετέχει στις παρουσίες και βλέπει αποτελέσματα, δεν ψηφίζει)', '(0 votes — counted in attendance, cannot vote)') ?></span>
                </label>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2><?= t('Πρώτο μέλος (τακτικός εκπρόσωπος)', 'First Member (Primary Delegate)') ?></h2>
            </div>
            <div class="card-body">
                <p class="form-text">
                    <?= t('Το μέλος αυτό θα λάβει αυτόματα email καλωσορίσματος για να ορίσει τον κωδικό του.', 'This member will automatically receive a welcome email to set their password.') ?>
                </p>

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="first_member_name"><?= t('Όνομα', 'First Name') ?> <span class="req-mark">*</span></label>
                        <input type="text" id="first_member_name" name="first_member_name" class="form-control" required>
                    </div>
                    <div class="field">
                        <label class="form-label" for="first_member_surname"><?= t('Επώνυμο', 'Surname') ?> <span class="req-mark">*</span></label>
                        <input type="text" id="first_member_surname" name="first_member_surname" class="form-control" required>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="first_member_email">Email <span class="req-mark">*</span></label>
                        <input type="email" id="first_member_email" name="first_member_email" class="form-control" placeholder="convota@email.vlsi.gr" required>
                    </div>
                    <div class="field">
                        <label class="form-label" for="first_member_telephone"><?= t('Τηλέφωνο (προαιρετικό)', 'Telephone (optional)') ?></label>
                        <input type="tel" id="first_member_telephone" name="first_member_telephone" class="form-control" placeholder="+30 24610 56500">
                    </div>
                </div>
            </div>
        </section>

        <div class="form-actions">
            <a href="<?= url('/organizations') ?>" class="btn btn-secondary"><?= t('Ακύρωση', 'Cancel') ?></a>
            <button type="submit" class="btn btn-primary" data-busy-text="<?= t('Δημιουργία…', 'Creating…') ?>"><?= t('Δημιουργία φορέα &amp; αποστολή email', 'Create Organization &amp; Send Email') ?></button>
        </div>
    </form>
</div>
