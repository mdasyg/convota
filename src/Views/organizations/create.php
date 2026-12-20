<?php
use Convota\Security\Csrf;
?>
<div style="max-width: 820px; margin: 0 auto;">
    <div class="page-header">
        <div>
            <h1>Προσθήκη νέου φορέα</h1>
            <p class="page-subtitle">
                Μόνο το όνομα του φορέα και τα στοιχεία του πρώτου μέλους είναι υποχρεωτικά. Όλα τα υπόλοιπα είναι προαιρετικά.
            </p>
        </div>
        <div class="btn-row">
            <a href="<?= url('/organizations') ?>" class="btn btn-secondary btn-sm">← Επιστροφή</a>
        </div>
    </div>

    <form action="<?= url('/organizations/create') ?>" method="POST" data-prevent-double>
        <?= Csrf::field() ?>

        <section class="card">
            <div class="card-header">
                <h2>Στοιχεία φορέα</h2>
            </div>
            <div class="card-body">
                <div class="field">
                    <label class="form-label" for="name">Επωνυμία φορέα <span class="req-mark">*</span></label>
                    <input type="text" id="name" name="name" class="form-control" placeholder="π.χ. Πανεπιστήμιο Δυτικής Μακεδονίας" required autofocus>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="short_name">Σύντομο όνομα / Ακρωνύμιο</label>
                        <input type="text" id="short_name" name="short_name" class="form-control" placeholder="π.χ. ΠΔΜ">
                    </div>
                    <div class="field">
                        <label class="form-label" for="country">Χώρα</label>
                        <input type="text" id="country" name="country" class="form-control" placeholder="π.χ. Ελλάδα">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="website">Ιστοσελίδα</label>
                        <input type="url" id="website" name="website" class="form-control" placeholder="https://...">
                    </div>
                    <div class="field">
                        <label class="form-label" for="voting_weight">Βαρύτητα ψήφου</label>
                        <input type="number" id="voting_weight" name="voting_weight" class="form-control" value="1.0" step="0.1" min="0">
                        <p class="form-text">Προεπιλογή: 1 ψήφος (μπορεί να αλλάξει, π.χ. 2 ψήφοι).</p>
                    </div>
                </div>

                <div class="field">
                    <label class="form-label" for="description">Περιγραφή / Σημειώσεις</label>
                    <textarea id="description" name="description" class="form-control" rows="2" placeholder="Σύντομη περιγραφή του φορέα..."></textarea>
                </div>

                <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; min-height: 2.5rem;">
                    <input type="checkbox" name="is_observer" value="1" style="width: 1.15rem; height: 1.15rem;">
                    <span><strong>Παρατηρητής</strong> (0 ψήφοι — συμμετέχει στις παρουσίες και βλέπει αποτελέσματα, δεν ψηφίζει)</span>
                </label>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>Πρώτο μέλος (τακτικός εκπρόσωπος)</h2>
            </div>
            <div class="card-body">
                <p class="form-text">
                    Το μέλος αυτό θα λάβει αυτόματα email καλωσορίσματος για να ορίσει τον κωδικό του.
                </p>

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="first_member_name">Όνομα <span class="req-mark">*</span></label>
                        <input type="text" id="first_member_name" name="first_member_name" class="form-control" required>
                    </div>
                    <div class="field">
                        <label class="form-label" for="first_member_surname">Επώνυμο <span class="req-mark">*</span></label>
                        <input type="text" id="first_member_surname" name="first_member_surname" class="form-control" required>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="first_member_email">Email <span class="req-mark">*</span></label>
                        <input type="email" id="first_member_email" name="first_member_email" class="form-control" placeholder="convota@email.vlsi.gr" required>
                    </div>
                    <div class="field">
                        <label class="form-label" for="first_member_telephone">Τηλέφωνο (προαιρετικό)</label>
                        <input type="tel" id="first_member_telephone" name="first_member_telephone" class="form-control" placeholder="+30 24610 56500">
                    </div>
                </div>
            </div>
        </section>

        <div class="form-actions">
            <a href="<?= url('/organizations') ?>" class="btn btn-secondary">Ακύρωση</a>
            <button type="submit" class="btn btn-primary" data-busy-text="Δημιουργία…">Δημιουργία φορέα &amp; αποστολή email</button>
        </div>
    </form>
</div>
