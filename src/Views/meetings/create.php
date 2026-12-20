<?php
use Convota\Security\Csrf;
?>
<div style="max-width: 720px; margin: 0 auto;">
    <div class="page-header">
        <div>
            <h1>Προγραμματισμός συνεδρίασης</h1>
            <p class="page-subtitle">
                Δημιουργήστε μια νέα συνεδρίαση Γενικής Συνέλευσης για καταγραφή παρουσιών και ψηφοφοριών.
            </p>
        </div>
        <div class="btn-row">
            <a href="<?= url('/meetings') ?>" class="btn btn-secondary btn-sm">← Επιστροφή</a>
        </div>
    </div>

    <form action="<?= url('/meetings/create') ?>" method="POST" data-prevent-double>
        <?= Csrf::field() ?>

        <section class="card">
            <div class="card-body">
                <div class="field">
                    <label class="form-label" for="title">Τίτλος συνεδρίασης <span class="req-mark">*</span></label>
                    <input type="text" id="title" name="title" class="form-control" placeholder="π.χ. 2η Τακτική Γενική Συνέλευση 2026" required autofocus>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="scheduled_at">Ημερομηνία &amp; ώρα (UTC)</label>
                        <input type="datetime-local" id="scheduled_at" name="scheduled_at" class="form-control" value="<?= date('Y-m-d\TH:i') ?>" required>
                    </div>
                    <div class="field">
                        <label class="form-label" for="location">Τόπος / Τρόπος διεξαγωγής</label>
                        <input type="text" id="location" name="location" class="form-control" placeholder="π.χ. Κοζάνη / Υβριδικά">
                    </div>
                </div>

                <div class="field">
                    <label class="form-label" for="description">Ημερήσια διάταξη / Περιγραφή</label>
                    <textarea id="description" name="description" class="form-control" rows="3" placeholder="Σύντομη περιγραφή των θεμάτων..."></textarea>
                </div>

                <div class="form-grid" style="align-items: center;">
                    <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; min-height: 2.5rem;">
                        <input type="checkbox" name="require_quorum" value="1" checked style="width: 1.15rem; height: 1.15rem;">
                        <span><strong>Έλεγχος απαρτίας</strong></span>
                    </label>
                    <div class="field">
                        <label class="form-label" for="quorum_percentage">Απαιτούμενο ποσοστό απαρτίας (%)</label>
                        <input type="number" id="quorum_percentage" name="quorum_percentage" class="form-control" value="50.0" step="0.5" min="1" max="100">
                    </div>
                </div>

                <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; min-height: 2.5rem;">
                    <input type="checkbox" name="notify_members" value="1" style="width: 1.15rem; height: 1.15rem;">
                    <span><strong>Ειδοποίηση με email</strong> σε όλα τα μέλη όλων των φορέων</span>
                </label>
            </div>
        </section>

        <div class="form-actions">
            <a href="<?= url('/meetings') ?>" class="btn btn-secondary">Ακύρωση</a>
            <button type="submit" class="btn btn-primary" data-busy-text="Αποθήκευση…">Αποθήκευση συνεδρίασης</button>
        </div>
    </form>
</div>
