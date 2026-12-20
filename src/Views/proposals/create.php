<?php
use Convota\Security\Csrf;
?>
<div style="max-width: 820px; margin: 0 auto;">
    <div class="page-header">
        <div>
            <h1>Δημιουργία ψηφοφορίας / εκλογών</h1>
            <p class="page-subtitle">
                Ορίστε το θέμα, αν θα είναι μυστική ή ονομαστική, τις επιλογές και το χρονικό πλαίσιο.
            </p>
        </div>
        <div class="btn-row">
            <a href="<?= url('/proposals') ?>" class="btn btn-secondary btn-sm">← Επιστροφή</a>
        </div>
    </div>

    <form action="<?= url('/proposals/create') ?>" method="POST" data-prevent-double>
        <?= Csrf::field() ?>

        <section class="card">
            <div class="card-header">
                <h2>Βασικά στοιχεία θέματος</h2>
            </div>
            <div class="card-body">
                <div class="field">
                    <label class="form-label" for="title">Τίτλος ψηφοφορίας / θέματος <span class="req-mark">*</span></label>
                    <input type="text" id="title" name="title" class="form-control" placeholder="π.χ. Έγκριση προϋπολογισμού 2026" required autofocus>
                </div>

                <div class="field">
                    <label class="form-label" for="meeting_id">Συνδεδεμένη συνεδρίαση (προαιρετικό)</label>
                    <select id="meeting_id" name="meeting_id" class="form-control">
                        <option value="">— Ανεξάρτητη ηλεκτρονική ψηφοφορία —</option>
                        <?php foreach ($meetings as $m): ?>
                            <option value="<?= (int)$m['id'] ?>"><?= htmlspecialchars($m['title']) ?> (<?= htmlspecialchars($m['scheduled_at']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label class="form-label" for="description">Περιγραφή / επεξήγηση</label>
                    <textarea id="description" name="description" class="form-control" rows="3" placeholder="Περιγράψτε σύντομα τι ψηφίζουν τα μέλη..."></textarea>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>Είδος ψηφοφορίας &amp; μυστικότητα</h2>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="voting_type">Τύπος επιλογών</label>
                        <select id="voting_type" name="voting_type" class="form-control" onchange="toggleOptionsBox(this.value)">
                            <option value="yes_no_abstain">ΝΑΙ / ΟΧΙ / ΑΠΟΧΗ</option>
                            <option value="multiple_choice">Πολλαπλής επιλογής / Υποψήφιοι</option>
                        </select>
                    </div>

                    <div class="field">
                        <label class="form-label" for="is_secret">Μυστικότητα</label>
                        <select id="is_secret" name="is_secret" class="form-control">
                            <option value="1">Μυστική ψηφοφορία (ανώνυμη κάλπη)</option>
                            <option value="0">Ονομαστική ψηφοφορία (εμφανίζεται στα πρακτικά)</option>
                        </select>
                    </div>
                </div>

                <div id="custom-options-box" class="field" style="display: none; background: #f8fafc; padding: var(--s4); border-radius: var(--radius-sm); border: 1px solid var(--border-light);">
                    <label class="form-label" for="options_textarea">Επιλογές (μία ανά γραμμή)</label>
                    <textarea id="options_textarea" name="options" class="form-control" rows="4" placeholder="Υποψήφιος Α&#10;Υποψήφιος Β&#10;Αποχή"></textarea>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>Χρονικό πλαίσιο &amp; απαρτία</h2>
            </div>
            <div class="card-body">
                <div class="field">
                    <label class="form-label" for="timing_mode">Άνοιγμα &amp; κλείσιμο ψηφοφορίας</label>
                    <select id="timing_mode" name="timing_mode" class="form-control" onchange="toggleTimingBox(this.value)">
                        <option value="manual">Χειροκίνητα (το ελέγχει ο Πρόεδρος ζωντανά)</option>
                        <option value="scheduled">Προγραμματισμένα (από ημερομηνία/ώρα έως ημερομηνία/ώρα)</option>
                    </select>
                </div>

                <div id="scheduled-timing-box" class="form-grid" style="display: none;">
                    <div class="field">
                        <label class="form-label" for="start_time">Έναρξη (UTC)</label>
                        <input type="datetime-local" id="start_time" name="start_time" class="form-control" value="<?= date('Y-m-d\TH:i') ?>">
                    </div>
                    <div class="field">
                        <label class="form-label" for="end_time">Λήξη (UTC)</label>
                        <input type="datetime-local" id="end_time" name="end_time" class="form-control" value="<?= date('Y-m-d\TH:i', time() + 86400 * 2) ?>">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="quorum_percentage">Απαιτούμενη απαρτία (%)</label>
                        <input type="number" id="quorum_percentage" name="quorum_percentage" class="form-control" value="50.0" step="0.5" min="1" max="100">
                    </div>
                    <div class="field">
                        <label class="form-label" for="majority_percentage">Απαιτούμενη πλειοψηφία (%)</label>
                        <input type="number" id="majority_percentage" name="majority_percentage" class="form-control" value="50.0" step="0.5" min="1" max="100">
                    </div>
                </div>

                <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; min-height: 2.5rem;">
                    <input type="checkbox" name="notify_members_on_start" value="1" checked style="width: 1.15rem; height: 1.15rem;">
                    <span><strong>Ενημέρωση με email:</strong> ειδοποίηση όλων των μελών όταν ανοίξει η ψηφοφορία.</span>
                </label>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2>Εφορευτική επιτροπή (προαιρετικό)</h2>
            </div>
            <div class="card-body">
                <p class="form-text">Επιλέξτε αν θέλετε κάποιοι φορείς να έχουν δικαίωμα επίβλεψης αυτής της ψηφοφορίας.</p>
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
            <a href="<?= url('/proposals') ?>" class="btn btn-secondary">Ακύρωση</a>
            <button type="submit" class="btn btn-success btn-lg" data-busy-text="Δημιουργία…">Δημιουργία ψηφοφορίας</button>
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
