<div class="page-header">
    <div>
        <h1>Συνεδριάσεις Γενικής Συνέλευσης</h1>
        <p class="page-subtitle">
            Προγραμματισμένες συνεδριάσεις, παρουσίες φορέων και έλεγχος απαρτίας.
        </p>
    </div>
    <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
        <div class="btn-row">
            <a href="<?= url('/meetings/create') ?>" class="btn btn-primary">+ Νέα συνεδρίαση</a>
        </div>
    <?php endif; ?>
</div>

<section class="card">
    <div class="card-body card-body--flush">
        <?php if (empty($meetings)): ?>
            <div class="empty-state">
                <span class="empty-state__icon" aria-hidden="true">📅</span>
                <div class="empty-state__title">Δεν υπάρχουν συνεδριάσεις ακόμη</div>
                <p>Μόλις προγραμματιστεί μια συνεδρίαση, θα εμφανιστεί εδώ.</p>
                <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
                    <a href="<?= url('/meetings/create') ?>" class="btn btn-primary btn-sm">+ Προγραμματισμός συνεδρίασης</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th>Συνεδρίαση</th>
                        <th>Ημερομηνία &amp; ώρα (UTC)</th>
                        <th>Χώρος / Τρόπος</th>
                        <th>Κατάσταση</th>
                        <th>Παρουσίες</th>
                        <th class="actions-cell">Ενέργεια</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($meetings as $m): ?>
                        <?php
                            $statusLabel = match ($m['status']) {
                                'in_session' => 'Σε εξέλιξη',
                                'registration' => 'Εγγραφή παρουσιών',
                                'concluded' => 'Ολοκληρώθηκε',
                                default => 'Πρόχειρη'
                            };
                            $badgeClass = match ($m['status']) {
                                'in_session' => 'badge-success',
                                'registration' => 'badge-warning',
                                'concluded' => 'badge-secondary',
                                default => 'badge-info'
                            };
                        ?>
                        <tr>
                            <td data-label="Συνεδρίαση">
                                <strong><?= htmlspecialchars($m['title']) ?></strong>
                                <?php if (!empty($m['description'])): ?>
                                    <div class="form-text"><?= htmlspecialchars(mb_substr((string)$m['description'], 0, 90, 'UTF-8')) ?></div>
                                <?php endif; ?>
                            </td>
                            <td data-label="Ημερομηνία"><?= htmlspecialchars($m['scheduled_at']) ?></td>
                            <td data-label="Χώρος"><?= htmlspecialchars($m['location'] ?? 'Διαδικτυακά / Υβριδικά') ?></td>
                            <td data-label="Κατάσταση"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
                            <td data-label="Παρουσίες"><strong><?= (int)$m['attendee_count'] ?></strong> φορείς</td>
                            <td data-label="Ενέργεια" class="actions-cell">
                                <a href="<?= url('/meetings/presence?id=' . (int)$m['id']) ?>" class="btn btn-secondary btn-sm">Παρουσίες &amp; Απαρτία →</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
