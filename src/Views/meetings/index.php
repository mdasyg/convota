<div class="page-header">
    <div>
        <h1><?= t('Συνεδριάσεις Γενικής Συνέλευσης', 'General Assembly Meetings') ?></h1>
        <p class="page-subtitle">
            <?= t('Προγραμματισμένες συνεδριάσεις, παρουσίες φορέων και έλεγχος απαρτίας.', 'Scheduled meetings, organization attendance, and quorum tracking.') ?>
        </p>
    </div>
    <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
        <div class="btn-row">
            <a href="<?= url('/meetings/create') ?>" class="btn btn-primary">+ <?= t('Νέα συνεδρίαση', 'New Meeting') ?></a>
        </div>
    <?php endif; ?>
</div>

<section class="card">
    <div class="card-body card-body--flush">
        <?php if (empty($meetings)): ?>
            <div class="empty-state">
                <span class="empty-state__icon" aria-hidden="true">📅</span>
                <div class="empty-state__title"><?= t('Δεν υπάρχουν συνεδριάσεις ακόμη', 'No meetings yet') ?></div>
                <p><?= t('Μόλις προγραμματιστεί μια συνεδρίαση, θα εμφανιστεί εδώ.', 'Once a meeting is scheduled, it will appear here.') ?></p>
                <?php if (!empty($isAdmin) || !empty($isPresident)): ?>
                    <a href="<?= url('/meetings/create') ?>" class="btn btn-primary btn-sm">+ <?= t('Προγραμματισμός συνεδρίασης', 'Schedule Meeting') ?></a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <table class="table table--stack">
                <thead>
                    <tr>
                        <th><?= t('Συνεδρίαση', 'Meeting') ?></th>
                        <th><?= t('Ημερομηνία &amp; ώρα (UTC)', 'Date &amp; Time (UTC)') ?></th>
                        <th><?= t('Χώρος / Τρόπος', 'Location / Format') ?></th>
                        <th><?= t('Κατάσταση', 'Status') ?></th>
                        <th><?= t('Παρουσίες', 'Attendance') ?></th>
                        <th class="actions-cell"><?= t('Ενέργεια', 'Action') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($meetings as $m): ?>
                        <?php
                            $statusLabel = match ($m['status']) {
                                'in_session' => t('Σε εξέλιξη', 'In Session'),
                                'registration' => t('Εγγραφή παρουσιών', 'Registration'),
                                'concluded' => t('Ολοκληρώθηκε', 'Concluded'),
                                default => t('Πρόχειρη', 'Draft')
                            };
                            $badgeClass = match ($m['status']) {
                                'in_session' => 'badge-success',
                                'registration' => 'badge-warning',
                                'concluded' => 'badge-secondary',
                                default => 'badge-info'
                            };
                        ?>
                        <tr>
                            <td data-label="<?= t('Συνεδρίαση', 'Meeting') ?>">
                                <strong><?= htmlspecialchars($m['title']) ?></strong>
                                <?php if (!empty($m['description'])): ?>
                                    <div class="form-text"><?= htmlspecialchars(mb_substr((string)$m['description'], 0, 90, 'UTF-8')) ?></div>
                                <?php endif; ?>
                            </td>
                            <td data-label="<?= t('Ημερομηνία', 'Date') ?>"><?= htmlspecialchars($m['scheduled_at']) ?></td>
                            <td data-label="<?= t('Χώρος', 'Location') ?>"><?= htmlspecialchars($m['location'] ?? t('Διαδικτυακά / Υβριδικά', 'Online / Hybrid')) ?></td>
                            <td data-label="<?= t('Κατάσταση', 'Status') ?>"><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($statusLabel) ?></span></td>
                            <td data-label="<?= t('Παρουσίες', 'Attendance') ?>"><strong><?= (int)$m['attendee_count'] ?></strong> <?= t('φορείς', 'orgs') ?></td>
                            <td data-label="<?= t('Ενέργεια', 'Action') ?>" class="actions-cell">
                                <a href="<?= url('/meetings/presence?id=' . (int)$m['id']) ?>" class="btn btn-secondary btn-sm"><?= t('Παρουσίες &amp; Απαρτία →', 'Attendance &amp; Quorum →') ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</section>
