<?php
use Convota\Security\Csrf;
?>
<div style="max-width: 820px; margin: 0 auto;">
    <div class="page-header">
        <div>
            <h1><?= t('Δημιουργία ψηφοφορίας / εκλογών', 'Create Proposal / Election') ?></h1>
            <p class="page-subtitle">
                <?= t('Ορίστε το θέμα, αν θα είναι μυστική ή ονομαστική, τις επιλογές και το χρονικό πλαίσιο.', 'Configure the topic, secrecy, ballot options, and schedule.') ?>
            </p>
        </div>
        <div class="btn-row">
            <a href="<?= url('/proposals') ?>" class="btn btn-secondary btn-sm">← <?= t('Επιστροφή', 'Back') ?></a>
        </div>
    </div>

    <form action="<?= url('/proposals/create') ?>" method="POST" data-prevent-double>
        <?= Csrf::field() ?>

        <section class="card">
            <div class="card-header">
                <h2><?= t('Βασικά στοιχεία θέματος', 'Proposal Details') ?></h2>
            </div>
            <div class="card-body">
                <div class="field">
                    <label class="form-label" for="title"><?= t('Τίτλος ψηφοφορίας / θέματος', 'Proposal Title') ?> <span class="req-mark">*</span></label>
                    <input type="text" id="title" name="title" class="form-control" placeholder="<?= t('π.χ. Έγκριση προϋπολογισμού 2026', 'e.g. Approve 2026 Budget') ?>" required autofocus>
                </div>

                <div class="field">
                    <label class="form-label" for="meeting_id"><?= t('Συνδεδεμένη συνεδρίαση (προαιρετικό)', 'Linked meeting (optional)') ?></label>
                    <select id="meeting_id" name="meeting_id" class="form-control">
                        <option value="">— <?= t('Ανεξάρτητη ηλεκτρονική ψηφοφορία', 'Standalone electronic vote') ?> —</option>
                        <?php foreach ($meetings as $m): ?>
                            <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['title']) ?> (<?= htmlspecialchars($m['scheduled_at']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label class="form-label" for="description"><?= t('Περιγραφή / επεξήγηση', 'Description') ?></label>
                    <textarea id="description" name="description" class="form-control" rows="3" placeholder="<?= t('Περιγράψτε σύντομα τι ψηφίζουν τα μέλη...', 'Briefly describe what members are voting on...') ?>"></textarea>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2><?= t('Είδος ψηφοφορίας &amp; μυστικότητα', 'Ballot Type &amp; Secrecy') ?></h2>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="voting_type"><?= t('Τύπος επιλογών', 'Option type') ?></label>
                        <select id="voting_type" name="voting_type" class="form-control" onchange="toggleOptionsBox(this.value)">
                            <option value="yes_no_abstain"><?= t('ΝΑΙ / ΟΧΙ / ΑΠΟΧΗ', 'YES / NO / ABSTAIN') ?></option>
                            <option value="multiple_choice"><?= t('Πολλαπλής επιλογής / Υποψήφιοι', 'Multiple choice / Candidates') ?></option>
                        </select>
                    </div>

                    <div class="field">
                        <label class="form-label" for="is_secret"><?= t('Μυστικότητα', 'Secrecy') ?></label>
                        <select id="is_secret" name="is_secret" class="form-control">
                            <option value="1"><?= t('Μυστική ψηφοφορία (ανώνυμη κάλπη)', 'Secret ballot (decoupled anonymous box)') ?></option>
                            <option value="0"><?= t('Ονομαστική ψηφοφορία (εμφανίζεται στα πρακτικά)', 'Open ballot (recorded in minutes)') ?></option>
                        </select>
                    </div>
                </div>

                <div id="custom-options-box" class="field" style="display: none; background: #f8fafc; padding: var(--s4); border-radius: var(--radius-sm); border: 1px solid var(--border-light);">
                    <label class="form-label" for="options_textarea"><?= t('Επιλογές (μία ανά γραμμή)', 'Options (one per line)') ?></label>
                    <textarea id="options_textarea" name="options" class="form-control" rows="4" placeholder="<?= t("Υποψήφιος Α\nΥποψήφιος Β\nΑποχή", "Candidate A\nCandidate B\nAbstain") ?>"></textarea>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2><?= t('Χρονικό πλαίσιο &amp; απαρτία', 'Schedule &amp; Quorum') ?></h2>
            </div>
            <div class="card-body">
                <div class="field">
                    <label class="form-label" for="timing_mode"><?= t('Άνοιγμα &amp; κλείσιμο ψηφοφορίας', 'Opening &amp; closing mode') ?></label>
                    <select id="timing_mode" name="timing_mode" class="form-control" onchange="toggleTimingBox(this.value)">
                        <option value="manual"><?= t('Χειροκίνητα (το ελέγχει ο Πρόεδρος ζωντανά)', 'Manual (controlled live by President)') ?></option>
                        <option value="scheduled"><?= t('Προγραμματισμένα (από ημερομηνία/ώρα έως ημερομηνία/ώρα)', 'Scheduled (start to end UTC timestamp)') ?></option>
                    </select>
                </div>

                <div id="scheduled-timing-box" class="form-grid" style="display: none;">
                    <div class="field">
                        <label class="form-label" for="start_time"><?= t('Έναρξη (UTC)', 'Start (UTC)') ?></label>
                        <input type="datetime-local" id="start_time" name="start_time" class="form-control" value="<?= date('Y-m-d\TH:i') ?>">
                    </div>
                    <div class="field">
                        <label class="form-label" for="end_time"><?= t('Λήξη (UTC)', 'End (UTC)') ?></label>
                        <input type="datetime-local" id="end_time" name="end_time" class="form-control" value="<?= date('Y-m-d\TH:i', time() + 86400 * 2) ?>">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="quorum_percentage"><?= t('Απαιτούμενη απαρτία (%)', 'Required quorum (%)') ?></label>
                        <input type="number" id="quorum_percentage" name="quorum_percentage" class="form-control" value="50.0" step="0.5" min="1" max="100">
                    </div>
                    <div class="field">
                        <label class="form-label" for="majority_percentage"><?= t('Απαιτούμενη πλειοψηφία (%)', 'Required majority (%)') ?></label>
                        <input type="number" id="majority_percentage" name="majority_percentage" class="form-control" value="50.0" step="0.5" min="1" max="100">
                    </div>
                </div>

                <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; min-height: 2.5rem;">
                    <input type="checkbox" name="notify_members_on_start" value="1" checked style="width: 1.15rem; height: 1.15rem;">
                    <span><strong><?= t('Ενημέρωση με email:', 'Email notification:') ?></strong> <?= t('ειδοποίηση όλων των μελών όταν ανοίξει η ψηφοφορία.', 'notify all members when voting opens.') ?></span>
                </label>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2><?= t('Εφορευτική επιτροπή (προαιρετικό)', 'Supervising Committee (optional)') ?></h2>
            </div>
            <div class="card-body">
                <p class="form-text"><?= t('Επιλέξτε αν θέλετε κάποιοι φορείς να έχουν δικαίωμα επίβλεψης αυτής της ψηφοφορίας.', 'Select organizations authorized to supervise this ballot.') ?></p>
                <div style="max-height: 180px; overflow-y: auto; border: 1px solid var(--border-light); padding: var(--s3); border-radius: var(--radius-sm);">
                    <?php foreach ($organizations as $org): ?>
                        <label style="display: flex; align-items: center; gap: 0.6rem; padding: 0.3rem 0; cursor: pointer; min-height: 2.25rem;">
                            <input type="checkbox" name="supervisor_organizations[]" value="<?= (int)$org['id'] ?>" style="width: 1.1rem; height: 1.1rem;">
                            <span><?= htmlspecialchars($org['name']) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>

        <div class="form-actions">
            <a href="<?= url('/proposals') ?>" class="btn btn-secondary"><?= t('Ακύρωση', 'Cancel') ?></a>
            <button type="submit" class="btn btn-success btn-lg" data-busy-text="<?= t('Δημιουργία…', 'Creating…') ?>"><?= t('Δημιουργία ψηφοφορίας', 'Create Proposal') ?></button>
        </div>
    </form>
</div>

<script nonce="<?= \Convota\Security\SecurityHeaders::getNonce() ?>">
    function toggleOptionsBox(type) {
        document.getElementById('custom-options-box').style.display = (type === 'multiple_choice') ? 'flex' : 'none';
    }
    function toggleTimingBox(mode) {
        document.getElementById('scheduled-timing-box').style.display = (mode === 'scheduled') ? 'grid' : 'none';
    }
</script>
