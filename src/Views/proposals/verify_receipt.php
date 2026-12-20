<div style="max-width: 720px; margin: 0 auto;">
    <div class="page-header">
        <div>
            <h1>Έλεγχος απόδειξης ψήφου</h1>
            <p class="page-subtitle">
                Επικολλήστε τον κωδικό απόδειξης που λάβατε μετά την ψηφοφορία για να επιβεβαιώσετε ότι η ψήφος σας καταμετρήθηκε.
            </p>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form action="<?= url('/proposals/verify-receipt') ?>" method="GET">
                <div class="field">
                    <label class="form-label" for="proposal_id">Επιλέξτε ψηφοφορία</label>
                    <select id="proposal_id" name="proposal_id" class="form-control" required>
                        <option value="">— Επιλέξτε θέμα —</option>
                        <?php foreach ($allProposals as $p): ?>
                            <option value="<?= (int)$p['id'] ?>" <?= (isset($proposalId) && $proposalId === (int)$p['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['title']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label class="form-label" for="receipt_hash">Κωδικός απόδειξης ψήφου</label>
                    <input type="text" id="receipt_hash" name="receipt_hash" class="form-control" placeholder="Επικολλήστε εδώ τον κωδικό..." value="<?= htmlspecialchars($receiptHash ?? '') ?>" required style="font-family: monospace;">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Έλεγχος καταμέτρησης</button>
                </div>
            </form>
        </div>
    </div>

    <?php if (!empty($receiptHash)): ?>
        <?php if (!empty($verificationResult)): ?>
            <div class="card" style="border: 2px solid var(--success); background: var(--success-bg);">
                <div class="card-body" style="text-align: center; align-items: center; padding: var(--s6);">
                    <span style="font-size: 2.5rem;" aria-hidden="true">✅</span>
                    <h2 style="color: var(--success); font-size: 1.25rem;">Η ψήφος βρέθηκε και καταμετρήθηκε!</h2>
                    <p>Ο κωδικός επιβεβαιώθηκε στην ψηφοφορία <strong><?= htmlspecialchars($proposal['title']) ?></strong>.</p>
                    <div class="break-anywhere" style="font-family: monospace; font-size: 0.85rem; background: #ffffff; padding: var(--s3); border-radius: 6px; border: 1px solid var(--border); width: 100%;">
                        <?= htmlspecialchars($verificationResult['receipt_hash']) ?>
                    </div>
                    <p class="form-text">
                        Επιλογή: <strong><?= htmlspecialchars($verificationResult['option_text']) ?></strong> | Βαρύτητα: <strong><?= htmlspecialchars((string)$verificationResult['vote_weight']) ?></strong> | Ώρα: <?= htmlspecialchars($verificationResult['created_at']) ?> UTC
                    </p>
                </div>
            </div>
        <?php else: ?>
            <div class="card" style="border: 2px solid var(--danger); background: var(--danger-bg);">
                <div class="card-body" style="text-align: center; align-items: center; padding: var(--s6);">
                    <span style="font-size: 2.5rem;" aria-hidden="true">❌</span>
                    <h2 style="color: var(--danger); font-size: 1.25rem;">Δεν βρέθηκε αντίστοιχη απόδειξη</h2>
                    <p>Ελέγξτε ότι επιλέξατε τη σωστή ψηφοφορία και αντιγράψατε ολόκληρο τον κωδικό χωρίς κενά.</p>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
