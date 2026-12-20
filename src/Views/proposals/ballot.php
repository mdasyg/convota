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
            <span class="badge badge-success"><?= t('Ψηφοφορία ανοιχτή', 'Voting open') ?></span>
            <span class="badge <?= $proposal['is_secret'] ? 'badge-primary' : 'badge-info' ?>">
                <?= $proposal['is_secret'] ? t('Μυστική ψηφοφορία', 'Secret ballot') : t('Ονομαστική ψηφοφορία', 'Open ballot') ?>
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
                    <div class="form-text" style="font-weight: 700;"><?= t('Ψηφίζετε ως', 'Voting as') ?></div>
                    <div style="font-size: 1.08rem; font-weight: 700; color: var(--text-main);">
                        <?= htmlspecialchars($org['name']) ?> — <?= htmlspecialchars($userName) ?>
                    </div>
                </div>
                <span class="badge badge-primary" style="font-size: 0.9rem; padding: 0.4rem 0.85rem;">
                    <?= t('Βαρύτητα:', 'Weight:') ?> <?= htmlspecialchars((string)$totalWeight) ?> <?= $totalWeight == 1.0 ? t('ψήφος', 'vote') : t('ψήφοι', 'votes') ?>
                </span>
            </div>

            <?php if (!empty($incomingProxies)): ?>
                <div class="help-box" style="border-left-color: var(--success); background: var(--success-bg); border-color: var(--success-border);">
                    <strong><?= t('Η ψήφος σας μετράει ενισχυμένη λόγω εξουσιοδότησης!', 'Your vote carries combined proxy weight!') ?></strong>
                    <p>
                        <?= t('Θα καταχωρηθούν συνολικά', 'A total of') ?> <strong><?= htmlspecialchars((string)$totalWeight) ?> <?= t('ψήφοι', 'votes') ?></strong>:
                        <?= htmlspecialchars((string)$ownWeight) ?> (<?= t('δική σας', 'own') ?>)
                        + <?= htmlspecialchars((string)$proxyWeight) ?> (<?= t('εξουσιοδότηση από:', 'proxy from:') ?> <strong><?= htmlspecialchars(implode(', ', array_column($incomingProxies, 'grantor_org_name'))) ?></strong>).
                    </p>
                    <p style="font-size: 0.88rem;"><?= t('Μετά την υποβολή, όλα τα ενεργά μέλη των φορέων που σάς εξουσιοδότησαν θα λάβουν αυτόματα email επιβεβαίωσης συμμετοχής (<strong>χωρίς</strong> να αποστέλλεται η επιλογή ψήφου).', 'After submission, all active members of the authorizing organizations will receive a participation-only confirmation email (<strong>never</strong> your vote choice).') ?></p>
                </div>
            <?php elseif (!empty($isExternalProxy)): ?>
                <div class="help-box">
                    <strong><?= t('Ψηφίζετε με εξουσιοδότηση', 'Voting via proxy authorization') ?></strong>
                    <p><?= t('Μετά την υποβολή, όλα τα ενεργά μέλη του εξουσιοδοτούντος φορέα «' . htmlspecialchars($org['name']) . '» θα λάβουν email επιβεβαίωσης συμμετοχής (<strong>χωρίς</strong> να αποστέλλεται η επιλογή ψήφου).', 'After submission, all active members of "' . htmlspecialchars($org['name']) . '" will receive a participation-only confirmation email (<strong>never</strong> your vote choice).') ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($alreadyVoted): ?>
        <div class="card" style="border: 2px solid var(--success); background: var(--success-bg);">
            <div class="card-body" style="text-align: center; padding: var(--s8) var(--s5); align-items: center;">
                <span style="font-size: 2.75rem;" aria-hidden="true">✅</span>
                <h2 style="font-size: 1.35rem; font-weight: 700; color: var(--success);">
                    <?= t('Ο φορέας έχει ήδη ψηφίσει σε αυτό το θέμα', 'Your organization has already voted on this proposal') ?>
                </h2>
                <p>
                    <?= t('Η ψήφος καταχωρήθηκε από:', 'Vote cast by:') ?> <strong><?= htmlspecialchars($participation['voter_name_snapshot'] ?? $userName) ?></strong>
                </p>
                <p class="form-text"><?= t('Ημερομηνία:', 'Timestamp:') ?> <?= htmlspecialchars($participation['voted_at'] ?? '') ?> UTC</p>
                <div class="btn-row" style="margin-top: var(--s3);">
                    <a href="<?= url('/dashboard') ?>" class="btn btn-primary"><?= t('Επιστροφή στην Αρχική', 'Back to Dashboard') ?></a>
                </div>
            </div>
        </div>
    <?php elseif (!empty($outgoingProxy)): ?>
        <div class="card" style="border: 2px solid #d97706; background: var(--warning-bg);">
            <div class="card-body" style="text-align: center; padding: var(--s6) var(--s5); align-items: center;">
                <span style="font-size: 2.5rem;" aria-hidden="true">🤝</span>
                <h2 style="font-size: 1.25rem; font-weight: 700; color: #78350f;">
                    <?= t('Έχετε δώσει ενεργή εξουσιοδότηση', 'You have an active outgoing proxy') ?>
                </h2>
                <p>
                    <?= t('Έχετε εξουσιοδοτήσει τον/την', 'You authorized') ?> <strong><?= htmlspecialchars($outgoingProxy['proxy_name'] ?: $outgoingProxy['proxy_email']) ?></strong> <?= t('να ψηφίσει εκ μέρους σας. Αν θέλετε να ψηφίσετε αυτοπροσώπως, αποσύρετε πρώτα την εξουσιοδότηση.', 'to vote on your behalf. To vote directly, revoke the proxy first.') ?>
                </p>
                <div class="btn-row" style="margin-top: var(--s3);">
                    <a href="<?= url('/proxies') ?>" class="btn btn-primary"><?= t('Διαχείριση Εξουσιοδοτήσεων', 'Manage Proxies') ?></a>
                    <a href="<?= url('/dashboard') ?>" class="btn btn-secondary"><?= t('Επιστροφή', 'Back') ?></a>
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
                    <h2><?= t('Επιλέξτε την ψήφο σας', 'Choose your ballot option') ?></h2>
                </div>
                <div class="card-body">
                    <p class="form-text">
                        <?= t('Πατήστε μία από τις παρακάτω επιλογές και στη συνέχεια «Υποβολή Ψήφου».', 'Select one option below and click "Cast Vote".') ?>
                        <?php if ($proposal['is_secret']): ?>
                            <?= t('Η ψηφοφορία είναι <strong>μυστική</strong> — η επιλογή σας δεν συνδέεται με το όνομά σας στον πίνακα ψήφων', 'This ballot is <strong>secret</strong> — your choice is never linked to your identity in the ballot table') ?><?php if (!empty($incomingProxies) || !empty($isExternalProxy)): ?> <?= t('και δεν αποστέλλεται σε κανένα email (στέλνεται μόνο επιβεβαίωση συμμετοχής)', 'and is never included in any email (participation-only confirmation is sent)') ?><?php endif; ?>.
                        <?php else: ?>
                            <?= t('Η ψηφοφορία είναι <strong>ονομαστική</strong> — η επιλογή σας φαίνεται στα πρακτικά μετά τη λήξη.', 'This ballot is <strong>open (roll-call)</strong> — your choice appears in the minutes after voting closes.') ?>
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
                <a href="<?= url('/dashboard') ?>" class="btn btn-secondary"><?= t('Ακύρωση', 'Cancel') ?></a>
                <button type="submit" class="btn btn-success btn-lg" data-busy-text="<?= t('Καταχώρηση ψήφου…', 'Recording vote…') ?>" onclick="return confirm('<?= t('Επιβεβαίωση υποβολής ψήφου (βαρύτητα: ' . htmlspecialchars((string)$totalWeight) . ');', 'Confirm submitting vote (weight: ' . htmlspecialchars((string)$totalWeight) . ')?') ?>');">
                    <?= t('Υποβολή Ψήφου', 'Cast Vote') ?>
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>
