    <!-- Convota About Modal (single source of truth, included by layouts) -->
    <div id="convota-about-modal" class="convota-modal" role="dialog" aria-modal="true" aria-labelledby="convota-about-title" hidden style="display: none;">
        <div class="convota-modal-backdrop" data-close-about></div>
        <div class="convota-modal-content">
            <div class="convota-modal-header">
                <div class="cluster">
                    <img src="<?= url('/assets/images/convota-logo.svg') ?>?v=2" alt="<?= t('Λογότυπο Convota', 'Convota Logo') ?>" width="48" height="48" class="brand-logo brand-logo--modal">
                    <div>
                        <h2 id="convota-about-title" style="font-size: 1.25rem; font-weight: 800; color: var(--primary);">Convota</h2>
                        <p style="font-size: 0.85rem; color: var(--text-muted);"><?= t('Ψηφίζουμε μαζί — Πλατφόρμα Γενικής Συνέλευσης', 'Voting Together — General Assembly Platform') ?></p>
                    </div>
                </div>
                <button type="button" class="convota-modal-close" data-close-about aria-label="<?= t('Κλείσιμο παραθύρου', 'Close dialog') ?>">&times;</button>
            </div>
            <div class="convota-modal-body stack">
                <div>
                    <h3 style="font-size: 0.98rem; font-weight: 700; color: var(--primary); margin-bottom: 0.25rem;"><?= t('Τι είναι το Convota;', 'What is Convota?') ?></h3>
                    <p style="font-size: 0.92rem; color: var(--text-main);">
                        <?= t('Το Convota είναι ένα απλό και αξιόπιστο σύστημα για τη διαχείριση συνελεύσεων, την καταγραφή παρουσιών και απαρτίας, την παροχή εξουσιοδοτήσεων και τη διεξαγωγή μυστικών ή ονομαστικών ψηφοφοριών.', 'Convota is a simple, reliable system for managing assemblies, tracking attendance and quorum, handling proxy authorizations, and running secret or roll-call votes.') ?>
                    </p>
                </div>
                <div>
                    <h3 style="font-size: 0.98rem; font-weight: 700; color: var(--primary); margin-bottom: 0.25rem;"><?= t('Προέλευση ονόματος', 'Name Origin') ?></h3>
                    <p style="font-size: 0.92rem; color: var(--text-main);">
                        <?= t('Από το λατινικό <em>con-</em> (μαζί) + <em>vota</em> (ψήφοι) → <strong>Ψηφίζουμε μαζί</strong>.', 'From Latin <em>con-</em> (together) + <em>vota</em> (votes) → <strong>Voting together</strong>.') ?>
                    </p>
                </div>
                <div class="help-box">
                    <p style="font-weight: 600;">
                        <?= t('Ιδέα, Αρχιτεκτονική και Υλοποίηση: Μηνάς Δασυγένης, Αν. Καθηγητής, Τμήμα Ηλεκτρολόγων Μηχανικών και Μηχανικών Υπολογιστών, Πανεπιστήμιο Δυτικής Μακεδονίας', 'Idea, Architecture & Implementation: Minas Dasygenis, Associate Professor, Dept. of Electrical & Computer Engineering, University of Western Macedonia') ?><br>
                        <?= t('Εργαστήριο Ρομποτικής, Ενσωματωμένων και Ολοκληρωμένων Συστημάτων', 'Laboratory of Robotics, Embedded and Integrated Systems (ROBIS)') ?><br>
                        <a href="http://arch.ece.uowm.gr" target="_blank" rel="noopener">http://arch.ece.uowm.gr</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
