<div style="max-width: 720px; margin: 0 auto;">
    <div class="page-header">
        <div>
            <h1><?= t('Έλεγχος απόδειξης ψήφου', 'Verify Ballot Receipt') ?></h1>
            <p class="page-subtitle">
                <?= t('Επικολλήστε τον κωδικό απόδειξης που λάβατε μετά την ψηφοφορία για να επιβεβαιώσετε ότι η ψήφος σας καταμετρήθηκε.', 'Paste the receipt hash you received after voting to confirm your ballot was tallied.') ?>
            </p>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form action="<?= url('/proposals/verify-receipt') ?>" method="GET">
                <div class="field">
                    <label class="form-label" for="proposal_id"><?= t('Επιλέξτε ψηφοφορία', 'Select proposal') ?></label>
                    <select id="proposal_id" name="proposal_id" class="form-control" required>
                        <option value="">— <?= t('Επιλέξτε θέμα', 'Select topic') ?> —</option>
                        <?php foreach ($allProposals as $p): ?>
                            <option value="<?= (int)$p['id'] ?>" <?= (isset($proposalId) && $proposalId === (int)$p['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label class="form-label" for="receipt_hash"><?= t('Κωδικός απόδειξης ψήφου', 'Ballot receipt hash') ?></label>
                    <input type="text" id="receipt_hash" name="receipt_hash" class="form-control" placeholder="<?= t('Επικολλήστε εδώ τον κωδικό...', 'Paste receipt hash here...') ?>" value="<?= htmlspecialchars($receiptHash ?? '') ?>" required style="font-family: monospace;">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= t('Έλεγχος καταμέτρησης', 'Verify Receipt') ?></button>
                </div>
            </form>
        </div>
    </div>

    <?php if (!empty($receiptHash)): ?>
        <?php if (!empty($verificationResult)): ?>
            <div class="card" style="border: 2px solid var(--success); background: var(--success-bg);">
                <div class="card-body" style="text-align: center; align-items: center; padding: var(--s6);">
                    <span style="font-size: 2.5rem;" aria-hidden="true">✅</span>
                    <h2 style="color: var(--success); font-size: 1.25rem;"><?= t('Η ψήφος βρέθηκε και καταμετρήθηκε!', 'Ballot found and tallied!') ?></h2>
                    <p><?= t('Ο κωδικός επιβεβαιώθηκε στην ψηφοφορία', 'Receipt verified in proposal') ?> <strong><?= htmlspecialchars($proposal['title']) ?></strong>.</p>
                    <div class="break-anywhere" style="font-family: monospace; font-size: 0.85rem; background: #ffffff; padding: var(--s3); border-radius: 6px; border: 1px solid var(--border); width: 100%;">
                        <?= htmlspecialchars($verificationResult['receipt_hash']) ?>
                    </div>
                    <p class="form-text">
                        <?= t('Επιλογή:', 'Choice:') ?> <strong><?= htmlspecialchars($verificationResult['option_text']) ?></strong> | <?= t('Βαρύτητα:', 'Weight:') ?> <strong><?= htmlspecialchars((string)$verificationResult['vote_weight']) ?></strong> | <?= t('Ώρα:', 'Time:') ?> <?= htmlspecialchars($verificationResult['created_at']) ?> UTC
                    </p>
                </div>
            </div>
        <?php else: ?>
            <div class="card" style="border: 2px solid var(--danger); background: var(--danger-bg);">
                <div class="card-body" style="text-align: center; align-items: center; padding: var(--s6);">
                    <span style="font-size: 2.5rem;" aria-hidden="true">❌</span>
                    <h2 style="color: var(--danger); font-size: 1.25rem;"><?= t('Δεν βρέθηκε αντίστοιχη απόδειξη', 'Matching receipt not found') ?></h2>
                    <p><?= t('Ελέγξτε ότι επιλέξατε τη σωστή ψηφοφορία και αντιγράψατε ολόκληρο τον κωδικό χωρίς κενά.', 'Please verify you selected the right proposal and copied the full receipt hash without extra spaces.') ?></p>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
