<div style="max-width: 680px; margin: var(--s6) auto;">
    <div class="card" style="border: 2px solid var(--success); text-align: center;">
        <div class="card-body" style="padding: var(--s8) var(--s5); align-items: center;">
            <span style="font-size: 3rem;" aria-hidden="true">✅</span>

            <h1 style="font-size: 1.55rem; font-weight: 800; color: var(--success);">
                Η ψήφος σας καταχωρήθηκε με επιτυχία!
            </h1>

            <p style="font-size: 1rem; color: var(--text-main);">
                Ευχαριστούμε για τη συμμετοχή σας στο θέμα «<strong><?= htmlspecialchars($proposal['title']) ?></strong>».
            </p>

            <?php if (!empty($result['proxy_count']) && (int)$result['proxy_count'] > 0): ?>
                <div class="alert alert-success" style="width: 100%; text-align: left; margin-bottom: 0;">
                    <span>
                        <strong>Ενημέρωση εξουσιοδοτήσεων:</strong> Συνολική βαρύτητα που καταχωρήθηκε:
                        <strong><?= htmlspecialchars((string)($result['total_weight'] ?? 1)) ?> ψήφοι</strong>.
                        Στάλθηκε αυτόματα email επιβεβαίωσης συμμετοχής (χωρίς την επιλογή ψήφου) στα ενεργά μέλη των φορέων που σάς εξουσιοδότησαν:
                        <strong><?= htmlspecialchars(implode(', ', $result['proxied_organizations'] ?? [])) ?></strong>.
                    </span>
                </div>
            <?php else: ?>
                <div class="alert alert-info" style="width: 100%; text-align: left; margin-bottom: 0;">
                    <span>
                        Στάλθηκε αυτόματο email επιβεβαίωσης στα μέλη του φορέα σας ότι η ψήφος καταχωρήθηκε.
                    </span>
                </div>
            <?php endif; ?>

            <?php if (!empty($result['receipt_hash'])): ?>
                <div style="width: 100%; background: #f8fafc; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: var(--s4); text-align: left;">
                    <div class="cluster cluster--between" style="margin-bottom: var(--s2);">
                        <strong style="font-size: 0.9rem; color: var(--primary);">Κωδικός απόδειξης ψήφου</strong>
                        <button type="button" class="btn btn-secondary btn-sm" data-copy="<?= htmlspecialchars($result['receipt_hash']) ?>">
                            Αντιγραφή
                        </button>
                    </div>
                    <div class="break-anywhere" style="font-family: monospace; font-size: 0.85rem; background: #ffffff; padding: var(--s3); border-radius: 6px; border: 1px solid var(--border-light);">
                        <?= htmlspecialchars($result['receipt_hash']) ?>
                    </div>
                    <p class="form-text" style="margin-top: var(--s2);">
                        Φυλάξτε αυτόν τον κωδικό αν θέλετε να ελέγξετε αργότερα στον πίνακα «Έλεγχος ψήφου» ότι η ψήφος σας μέτρησε στο τελικό αποτέλεσμα.
                    </p>
                </div>
            <?php endif; ?>

            <div class="btn-row" style="justify-content: center; margin-top: var(--s3);">
                <?php if (!empty($result['receipt_hash'])): ?>
                    <a href="<?= url('/proposals/verify-receipt?proposal_id=' . (int)$proposal['id'] . '&receipt_hash=' . urlencode($result['receipt_hash'])) ?>" class="btn btn-secondary">Έλεγχος απόδειξης</a>
                <?php endif; ?>
                <a href="<?= url('/dashboard') ?>" class="btn btn-primary">Επιστροφή στην Αρχική</a>
            </div>
        </div>
    </div>
</div>
