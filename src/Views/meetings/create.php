<?php
use Convota\Security\Csrf;
?>
<div style="max-width: 720px; margin: 0 auto;">
    <div class="page-header">
        <div>
            <h1><?= t('Προγραμματισμός συνεδρίασης', 'Schedule Meeting') ?></h1>
            <p class="page-subtitle">
                <?= t('Δημιουργήστε μια νέα συνεδρίαση Γενικής Συνέλευσης για καταγραφή παρουσιών και ψηφοφοριών.', 'Create a new General Assembly meeting for attendance tracking and voting.') ?>
            </p>
        </div>
        <div class="btn-row">
            <a href="<?= url('/meetings') ?>" class="btn btn-secondary btn-sm">← <?= t('Επιστροφή', 'Back') ?></a>
        </div>
    </div>

    <form action="<?= url('/meetings/create') ?>" method="POST" data-prevent-double>
        <?= Csrf::field() ?>

        <section class="card">
            <div class="card-body">
                <div class="field">
                    <label class="form-label" for="title"><?= t('Τίτλος συνεδρίασης', 'Meeting Title') ?> <span class="req-mark">*</span></label>
                    <input type="text" id="title" name="title" class="form-control" placeholder="<?= t('π.χ. 2η Τακτική Γενική Συνέλευση 2026', 'e.g. 2nd Regular General Assembly 2026') ?>" required autofocus>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="scheduled_at"><?= t('Ημερομηνία &amp; ώρα (UTC)', 'Date &amp; Time (UTC)') ?></label>
                        <input type="datetime-local" id="scheduled_at" name="scheduled_at" class="form-control" value="<?= date('Y-m-d\TH:i') ?>" required>
                    </div>
                    <div class="field">
                        <label class="form-label" for="location"><?= t('Τόπος / Τρόπος διεξαγωγής', 'Location / Format') ?></label>
                        <input type="text" id="location" name="location" class="form-control" placeholder="<?= t('π.χ. Κοζάνη / Υβριδικά', 'e.g. Kozani / Hybrid') ?>">
                    </div>
                </div>

                <div class="field">
                    <label class="form-label" for="description"><?= t('Ημερήσια διάταξη / Περιγραφή', 'Agenda / Description') ?></label>
                    <textarea id="description" name="description" class="form-control" rows="3" placeholder="<?= t('Σύντομη περιγραφή των θεμάτων...', 'Brief summary of agenda items...') ?>"></textarea>
                </div>

                <div class="form-grid" style="align-items: center;">
                    <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; min-height: 2.5rem;">
                        <input type="checkbox" name="require_quorum" value="1" checked style="width: 1.15rem; height: 1.15rem;">
                        <span><strong><?= t('Έλεγχος απαρτίας', 'Require quorum check') ?></strong></span>
                    </label>
                    <div class="field">
                        <label class="form-label" for="quorum_percentage"><?= t('Απαιτούμενο ποσοστό απαρτίας (%)', 'Required quorum percentage (%)') ?></label>
                        <input type="number" id="quorum_percentage" name="quorum_percentage" class="form-control" value="50.0" step="0.5" min="1" max="100">
                    </div>
                </div>

                <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; min-height: 2.5rem;">
                    <input type="checkbox" name="notify_members" value="1" style="width: 1.15rem; height: 1.15rem;">
                    <span><strong><?= t('Ειδοποίηση με email', 'Email notification') ?></strong> <?= t('σε όλα τα μέλη όλων των φορέων', 'to all members of all organizations') ?></span>
                </label>
            </div>
        </section>

        <div class="form-actions">
            <a href="<?= url('/meetings') ?>" class="btn btn-secondary"><?= t('Ακύρωση', 'Cancel') ?></a>
            <button type="submit" class="btn btn-primary" data-busy-text="<?= t('Αποθήκευση…', 'Saving…') ?>"><?= t('Αποθήκευση συνεδρίασης', 'Save Meeting') ?></button>
        </div>
    </form>
</div>
