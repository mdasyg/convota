<?php
use Convota\Security\Csrf;

$formatDateGr = static function (?string $date): string {
    if (!$date) return '—';
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $date, $m)) {
        return "{$m[3]}/{$m[2]}/{$m[1]}";
    }
    return $date;
};

$scopeLabel = static function (array $p) use ($formatDateGr): string {
    if ($p['scope_type'] === 'meeting') {
        $title = $p['meeting_title'] ?? ('Συνεδρίαση #' . $p['meeting_id']);
        $date = !empty($p['meeting_scheduled_at']) ? ' (' . $formatDateGr((string)$p['meeting_scheduled_at']) . ')' : '';
        return "Μία συνεδρίαση: {$title}{$date}";
    }
    return "Από " . $formatDateGr((string)$p['valid_from']) . " έως " . $formatDateGr((string)$p['valid_until']);
};

$sourceLabel = static function (string $src): string {
    return match ($src) {
        'president' => 'Ορίστηκε από τον Πρόεδρο',
        'admin_secretary' => 'Ορίστηκε από τον Διαχειριστή / Γραμματέα',
        default => 'Δόθηκε από το ίδιο το μέλος',
    };
};

$statusBadge = static function (string $status): string {
    return match ($status) {
        'active' => '<span class="badge badge-success">✓ Ενεργή</span>',
        'revoked' => '<span class="badge badge-danger">Αποσύρθηκε</span>',
        default => '<span class="badge badge-secondary">Έληξε</span>',
    };
};

$todayIso = gmdate('Y-m-d');
$yearEndIso = gmdate('Y') . '-12-31';
?>

<div class="page-header">
    <div>
        <h1>Παροχή &amp; Διαχείριση Εξουσιοδοτήσεων</h1>
        <p class="page-subtitle">
            Αν δεν μπορείτε να παραστείτε στη συνέλευση, μπορείτε να εξουσιοδοτήσετε ένα άλλο μέλος ή ένα εξωτερικό email να ψηφίσει εκ μέρους του φορέα σας.
        </p>
    </div>
    <div class="btn-row">
        <a href="<?= url('/dashboard') ?>" class="btn btn-secondary">← Επιστροφή στην Αρχική</a>
    </div>
</div>

<?php if (!empty($isProxySession)): ?>
    <div class="card" style="border-left: 4px solid var(--accent);">
        <div class="card-header">
            <h2>Η ενεργή εξουσιοδότησή σας</h2>
            <?= $proxySessionRecord ? $statusBadge($proxySessionRecord['status']) : '' ?>
        </div>
        <div class="card-body">
            <?php if (!empty($proxySessionRecord)): ?>
                <p>Εκπροσωπείτε τον φορέα <strong><?= htmlspecialchars($proxySessionRecord['grantor_org_name']) ?></strong> με δικαίωμα <strong><?= htmlspecialchars((string)$proxySessionRecord['grantor_voting_weight']) ?></strong> ψήφου/ψήφων.</p>
                <p><strong>Ισχύς:</strong> <?= htmlspecialchars($scopeLabel($proxySessionRecord)) ?></p>
                <p><strong>Καταχώρηση:</strong> <?= htmlspecialchars($sourceLabel($proxySessionRecord['authorization_source'])) ?></p>
                <?php if (!empty($proxySessionRecord['reference_note'])): ?>
                    <p><strong>Σημείωση:</strong> <?= htmlspecialchars($proxySessionRecord['reference_note']) ?></p>
                <?php endif; ?>
                <div class="help-box">
                    <strong>Τι συμβαίνει όταν ψηφίσετε;</strong>
                    <p>Μόλις υποβάλετε την ψήφο σας, όλα τα ενεργά μέλη του εξουσιοδοτούντος φορέα θα λάβουν αυτόματα email που ενημερώνει ότι ψηφίσατε και ποια επιλογή καταχωρήσατε.</p>
                </div>
            <?php else: ?>
                <p>Δεν βρέθηκε ενεργή εξουσιοδότηση.</p>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>

<!-- Simple 3-line explanation for non-IT users -->
<div class="help-box" style="margin-bottom: var(--s6);">
    <strong>Πώς λειτουργούν οι εξουσιοδοτήσεις;</strong>
    <ul style="padding-left: 1.25rem; display: flex; flex-direction: column; gap: 0.25rem;">
        <li><strong>Προσθήκη ψήφων:</strong> Αν ένα μέλος άλλου φορέα λάβει εξουσιοδότηση, η ψήφος του μετράει διπλή (η δική του + η εξουσιοδότηση). Αν λάβει περισσότερες, προστίθενται όλες.</li>
        <li><strong>Ενημέρωση με email:</strong> Κάθε φορά που ψηφίζει κάποιος με εξουσιοδότηση, όλα τα ενεργά μέλη του εξουσιοδοτούντος φορέα (συμπεριλαμβανομένου του μέλους που έδωσε την εξουσιοδότηση) λαμβάνουν email που αναφέρει ότι ψηφίστηκε και <em>τι ακριβώς ψήφισε</em> (ακόμη και σε μυστική ψηφοφορία — στον πίνακα ψηφοδελτίων η ψήφος παραμένει ανώνυμη χωρίς σύνδεση με τον φορέα).</li>
        <li><strong>Ανάκληση:</strong> Μπορείτε να αποσύρετε οποιαδήποτε ενεργή εξουσιοδότηση έχετε δώσει με ένα κλικ, πριν γίνει η ψηφοφορία.</li>
    </ul>
</div>

<!-- Create New Proxy Authorization Form -->
<section class="card" aria-labelledby="new-proxy-heading">
    <div class="card-header">
        <h2 id="new-proxy-heading">Νέα Παροχή Εξουσιοδότησης</h2>
        <span class="badge badge-info">Βήμα προς βήμα</span>
    </div>
    <div class="card-body">
        <form action="<?= url('/proxies/create') ?>" method="POST" data-prevent-double>
            <?= Csrf::field() ?>

            <?php if (!empty($isPrivileged)): ?>
                <div class="form-grid" style="margin-bottom: var(--s4);">
                    <div class="field">
                        <label class="form-label" for="grantor_organization_id">
                            Φορέας που δίνει την εξουσιοδότηση <span class="req-mark">*</span>
                        </label>
                        <select id="grantor_organization_id" name="grantor_organization_id" class="form-control" required>
                            <option value="">— Επιλέξτε φορέα —</option>
                            <?php foreach ($organizations as $o): ?>
                                <option value="<?= (int)$o['id'] ?>" <?= ((int)$o['id'] === (int)$currentOrgId) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($o['name']) ?> (<?= $o['is_observer'] ? 'Παρατηρητής — 0 ψήφοι' : $o['voting_weight'] . ' ψήφος/οι' ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="form-text">Ως <?= $isAdmin ? 'Διαχειριστής / Γραμματέας' : 'Πρόεδρος' ?>, μπορείτε να καταχωρήσετε εξουσιοδότηση και για λογαριασμό άλλου φορέα (π.χ. μετά από ενυπόγραφο email).</p>
                    </div>

                    <?php if (!empty($isAdmin)): ?>
                        <div class="field">
                            <label class="form-label" for="authorization_source">Ποιος την καταχωρεί;</label>
                            <select id="authorization_source" name="authorization_source" class="form-control">
                                <option value="admin_secretary">Διαχειριστής / Γραμματέας Συνέλευσης</option>
                                <option value="president">Πρόεδρος Συνέλευσης (ενυπόγραφο email)</option>
                            </select>
                            <p class="form-text">Εμφανίζεται στο ιστορικό και στα email ενημέρωσης.</p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <input type="hidden" name="grantor_organization_id" value="<?= (int)$currentOrgId ?>">
            <?php endif; ?>

            <div class="field">
                <span class="form-label">Ποιον θέλετε να εξουσιοδοτήσετε; <span class="req-mark">*</span></span>
                <div class="choice-grid">
                    <label class="choice-card">
                        <input type="radio" name="proxy_type" value="member" checked>
                        <span>
                            <span class="choice-card__title">Μέλος που είναι ήδη στο σύστημα</span>
                            <span class="choice-card__desc">Η ψήφος σας θα προστεθεί αυτόματα στην ψήφο του όταν ψηφίσει.</span>
                        </span>
                    </label>
                    <label class="choice-card">
                        <input type="radio" name="proxy_type" value="email">
                        <span>
                            <span class="choice-card__title">Άλλο άτομο μέσω email</span>
                            <span class="choice-card__desc">Θα λάβει προσωπικό σύνδεσμο στο email του για να μπει και να ψηφίσει.</span>
                        </span>
                    </label>
                </div>
            </div>

            <!-- Member Proxy Picker -->
            <div id="proxy-member-fields" class="field">
                <label class="form-label" for="proxy_user_id">Επιλέξτε μέλος <span class="req-mark">*</span></label>
                <select id="proxy_user_id" name="proxy_user_id" class="form-control" required>
                    <option value="">— Επιλέξτε εκπρόσωπο —</option>
                    <?php foreach ($members as $m): ?>
                        <option value="<?= (int)$m['id'] ?>">
                            <?= htmlspecialchars("{$m['name']} {$m['surname']} — {$m['organization_name']}") ?><?= $m['is_primary'] ? ' [Τακτικό]' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="form-text">Αν επιλέξετε μέλος άλλου φορέα, η ψήφος του θα αθροιστεί με τη δική σας.</p>
            </div>

            <!-- External Email Proxy Inputs -->
            <div id="proxy-email-fields" class="form-grid" hidden style="margin-bottom: var(--s4);">
                <div class="field">
                    <label class="form-label" for="proxy_name">Ονοματεπώνυμο εκπροσώπου</label>
                    <input type="text" id="proxy_name" name="proxy_name" class="form-control" placeholder="π.χ. Μαρία Παπαδοπούλου">
                </div>
                <div class="field">
                    <label class="form-label" for="proxy_email">Email εκπροσώπου <span class="req-mark">*</span></label>
                    <input type="email" id="proxy_email" name="proxy_email" class="form-control" placeholder="convota@email.vlsi.gr" autocomplete="email">
                    <p class="form-text">Θα σταλεί ασφαλής σύνδεσμος εισόδου σε αυτή τη διεύθυνση.</p>
                </div>
            </div>

            <div class="field">
                <span class="form-label">Για πόσο διάστημα ισχύει; <span class="req-mark">*</span></span>
                <div class="choice-grid">
                    <label class="choice-card">
                        <input type="radio" name="scope_type" value="meeting" checked>
                        <span>
                            <span class="choice-card__title">Για μία συγκεκριμένη συνεδρίαση</span>
                            <span class="choice-card__desc">Ισχύει μόνο για τη συνεδρίαση που θα επιλέξετε παρακάτω.</span>
                        </span>
                    </label>
                    <label class="choice-card">
                        <input type="radio" name="scope_type" value="date_range">
                        <span>
                            <span class="choice-card__title">Για χρονικό διάστημα (από – έως)</span>
                            <span class="choice-card__desc">π.χ. από 01/01/2026 έως 31/12/2026 για όλες τις συνεδριάσεις.</span>
                        </span>
                    </label>
                </div>
            </div>

            <!-- Specific Meeting Selector -->
            <div id="proxy-meeting-fields" class="field">
                <label class="form-label" for="proxy_meeting_id">Επιλογή συνεδρίασης <span class="req-mark">*</span></label>
                <select id="proxy_meeting_id" name="meeting_id" class="form-control" required>
                    <option value="">— Επιλέξτε συνεδρίαση —</option>
                    <?php foreach ($meetings as $mt): ?>
                        <option value="<?= (int)$mt['id'] ?>">
                            <?= htmlspecialchars($mt['title']) ?> (<?= htmlspecialchars($formatDateGr((string)$mt['scheduled_at'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Date Range Pickers -->
            <div id="proxy-daterange-fields" class="form-grid" hidden style="margin-bottom: var(--s4);">
                <div class="field">
                    <label class="form-label" for="valid_from">Ισχύει από <span class="req-mark">*</span></label>
                    <input type="date" id="valid_from" name="valid_from" class="form-control" value="<?= htmlspecialchars($todayIso) ?>">
                </div>
                <div class="field">
                    <label class="form-label" for="valid_until">Ισχύει έως <span class="req-mark">*</span></label>
                    <input type="date" id="valid_until" name="valid_until" class="form-control" value="<?= htmlspecialchars($yearEndIso) ?>">
                </div>
            </div>

            <div class="field">
                <label class="form-label" for="reference_note">Σημείωση / Αρ. πρωτοκόλλου (προαιρετικό)</label>
                <input type="text" id="reference_note" name="reference_note" class="form-control" placeholder="π.χ. Ενυπόγραφο email με ημερομηνία 20/12/2026">
                <p class="form-text">Χρήσιμο όταν ο Πρόεδρος ή ο Γραμματέας καταχωρεί γραπτή εξουσιοδότηση.</p>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-lg" data-busy-text="Καταχώρηση εξουσιοδότησης…">
                    Καταχώρηση Εξουσιοδότησης
                </button>
            </div>
        </form>
    </div>
</section>

<!-- Tabs for Viewing & Managing Proxies -->
<?php if (!empty($currentOrgId)): ?>
    <!-- Given Proxies -->
    <section class="card">
        <div class="card-header">
            <h2>Εξουσιοδοτήσεις που έδωσε ο φορέας μου</h2>
            <span class="badge badge-primary"><?= count($proxies['given']) ?></span>
        </div>
        <div class="card-body card-body--flush">
            <?php if (empty($proxies['given'])): ?>
                <div class="empty-state">
                    <span class="empty-state__icon" aria-hidden="true">📄</span>
                    <div class="empty-state__title">Δεν έχετε δώσει καμία εξουσιοδότηση</div>
                    <p>Χρησιμοποιήστε την παραπάνω φόρμα αν θέλετε κάποιος άλλος να εκπροσωπήσει τον φορέα σας.</p>
                </div>
            <?php else: ?>
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th>Εξουσιοδοτημένο πρόσωπο</th>
                            <th>Διάρκεια / Συνεδρίαση</th>
                            <th>Πηγή</th>
                            <th>Κατάσταση</th>
                            <th class="actions-cell">Ενέργεια</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($proxies['given'] as $px): ?>
                            <tr>
                                <td data-label="Εκπρόσωπος">
                                    <strong><?= htmlspecialchars($px['proxy_name'] ?: $px['proxy_email']) ?></strong>
                                    <div class="form-text break-anywhere">
                                        <?= $px['proxy_type'] === 'email' ? 'Εξωτερικό email: ' . htmlspecialchars((string)$px['proxy_email']) : htmlspecialchars((string)($px['proxy_org_name'] ?? '')) ?>
                                    </div>
                                    <?php if (!empty($px['reference_note'])): ?>
                                        <div class="form-text">Σημ.: <?= htmlspecialchars($px['reference_note']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Ισχύς"><?= htmlspecialchars($scopeLabel($px)) ?></td>
                                <td data-label="Πηγή"><?= htmlspecialchars($sourceLabel($px['authorization_source'])) ?></td>
                                <td data-label="Κατάσταση"><?= $statusBadge($px['status']) ?></td>
                                <td data-label="Ενέργεια" class="actions-cell">
                                    <?php if ($px['status'] === 'active'): ?>
                                        <form action="<?= url('/proxies/revoke') ?>" method="POST" onsubmit="return confirm('Να αποσυρθεί η εξουσιοδότηση προς <?= htmlspecialchars(addslashes((string)($px['proxy_name'] ?: $px['proxy_email']))) ?>;');">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="proxy_id" value="<?= (int)$px['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Απόσυρση</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="form-text">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </section>

    <!-- Received Proxies -->
    <section class="card">
        <div class="card-header">
            <h2>Εξουσιοδοτήσεις που έχω λάβει</h2>
            <span class="badge badge-info"><?= count($proxies['received']) ?></span>
        </div>
        <div class="card-body card-body--flush">
            <?php if (empty($proxies['received'])): ?>
                <div class="empty-state">
                    <span class="empty-state__icon" aria-hidden="true">🤝</span>
                    <div class="empty-state__title">Δεν έχετε λάβει εξουσιοδοτήσεις</div>
                    <p>Όταν κάποιος φορέας σάς εξουσιοδοτήσει, θα εμφανιστεί εδώ και οι ψήφοι του θα προστεθούν αυτόματα στις δικές σας.</p>
                </div>
            <?php else: ?>
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th>Από φορέα</th>
                            <th>Επιπλέον ψήφοι</th>
                            <th>Διάρκεια / Συνεδρίαση</th>
                            <th>Κατάσταση</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($proxies['received'] as $px): ?>
                            <tr>
                                <td data-label="Από φορέα">
                                    <strong><?= htmlspecialchars($px['grantor_org_name']) ?></strong>
                                    <?php if (!empty($px['reference_note'])): ?>
                                        <div class="form-text">Σημ.: <?= htmlspecialchars($px['reference_note']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Ψήφοι">
                                    <strong>+<?= $px['grantor_is_observer'] ? '0' : htmlspecialchars((string)$px['grantor_voting_weight']) ?></strong>
                                </td>
                                <td data-label="Ισχύς"><?= htmlspecialchars($scopeLabel($px)) ?></td>
                                <td data-label="Κατάσταση"><?= $statusBadge($px['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<!-- President / Admin-Secretary Global View -->
<?php if (!empty($isPrivileged)): ?>
    <section class="card">
        <div class="card-header">
            <h2>Όλες οι εξουσιοδοτήσεις της Συνέλευσης</h2>
            <span class="badge badge-primary"><?= count($proxies['all']) ?> σύνολο</span>
        </div>
        <div class="card-body card-body--flush">
            <?php if (empty($proxies['all'])): ?>
                <div class="empty-state">
                    <span class="empty-state__icon" aria-hidden="true">📋</span>
                    <div class="empty-state__title">Δεν υπάρχουν εξουσιοδοτήσεις ακόμη</div>
                    <p>Χρησιμοποιήστε τη φόρμα «Νέα Παροχή Εξουσιοδότησης» για να καταχωρήσετε εξουσιοδότηση μέλους ή ενυπόγραφο email.</p>
                </div>
            <?php else: ?>
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th>Από φορέα</th>
                            <th>Προς εκπρόσωπο</th>
                            <th>Διάρκεια / Συνεδρίαση</th>
                            <th>Πηγή</th>
                            <th>Κατάσταση</th>
                            <th class="actions-cell">Ενέργεια</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($proxies['all'] as $px): ?>
                            <tr>
                                <td data-label="Από φορέα">
                                    <strong><?= htmlspecialchars($px['grantor_org_name']) ?></strong>
                                    <div class="form-text">Βάρος: <?= $px['grantor_is_observer'] ? '0 (Παρατηρητής)' : htmlspecialchars((string)$px['grantor_voting_weight']) ?></div>
                                </td>
                                <td data-label="Προς">
                                    <strong><?= htmlspecialchars($px['proxy_name'] ?: $px['proxy_email']) ?></strong>
                                    <div class="form-text break-anywhere">
                                        <?= $px['proxy_type'] === 'email' ? 'Email: ' . htmlspecialchars((string)$px['proxy_email']) : htmlspecialchars((string)($px['proxy_org_name'] ?? '')) ?>
                                    </div>
                                </td>
                                <td data-label="Ισχύς"><?= htmlspecialchars($scopeLabel($px)) ?></td>
                                <td data-label="Πηγή">
                                    <?= htmlspecialchars($sourceLabel($px['authorization_source'])) ?>
                                    <?php if (!empty($px['reference_note'])): ?>
                                        <div class="form-text">Σημ.: <?= htmlspecialchars($px['reference_note']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Κατάσταση"><?= $statusBadge($px['status']) ?></td>
                                <td data-label="Ενέργεια" class="actions-cell">
                                    <?php if ($px['status'] === 'active'): ?>
                                        <form action="<?= url('/proxies/revoke') ?>" method="POST" onsubmit="return confirm('Να αποσυρθεί η εξουσιοδότηση του φορέα <?= htmlspecialchars(addslashes((string)$px['grantor_org_name'])) ?>;');">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="proxy_id" value="<?= (int)$px['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Απόσυρση</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="form-text">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
<?php endif; ?>
