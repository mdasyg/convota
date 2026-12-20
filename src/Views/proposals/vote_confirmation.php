<div style="max-width: 680px; margin: var(--s6) auto;">
    <div class="card" style="border: 2px solid var(--success); text-align: center;">
        <div class="card-body" style="padding: var(--s8) var(--s5); align-items: center;">
            <span style="font-size: 3rem;" aria-hidden="true">✅</span>

            <h1 style="font-size: 1.55rem; font-weight: 800; color: var(--success);">
                <?= t('Η ψήφος σας καταχωρήθηκε με επιτυχία!', 'Your vote has been recorded!') ?>
            </h1>

            <p style="font-size: 1rem; color: var(--text-main);">
                <?= t('Ευχαριστούμε για τη συμμετοχή σας στο θέμα', 'Thank you for participating in') ?> «<strong><?= htmlspecialchars($proposal['title']) ?></strong>».
            </p>

            <?php if (!empty($result['proxy_count']) && (int)$result['proxy_count'] > 0): ?>
                <div class="alert alert-success" style="width: 100%; text-align: left; margin-bottom: 0;">
                    <span>
                        <strong><?= t('Ενημέρωση εξουσιοδοτήσεων:', 'Proxy confirmation:') ?></strong> <?= t('Συνολική βαρύτητα που καταχωρήθηκε:', 'Total weight recorded:') ?>
                        <strong><?= htmlspecialchars((string)($result['total_weight'] ?? 1)) ?> <?= t('ψήφοι', 'votes') ?></strong>.
                        <?= t('Στάλθηκε αυτόματα email επιβεβαίωσης συμμετοχής (χωρίς την επιλογή ψήφου) στα ενεργά μέλη των φορέων που σάς εξουσιοδότησαν:', 'A participation-only confirmation email (without the vote choice) was sent to all active members of the authorizing organizations:') ?>
                        <strong><?= htmlspecialchars(implode(', ', $result['proxied_organizations'] ?? [])) ?></strong>.
                    </span>
                </div>
            <?php else: ?>
                <div class="alert alert-info" style="width: 100%; text-align: left; margin-bottom: 0;">
                    <span>
                        <?= t('Στάλθηκε αυτόματο email επιβεβαίωσης στα μέλη του φορέα σας ότι η ψήφος καταχωρήθηκε.', 'An automatic confirmation email was sent to your organization\'s members that participation was recorded.') ?>
                    </span>
                </div>
            <?php endif; ?>

            <?php if (!empty($result['receipt_hash'])): ?>
                <div style="width: 100%; background: #f8fafc; border: 1px solid var(--border); border-radius: var(--radius-sm); padding: var(--s4); text-align: left;">
                    <div class="cluster cluster--between" style="margin-bottom: var(--s2);">
                        <strong style="font-size: 0.9rem; color: var(--primary);"><?= t('Κωδικός απόδειξης ψήφου', 'Ballot receipt hash') ?></strong>
                        <button type="button" class="btn btn-secondary btn-sm" data-copy="<?= htmlspecialchars($result['receipt_hash']) ?>">
                            <?= t('Αντιγραφή', 'Copy') ?>
                        </button>
                    </div>
                    <div class="break-anywhere" style="font-family: monospace; font-size: 0.85rem; background: #ffffff; padding: var(--s3); border-radius: 6px; border: 1px solid var(--border-light);">
                        <?= htmlspecialchars($result['receipt_hash']) ?>
                    </div>
                    <p class="form-text" style="margin-top: var(--s2);">
                        <?= t('Φυλάξτε αυτόν τον κωδικό αν θέλετε να ελέγξετε αργότερα στον πίνακα «Έλεγχος ψήφου» ότι η ψήφος σας μέτρησε στο τελικό αποτέλεσμα.', 'Save this receipt hash if you wish to verify later on "Verify Receipt" that your ballot was included in the final tally.') ?>
                    </p>
                </div>
            <?php endif; ?>

            <div class="btn-row" style="justify-content: center; margin-top: var(--s4);">
                <a href="<?= url('/dashboard') ?>" class="btn btn-primary"><?= t('Επιστροφή στην Αρχική', 'Back to Dashboard') ?></a>
                <a href="<?= url('/proposals/verify-receipt?proposal_id=' . (int)$proposal['id']) ?>" class="btn btn-secondary"><?= t('Έλεγχος ψήφου', 'Verify Receipt') ?></a>
            </div>
        </div>
    </div>
</div>
