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
        $title = $p['meeting_title'] ?? (t('Συνεδρίαση #', 'Meeting #') . $p['meeting_id']);
        $date = !empty($p['meeting_scheduled_at']) ? ' (' . $formatDateGr((string)$p['meeting_scheduled_at']) . ')' : '';
        return t("Μία συνεδρίαση: {$title}{$date}", "Single meeting: {$title}{$date}");
    }
    return t("Από ", "From ") . $formatDateGr((string)$p['valid_from']) . t(" έως ", " to ") . $formatDateGr((string)$p['valid_until']);
};

$sourceLabel = static function (string $src): string {
    return match ($src) {
        'president' => t('Ορίστηκε από τον Πρόεδρο', 'Recorded by President'),
        'admin_secretary' => t('Ορίστηκε από τον Διαχειριστή / Γραμματέα', 'Recorded by Admin / Secretary'),
        default => t('Δόθηκε από το ίδιο το μέλος', 'Granted by member'),
    };
};

$statusBadge = static function (string $status): string {
    return match ($status) {
        'active' => '<span class="badge badge-success">✓ ' . t('Ενεργή', 'Active') . '</span>',
        'revoked' => '<span class="badge badge-danger">' . t('Αποσύρθηκε', 'Revoked') . '</span>',
        default => '<span class="badge badge-secondary">' . t('Έληξε', 'Expired') . '</span>',
    };
};

$todayIso = gmdate('Y-m-d');
$yearEndIso = gmdate('Y') . '-12-31';
?>

<div class="page-header">
    <div>
        <h1><?= t('Παροχή &amp; Διαχείριση Εξουσιοδοτήσεων', 'Proxy Authorizations') ?></h1>
        <p class="page-subtitle">
            <?= t('Αν δεν μπορείτε να παραστείτε στη συνέλευση, μπορείτε να εξουσιοδοτήσετε ένα άλλο μέλος ή ένα εξωτερικό email να ψηφίσει εκ μέρους του φορέα σας.', 'If you cannot attend the assembly, you can authorize another member or an external email to vote on your organization\'s behalf.') ?>
        </p>
    </div>
    <div class="btn-row">
        <a href="<?= url('/dashboard') ?>" class="btn btn-secondary">← <?= t('Επιστροφή στην Αρχική', 'Back to Dashboard') ?></a>
    </div>
</div>

<?php if (!empty($isProxySession)): ?>
    <div class="card" style="border-left: 4px solid var(--accent);">
        <div class="card-header">
            <h2><?= t('Η ενεργή εξουσιοδότησή σας', 'Your Active Proxy') ?></h2>
            <?= $proxySessionRecord ? $statusBadge($proxySessionRecord['status']) : '' ?>
        </div>
        <div class="card-body">
            <?php if (!empty($proxySessionRecord)): ?>
                <p><?= t('Εκπροσωπείτε τον φορέα', 'You represent') ?> <strong><?= htmlspecialchars($proxySessionRecord['grantor_org_name']) ?></strong> <?= t('με δικαίωμα', 'with') ?> <strong><?= htmlspecialchars((string)$proxySessionRecord['grantor_voting_weight']) ?></strong> <?= t('ψήφου/ψήφων.', 'vote(s).') ?></p>
                <p><strong><?= t('Ισχύς:', 'Scope:') ?></strong> <?= htmlspecialchars($scopeLabel($proxySessionRecord)) ?></p>
                <p><strong><?= t('Καταχώρηση:', 'Source:') ?></strong> <?= htmlspecialchars($sourceLabel($proxySessionRecord['authorization_source'])) ?></p>
                <?php if (!empty($proxySessionRecord['reference_note'])): ?>
                    <p><strong><?= t('Σημείωση:', 'Note:') ?></strong> <?= htmlspecialchars($proxySessionRecord['reference_note']) ?></p>
                <?php endif; ?>
                <div class="help-box">
                    <strong><?= t('Τι συμβαίνει όταν ψηφίσετε;', 'What happens when you vote?') ?></strong>
                    <p><?= t('Μόλις υποβάλετε την ψήφο σας, όλα τα ενεργά μέλη του εξουσιοδοτούντος φορέα θα λάβουν αυτόματα email επιβεβαίωσης συμμετοχής — <strong>χωρίς</strong> την επιλογή που ψηφίσατε.', 'Once you submit your ballot, all active members of the authorizing organization receive a participation-only confirmation email — <strong>never</strong> your vote choice.') ?></p>
                </div>
            <?php else: ?>
                <p><?= t('Δεν βρέθηκε ενεργή εξουσιοδότηση.', 'No active proxy found.') ?></p>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>

<!-- Simple 3-line explanation -->
<div class="help-box" style="margin-bottom: var(--s6);">
    <strong><?= t('Πώς λειτουργούν οι εξουσιοδοτήσεις;', 'How do proxies work?') ?></strong>
    <ul style="padding-left: 1.25rem; display: flex; flex-direction: column; gap: 0.25rem;">
        <li><strong><?= t('Προσθήκη ψήφων:', 'Combined weight:') ?></strong> <?= t('Αν ένα μέλος άλλου φορέα λάβει εξουσιοδότηση, η ψήφος του μετράει διπλή (η δική του + η εξουσιοδότηση). Αν λάβει περισσότερες, προστίθενται όλες.', 'If a member from another organization receives a proxy, their ballot counts with combined weight (their own + all active proxies).') ?></li>
        <li><strong><?= t('Ενημέρωση με email (μόνο συμμετοχή):', 'Email confirmation (participation only):') ?></strong> <?= t('Κάθε φορά που ψηφίζει κάποιος με εξουσιοδότηση, όλα τα ενεργά μέλη του εξουσιοδοτούντος φορέα (συμπεριλαμβανομένου του μέλους που έδωσε την εξουσιοδότηση) λαμβάνουν αυτόματα email που επιβεβαιώνει <strong>μόνο τη συμμετοχή</strong> — <em>χωρίς</em> να αποστέλλεται η επιλογή ψήφου.', 'Whenever a proxy votes, all active members of the authorizing organization automatically receive a confirmation email stating <strong>participation only</strong> — <em>never</em> the vote choice.') ?></li>
        <li><strong><?= t('Ανάκληση:', 'Revocation:') ?></strong> <?= t('Μπορείτε να αποσύρετε οποιαδήποτε ενεργή εξουσιοδότηση έχετε δώσει με ένα κλικ, πριν γίνει η ψηφοφορία.', 'You can revoke any active proxy you granted in one click before voting takes place.') ?></li>
    </ul>
</div>

<!-- Create New Proxy Authorization Form -->
<section class="card" aria-labelledby="new-proxy-heading">
    <div class="card-header">
        <h2 id="new-proxy-heading"><?= t('Νέα Παροχή Εξουσιοδότησης', 'Grant New Proxy') ?></h2>
        <span class="badge badge-info"><?= t('Βήμα προς βήμα', 'Step by step') ?></span>
    </div>
    <div class="card-body">
        <form action="<?= url('/proxies/create') ?>" method="POST" data-prevent-double>
            <?= Csrf::field() ?>

            <?php if (!empty($isPrivileged)): ?>
                <div class="form-grid" style="margin-bottom: var(--s4);">
                    <div class="field">
                        <label class="form-label" for="grantor_organization_id">
                            <?= t('Φορέας που δίνει την εξουσιοδότηση', 'Authorizing organization') ?> <span class="req-mark">*</span>
                        </label>
                        <select id="grantor_organization_id" name="grantor_organization_id" class="form-control" required>
                            <option value="">— <?= t('Επιλέξτε φορέα', 'Select organization') ?> —</option>
                            <?php foreach ($organizations as $o): ?>
                                <option value="<?= (int)$o['id'] ?>" <?= ((int)$o['id'] === (int)$currentOrgId) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($o['name']) ?> (<?= $o['is_observer'] ? t('Παρατηρητής — 0 ψήφοι', 'Observer — 0 votes') : $o['voting_weight'] . ' ' . t('ψήφος/οι', 'vote(s)') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="form-text"><?= t('Ως ' . ($isAdmin ? 'Διαχειριστής / Γραμματέας' : 'Πρόεδρος') . ', μπορείτε να καταχωρήσετε εξουσιοδότηση και για λογαριασμό άλλου φορέα (π.χ. μετά από ενυπόγραφο email).', 'As ' . ($isAdmin ? 'Admin / Secretary' : 'President') . ', you may record a proxy on behalf of any organization (e.g. from a signed email).') ?></p>
                    </div>

                    <?php if (!empty($isAdmin)): ?>
                        <div class="field">
                            <label class="form-label" for="authorization_source"><?= t('Ποιος την καταχωρεί;', 'Recorded by') ?></label>
                            <select id="authorization_source" name="authorization_source" class="form-control">
                                <option value="admin_secretary"><?= t('Διαχειριστής / Γραμματέας Συνέλευσης', 'Assembly Admin / Secretary') ?></option>
                                <option value="president"><?= t('Πρόεδρος Συνέλευσης (ενυπόγραφο email)', 'Assembly President (signed email)') ?></option>
                            </select>
                            <p class="form-text"><?= t('Εμφανίζεται στο ιστορικό και στα email ενημέρωσης.', 'Shown in the audit trail and email notices.') ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <input type="hidden" name="grantor_organization_id" value="<?= (int)$currentOrgId ?>">
            <?php endif; ?>

            <div class="field">
                <span class="form-label"><?= t('Ποιον θέλετε να εξουσιοδοτήσετε;', 'Who do you authorize?') ?> <span class="req-mark">*</span></span>
                <div class="choice-grid">
                    <label class="choice-card">
                        <input type="radio" name="proxy_type" value="member" checked>
                        <span>
                            <span class="choice-card__title"><?= t('Μέλος που είναι ήδη στο σύστημα', 'Existing member in the system') ?></span>
                            <span class="choice-card__desc"><?= t('Η ψήφος σας θα προστεθεί αυτόματα στην ψήφο του όταν ψηφίσει.', 'Your vote weight is automatically added to theirs when they vote.') ?></span>
                        </span>
                    </label>
                    <label class="choice-card">
                        <input type="radio" name="proxy_type" value="email">
                        <span>
                            <span class="choice-card__title"><?= t('Άλλο άτομο μέσω email', 'External person via email') ?></span>
                            <span class="choice-card__desc"><?= t('Θα λάβει προσωπικό σύνδεσμο στο email του για να μπει και να ψηφίσει.', 'They will receive a personal login link by email to sign in and vote.') ?></span>
                        </span>
                    </label>
                </div>
            </div>

            <!-- Member Proxy Picker -->
            <div id="proxy-member-fields" class="field">
                <label class="form-label" for="proxy_user_id"><?= t('Επιλέξτε μέλος', 'Select member') ?> <span class="req-mark">*</span></label>
                <select id="proxy_user_id" name="proxy_user_id" class="form-control" required>
                    <option value="">— <?= t('Επιλέξτε εκπρόσωπο', 'Select representative') ?> —</option>
                    <?php foreach ($members as $m): ?>
                        <option value="<?= (int)$m['id'] ?>">
                            <?= htmlspecialchars("{$m['name']} {$m['surname']} — {$m['organization_name']}") ?><?= $m['is_primary'] ? ' [' . t('Τακτικό', 'Primary') . ']' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="form-text"><?= t('Αν επιλέξετε μέλος άλλου φορέα, η ψήφος του θα αθροιστεί με τη δική σας.', 'If you choose a member of another organization, their vote weight adds to yours.') ?></p>
            </div>

            <!-- External Email Proxy Inputs -->
            <div id="proxy-email-fields" class="form-grid" hidden style="margin-bottom: var(--s4);">
                <div class="field">
                    <label class="form-label" for="proxy_name"><?= t('Ονοματεπώνυμο εκπροσώπου', 'Representative full name') ?></label>
                    <input type="text" id="proxy_name" name="proxy_name" class="form-control" placeholder="<?= t('π.χ. Μαρία Παπαδοπούλου', 'e.g. Maria Papadopoulou') ?>">
                </div>
                <div class="field">
                    <label class="form-label" for="proxy_email"><?= t('Email εκπροσώπου', 'Representative email') ?> <span class="req-mark">*</span></label>
                    <input type="email" id="proxy_email" name="proxy_email" class="form-control" placeholder="convota@email.vlsi.gr" autocomplete="email">
                    <p class="form-text"><?= t('Θα σταλεί ασφαλής σύνδεσμος εισόδου σε αυτή τη διεύθυνση.', 'A secure login link will be sent to this address.') ?></p>
                </div>
            </div>

            <div class="field">
                <span class="form-label"><?= t('Για πόσο διάστημα ισχύει;', 'Validity scope') ?> <span class="req-mark">*</span></span>
                <div class="choice-grid">
                    <label class="choice-card">
                        <input type="radio" name="scope_type" value="meeting" checked>
                        <span>
                            <span class="choice-card__title"><?= t('Για μία συγκεκριμένη συνεδρίαση', 'Single specific meeting') ?></span>
                            <span class="choice-card__desc"><?= t('Ισχύει μόνο για τη συνεδρίαση που θα επιλέξετε παρακάτω.', 'Valid only for the meeting selected below.') ?></span>
                        </span>
                    </label>
                    <label class="choice-card">
                        <input type="radio" name="scope_type" value="date_range">
                        <span>
                            <span class="choice-card__title"><?= t('Για χρονικό διάστημα (από – έως)', 'Date range (from – to)') ?></span>
                            <span class="choice-card__desc"><?= t('π.χ. από 01/01/2026 έως 31/12/2026 για όλες τις συνεδριάσεις.', 'e.g. 01/01/2026 to 31/12/2026 across meetings.') ?></span>
                        </span>
                    </label>
                </div>
            </div>

            <!-- Specific Meeting Selector -->
            <div id="proxy-meeting-fields" class="field">
                <label class="form-label" for="proxy_meeting_id"><?= t('Επιλογή συνεδρίασης', 'Select meeting') ?> <span class="req-mark">*</span></label>
                <select id="proxy_meeting_id" name="meeting_id" class="form-control" required>
                    <option value="">— <?= t('Επιλέξτε συνεδρίαση', 'Select meeting') ?> —</option>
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
                    <label class="form-label" for="valid_from"><?= t('Ισχύει από', 'Valid from') ?> <span class="req-mark">*</span></label>
                    <input type="date" id="valid_from" name="valid_from" class="form-control" value="<?= htmlspecialchars($todayIso) ?>">
                </div>
                <div class="field">
                    <label class="form-label" for="valid_until"><?= t('Ισχύει έως', 'Valid until') ?> <span class="req-mark">*</span></label>
                    <input type="date" id="valid_until" name="valid_until" class="form-control" value="<?= htmlspecialchars($yearEndIso) ?>">
                </div>
            </div>

            <div class="field">
                <label class="form-label" for="reference_note"><?= t('Σημείωση / Αρ. πρωτοκόλλου (προαιρετικό)', 'Note / Protocol ref. (optional)') ?></label>
                <input type="text" id="reference_note" name="reference_note" class="form-control" placeholder="<?= t('π.χ. Ενυπόγραφο email με ημερομηνία 20/12/2026', 'e.g. Signed email dated 20/12/2026') ?>">
                <p class="form-text"><?= t('Χρήσιμο όταν ο Πρόεδρος ή ο Γραμματέας καταχωρεί γραπτή εξουσιοδότηση.', 'Helpful when the President or Secretary records a written proxy.') ?></p>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-lg" data-busy-text="<?= t('Καταχώρηση εξουσιοδότησης…', 'Saving proxy…') ?>">
                    <?= t('Καταχώρηση Εξουσιοδότησης', 'Save Proxy Authorization') ?>
                </button>
            </div>
        </form>
    </div>
</section>

<!-- Viewing & Managing Proxies -->
<?php if (!empty($currentOrgId)): ?>
    <!-- Given Proxies -->
    <section class="card">
        <div class="card-header">
            <h2><?= t('Εξουσιοδοτήσεις που έδωσε ο φορέας μου', 'Proxies Granted by My Organization') ?></h2>
            <span class="badge badge-primary"><?= count($proxies['given']) ?></span>
        </div>
        <div class="card-body card-body--flush">
            <?php if (empty($proxies['given'])): ?>
                <div class="empty-state">
                    <span class="empty-state__icon" aria-hidden="true">📄</span>
                    <div class="empty-state__title"><?= t('Δεν έχετε δώσει καμία εξουσιοδότηση', 'No outgoing proxies') ?></div>
                    <p><?= t('Χρησιμοποιήστε την παραπάνω φόρμα αν θέλετε κάποιος άλλος να εκπροσωπήσει τον φορέα σας.', 'Use the form above if you want someone else to represent your organization.') ?></p>
                </div>
            <?php else: ?>
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th><?= t('Εξουσιοδοτημένο πρόσωπο', 'Authorized representative') ?></th>
                            <th><?= t('Διάρκεια / Συνεδρίαση', 'Scope / Meeting') ?></th>
                            <th><?= t('Πηγή', 'Source') ?></th>
                            <th><?= t('Κατάσταση', 'Status') ?></th>
                            <th class="actions-cell"><?= t('Ενέργεια', 'Action') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($proxies['given'] as $px): ?>
                            <tr>
                                <td data-label="<?= t('Εκπρόσωπος', 'Representative') ?>">
                                    <strong><?= htmlspecialchars($px['proxy_name'] ?: $px['proxy_email']) ?></strong>
                                    <div class="form-text break-anywhere">
                                        <?= $px['proxy_type'] === 'email' ? t('Εξωτερικό email: ', 'External email: ') . htmlspecialchars((string)$px['proxy_email']) : htmlspecialchars((string)($px['proxy_org_name'] ?? '')) ?>
                                    </div>
                                    <?php if (!empty($px['reference_note'])): ?>
                                        <div class="form-text"><?= t('Σημ.:', 'Note:') ?> <?= htmlspecialchars($px['reference_note']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="<?= t('Ισχύς', 'Scope') ?>"><?= htmlspecialchars($scopeLabel($px)) ?></td>
                                <td data-label="<?= t('Πηγή', 'Source') ?>"><?= htmlspecialchars($sourceLabel($px['authorization_source'])) ?></td>
                                <td data-label="<?= t('Κατάσταση', 'Status') ?>"><?= $statusBadge($px['status']) ?></td>
                                <td data-label="<?= t('Ενέργεια', 'Action') ?>" class="actions-cell">
                                    <?php if ($px['status'] === 'active'): ?>
                                        <form action="<?= url('/proxies/revoke') ?>" method="POST" onsubmit="return confirm('<?= t('Να αποσυρθεί η εξουσιοδότηση προς ', 'Revoke proxy granted to ') . htmlspecialchars(addslashes((string)($px['proxy_name'] ?: $px['proxy_email']))) ?>;');">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="proxy_id" value="<?= (int)$px['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm"><?= t('Απόσυρση', 'Revoke') ?></button>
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
            <h2><?= t('Εξουσιοδοτήσεις που έχω λάβει', 'Incoming Proxies') ?></h2>
            <span class="badge badge-info"><?= count($proxies['received']) ?></span>
        </div>
        <div class="card-body card-body--flush">
            <?php if (empty($proxies['received'])): ?>
                <div class="empty-state">
                    <span class="empty-state__icon" aria-hidden="true">🤝</span>
                    <div class="empty-state__title"><?= t('Δεν έχετε λάβει εξουσιοδοτήσεις', 'No incoming proxies') ?></div>
                    <p><?= t('Όταν κάποιος φορέας σάς εξουσιοδοτήσει, θα εμφανιστεί εδώ και οι ψήφοι του θα προστεθούν αυτόματα στις δικές σας.', 'When an organization grants you a proxy, it appears here and adds to your voting weight.') ?></p>
                </div>
            <?php else: ?>
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th><?= t('Από φορέα', 'From organization') ?></th>
                            <th><?= t('Επιπλέον ψήφοι', 'Added weight') ?></th>
                            <th><?= t('Διάρκεια / Συνεδρίαση', 'Scope / Meeting') ?></th>
                            <th><?= t('Κατάσταση', 'Status') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($proxies['received'] as $px): ?>
                            <tr>
                                <td data-label="<?= t('Από φορέα', 'From') ?>">
                                    <strong><?= htmlspecialchars($px['grantor_org_name']) ?></strong>
                                    <?php if (!empty($px['reference_note'])): ?>
                                        <div class="form-text"><?= t('Σημ.:', 'Note:') ?> <?= htmlspecialchars($px['reference_note']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="<?= t('Ψήφοι', 'Weight') ?>">
                                    <strong>+<?= $px['grantor_is_observer'] ? '0' : htmlspecialchars((string)$px['grantor_voting_weight']) ?></strong>
                                </td>
                                <td data-label="<?= t('Ισχύς', 'Scope') ?>"><?= htmlspecialchars($scopeLabel($px)) ?></td>
                                <td data-label="<?= t('Κατάσταση', 'Status') ?>"><?= $statusBadge($px['status']) ?></td>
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
            <h2><?= t('Όλες οι εξουσιοδοτήσεις της Συνέλευσης', 'All Assembly Proxies') ?></h2>
            <span class="badge badge-primary"><?= count($proxies['all']) ?> <?= t('σύνολο', 'total') ?></span>
        </div>
        <div class="card-body card-body--flush">
            <?php if (empty($proxies['all'])): ?>
                <div class="empty-state">
                    <span class="empty-state__icon" aria-hidden="true">📋</span>
                    <div class="empty-state__title"><?= t('Δεν υπάρχουν εξουσιοδοτήσεις ακόμη', 'No proxies recorded yet') ?></div>
                    <p><?= t('Χρησιμοποιήστε τη φόρμα «Νέα Παροχή Εξουσιοδότησης» για να καταχωρήσετε εξουσιοδότηση μέλους ή ενυπόγραφο email.', 'Use the form above to record a member proxy or signed email authorization.') ?></p>
                </div>
            <?php else: ?>
                <table class="table table--stack">
                    <thead>
                        <tr>
                            <th><?= t('Από φορέα', 'From') ?></th>
                            <th><?= t('Προς εκπρόσωπο', 'To representative') ?></th>
                            <th><?= t('Διάρκεια / Συνεδρίαση', 'Scope / Meeting') ?></th>
                            <th><?= t('Πηγή', 'Source') ?></th>
                            <th><?= t('Κατάσταση', 'Status') ?></th>
                            <th class="actions-cell"><?= t('Ενέργεια', 'Action') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($proxies['all'] as $px): ?>
                            <tr>
                                <td data-label="<?= t('Από φορέα', 'From') ?>">
                                    <strong><?= htmlspecialchars($px['grantor_org_name']) ?></strong>
                                    <div class="form-text"><?= t('Βάρος:', 'Weight:') ?> <?= $px['grantor_is_observer'] ? '0 (' . t('Παρατηρητής', 'Observer') . ')' : htmlspecialchars((string)$px['grantor_voting_weight']) ?></div>
                                </td>
                                <td data-label="<?= t('Προς', 'To') ?>">
                                    <strong><?= htmlspecialchars($px['proxy_name'] ?: $px['proxy_email']) ?></strong>
                                    <div class="form-text break-anywhere">
                                        <?= $px['proxy_type'] === 'email' ? 'Email: ' . htmlspecialchars((string)$px['proxy_email']) : htmlspecialchars((string)($px['proxy_org_name'] ?? '')) ?>
                                    </div>
                                </td>
                                <td data-label="<?= t('Ισχύς', 'Scope') ?>"><?= htmlspecialchars($scopeLabel($px)) ?></td>
                                <td data-label="<?= t('Πηγή', 'Source') ?>">
                                    <?= htmlspecialchars($sourceLabel($px['authorization_source'])) ?>
                                    <?php if (!empty($px['reference_note'])): ?>
                                        <div class="form-text"><?= t('Σημ.:', 'Note:') ?> <?= htmlspecialchars($px['reference_note']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="<?= t('Κατάσταση', 'Status') ?>"><?= $statusBadge($px['status']) ?></td>
                                <td data-label="<?= t('Ενέργεια', 'Action') ?>" class="actions-cell">
                                    <?php if ($px['status'] === 'active'): ?>
                                        <form action="<?= url('/proxies/revoke') ?>" method="POST" onsubmit="return confirm('<?= t('Να αποσυρθεί η εξουσιοδότηση του φορέα ', 'Revoke proxy of ') . htmlspecialchars(addslashes((string)$px['grantor_org_name'])) ?>;');">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="proxy_id" value="<?= (int)$px['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm"><?= t('Απόσυρση', 'Revoke') ?></button>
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
