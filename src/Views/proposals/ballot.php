<?php
use Convota\Security\Csrf;

$totalWeight = !empty($effectiveWeight) ? (float)$effectiveWeight['total_weight'] : (float)$org['voting_weight'];
$ownWeight = !empty($effectiveWeight) ? (float)$effectiveWeight['own_weight'] : (float)$org['voting_weight'];
$proxyWeight = !empty($effectiveWeight) ? (float)$effectiveWeight['proxy_weight'] : 0.0;
$incomingProxies = !empty($effectiveWeight['incoming_proxies']) ? $effectiveWeight['incoming_proxies'] : [];
?>
<div style="max-width: 780px; margin: 0 auto;">
    <div class="stack" style="margin-bottom: var(--s5);">
        <div class="cluster">
            <span class="badge badge-success">Ψηφοφορία ανοιχτή</span>
            <span class="badge <?= $proposal['is_secret'] ? 'badge-primary' : 'badge-info' ?>">
                <?= $proposal['is_secret'] ? 'Μυστική ψηφοφορία' : 'Ονομαστική ψηφοφορία' ?>
            </span>
        </div>
        <h1 style="font-size: clamp(1.35rem, 2.5vw, 1.8rem); font-weight: 800; color: var(--primary);">
            <?= htmlspecialchars($proposal['title']) ?>
        </h1>
        <?php if (!empty($proposal['description'])): ?>
            <p style="color: var(--text-muted); font-size: 0.98rem;">
                <?= nl2br(htmlspecialchars($proposal['description'])) ?>
            </p>
        <?php endif; ?>
    </div>

    <!-- Voter Identity & Combined Proxy Weight Box -->
    <div class="card" style="border-left: 4px solid var(--accent);">
        <div class="card-body">
            <div class="cluster cluster--between">
                <div>
                    <div class="form-text" style="font-weight: 700;">Ψηφίζετε ως</div>
                    <div style="font-size: 1.08rem; font-weight: 700; color: var(--text-main);">
                        <?= htmlspecialchars($org['name']) ?> — <?= htmlspecialchars($userName) ?>
                    </div>
                </div>
                <span class="badge badge-primary" style="font-size: 0.9rem; padding: 0.4rem 0.85rem;">
                    Βαρύτητα: <?= htmlspecialchars((string)$totalWeight) ?> <?= $totalWeight == 1.0 ? 'ψήφος' : 'ψήφοι' ?>
                </span>
            </div>

            <?php if (!empty($incomingProxies)): ?>
                <div class="help-box" style="border-left-color: var(--success); background: var(--success-bg); border-color: var(--success-border);">
                    <strong>Η ψήφος σας μετράει ενισχυμένη λόγω εξουσιοδότησης!</strong>
                    <p>
                        Θα καταχωρηθούν συνολικά <strong><?= htmlspecialchars((string)$totalWeight) ?> ψήφοι</strong>:
                        <?= htmlspecialchars((string)$ownWeight) ?> (δική σας)
                        + <?= htmlspecialchars((string)$proxyWeight) ?> (εξουσιοδότηση από: <strong><?= htmlspecialchars(implode(', ', array_column($incomingProxies, 'grantor_org_name'))) ?></strong>).
                    </p>
                    <p style="font-size: 0.88rem;">Μετά την υποβολή, όλα τα ενεργά μέλη των φορέων που σάς εξουσιοδότησαν θα λάβουν αυτόματα email επιβεβαίωσης συμμετοχής (<strong>χωρίς</strong> να αποστέλλεται η επιλογή ψήφου).</p>
                </div>
            <?php elseif (!empty($isExternalProxy)): ?>
                <div class="help-box">
                    <strong>Ψηφίζετε με εξουσιοδότηση</strong>
                    <p>Μετά την υποβολή, όλα τα ενεργά μέλη του εξουσιοδοτούντος φορέα «<?= htmlspecialchars($org['name']) ?>» θα λάβουν email επιβεβαίωσης συμμετοχής (<strong>χωρίς</strong> να αποστέλλεται η επιλογή ψήφου).</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($alreadyVoted): ?>
        <div class="card" style="border: 2px solid var(--success); background: var(--success-bg);">
            <div class="card-body" style="text-align: center; padding: var(--s8) var(--s5); align-items: center;">
                <span style="font-size: 2.75rem;" aria-hidden="true">✅</span>
                <h2 style="font-size: 1.35rem; font-weight: 700; color: var(--success);">
                    Ο φορέας έχει ήδη ψηφίσει σε αυτό το θέμα
                </h2>
                <p>
                    Η ψήφος καταχωρήθηκε από: <strong><?= htmlspecialchars($participation['voter_name_snapshot'] ?? $userName) ?></strong>
                </p>
                <p class="form-text">Ημερομηνία: <?= htmlspecialchars($participation['voted_at'] ?? '') ?> UTC</p>
                <div class="btn-row" style="margin-top: var(--s3);">
                    <a href="<?= url('/dashboard') ?>" class="btn btn-primary">Επιστροφή στην Αρχική</a>
                </div>
            </div>
        </div>
    <?php elseif (!empty($outgoingProxy)): ?>
        <div class="card" style="border: 2px solid #d97706; background: var(--warning-bg);">
            <div class="card-body" style="text-align: center; padding: var(--s6) var(--s5); align-items: center;">
                <span style="font-size: 2.5rem;" aria-hidden="true">🤝</span>
                <h2 style="font-size: 1.25rem; font-weight: 700; color: #78350f;">
                    Έχετε δώσει ενεργή εξουσιοδότηση
                </h2>
                <p>
                    Έχετε εξουσιοδοτήσει τον/την <strong><?= htmlspecialchars($outgoingProxy['proxy_name'] ?: $outgoingProxy['proxy_email']) ?></strong> να ψηφίσει εκ μέρους σας.
                    Αν θέλετε να ψηφίσετε αυτοπροσώπως, αποσύρετε πρώτα την εξουσιοδότηση.
                </p>
                <div class="btn-row" style="margin-top: var(--s3);">
                    <a href="<?= url('/proxies') ?>" class="btn btn-primary">Διαχείριση Εξουσιοδοτήσεων</a>
                    <a href="<?= url('/dashboard') ?>" class="btn btn-secondary">Επιστροφή</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <form action="<?= url('/proposals/cast-vote') ?>" method="POST" data-prevent-double>
            <?= Csrf::field() ?>
            <input type="hidden" name="proposal_id" value="<?= (int)$proposal['id'] ?>">
            <input type="hidden" name="idempotency_key" value="<?= htmlspecialchars($idempotencyKey) ?>">

            <div class="card">
                <div class="card-header">
                    <h2>Επιλέξτε την ψήφο σας</h2>
                </div>
                <div class="card-body">
                    <p class="form-text">
                        Πατήστε μία από τις παρακάτω επιλογές και στη συνέχεια «Υποβολή Ψήφου».
                        <?php if ($proposal['is_secret']): ?>
                            Η ψηφοφορία είναι <strong>μυστική</strong> — η επιλογή σας δεν συνδέεται με το όνομά σας στον πίνακα ψήφων<?php if (!empty($incomingProxies) || !empty($isExternalProxy)): ?> και δεν αποστέλλεται σε κανένα email (στέλνεται μόνο επιβεβαίωση συμμετοχής)<?php endif; ?>.
                        <?php else: ?>
                            Η ψηφοφορία είναι <strong>ονομαστική</strong> — η επιλογή σας φαίνεται στα πρακτικά μετά τη λήξη.
                        <?php endif; ?>
                    </p>

                    <div class="stack" style="gap: var(--s3);">
                        <?php foreach ($proposal['options'] as $opt): ?>
                            <label class="choice-card">
                                <input type="radio" name="option_id" value="<?= (int)$opt['id'] ?>" required>
                                <span class="choice-card__title"><?= htmlspecialchars($opt['option_text']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="form-actions" style="justify-content: space-between;">
                <a href="<?= url('/dashboard') ?>" class="btn btn-secondary">Ακύρωση</a>
                <button type="submit" class="btn btn-success btn-lg" data-busy-text="Καταχώρηση ψήφου…" onclick="return confirm('Επιβεβαίωση υποβολής ψήφου (βαρύτητα: <?= htmlspecialchars((string)$totalWeight) ?>);');">
                    Υποβολή Ψήφου
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>
