<?php
use Convota\Security\Csrf;
?>
<div class="page-header">
    <div>
        <h1><?= t('Ο φορέας μου:', 'My Organization:') ?> <?= htmlspecialchars($org['name']) ?></h1>
        <p class="page-subtitle">
            <?= t('Επιλέξτε ποιο μέλος θα ψηφίσει στη συνέλευση, διαχειριστείτε τους αναπληρωτές σας ή δώστε εξουσιοδότηση.', 'Designate who votes at the assembly, manage substitutes, or grant a proxy.') ?>
        </p>
    </div>

    <div class="cluster">
        <span class="badge badge-info"><?= t('Βάρος:', 'Weight:') ?> <?= htmlspecialchars((string)$org['voting_weight']) ?> <?= $org['voting_weight'] == 1 ? t('ψήφος', 'vote') : t('ψήφοι', 'votes') ?></span>
        <?php if ($org['is_observer']): ?>
            <span class="badge badge-warning"><?= t('Παρατηρητής', 'Observer') ?></span>
        <?php endif; ?>
        <?php if ($org['is_president']): ?>
            <span class="badge badge-president"><?= t('Προεδρεύων φορέας', 'Presiding Org') ?></span>
        <?php endif; ?>
        <a href="<?= url('/proxies') ?>" class="btn btn-primary btn-sm"><?= t('Παροχή Εξουσιοδότησης', 'Grant Proxy') ?></a>
    </div>
</div>

<!-- 1. Active Assembly Representative -->
<?php if (!empty($activeMeeting)): ?>
    <section class="card" style="border: 2px solid var(--accent); background: var(--primary-light);">
        <div class="card-header" style="background: #dbeafe;">
            <h2 style="color: var(--primary);"><?= t('Ενεργή συνεδρίαση:', 'Active meeting:') ?> <?= htmlspecialchars($activeMeeting['title']) ?></h2>
            <span class="badge badge-primary"><?= t('Τώρα', 'Now') ?></span>
        </div>
        <div class="card-body">
            <p>
                <?= t('Επιλέξτε ποιο μέλος του φορέα σας συμμετέχει και θα ασκήσει το δικαίωμα ψήφου. Αν θέλετε να σας εκπροσωπήσει άτομο από <strong>άλλο φορέα</strong> ή εξωτερικό email, χρησιμοποιήστε τις', 'Select which member of your organization will attend and vote. To be represented by someone from <strong>another organization</strong> or external email, use') ?> <a href="<?= url('/proxies') ?>"><strong><?= t('Εξουσιοδοτήσεις', 'Proxies') ?></strong></a>.
            </p>

            <form action="<?= url('/meetings/set-presence') ?>" method="POST">
                <?= Csrf::field() ?>
                <input type="hidden" name="meeting_id" value="<?= (int)$activeMeeting['id'] ?>">
                <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">

                <div class="input-group">
                    <label class="sr-only" for="representative_user_id"><?= t('Εκπρόσωπος που θα ψηφίσει', 'Voting representative') ?></label>
                    <select id="representative_user_id" name="representative_user_id" class="form-control" required>
                        <?php foreach ($org['members'] as $m): ?>
                            <?php
                                $isSelected = (!empty($presence['representative_user_id']) && (int)$presence['representative_user_id'] === (int)$m['id'])
                                    || (empty($presence['representative_user_id']) && $m['is_primary']);
                            ?>
                            <option value="<?= (int)$m['id'] ?>" <?= $isSelected ? 'selected' : '' ?>>
                                <?= htmlspecialchars("{$m['name']} {$m['surname']} ({$m['email']})") ?><?= $m['is_primary'] ? ' [' . t('Τακτικός', 'Primary') . ']' : ' [' . t('Αναπληρωτής', 'Substitute') . ']' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary"><?= t('Επιβεβαίωση παρουσίας', 'Confirm Presence') ?></button>
                    <?php if (!empty($presence['is_present'])): ?>
                        <button type="submit" name="mark_absent" value="1" class="btn btn-secondary" onclick="return confirm('<?= t('Να δηλωθεί ο φορέας ως απών από αυτή τη συνεδρίαση;', 'Mark your organization as absent from this meeting?') ?>');"><?= t('Δήλωση απουσίας', 'Mark Absent') ?></button>
                    <?php endif; ?>
                </div>
            </form>

            <?php if (!empty($presence['is_present'])): ?>
                <div style="font-size: 0.9rem; color: var(--success); font-weight: 700;">
                    ✓ <?= t('Ο φορέας είναι δηλωμένος ως ΠΑΡΩΝ', 'Organization checked in as PRESENT') ?> (<?= htmlspecialchars($presence['checked_in_at']) ?> UTC)
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<!-- 2. Delegation Roster -->
<section class="card">
    <div class="card-header">
        <h2><?= t('Μέλη &amp; αναπληρωτές του φορέα', 'Delegation Members &amp; Substitutes') ?></h2>
        <span class="badge badge-secondary"><?= count($org['members']) ?> <?= t('μέλη', 'members') ?></span>
    </div>
    <div class="card-body">
        <table class="table table--stack">
            <thead>
                <tr>
                    <th><?= t('Ονοματεπώνυμο', 'Full Name') ?></th>
                    <th>Email</th>
                    <th><?= t('Τηλέφωνο', 'Telephone') ?></th>
                    <th><?= t('Ρόλος', 'Role') ?></th>
                    <th class="actions-cell"><?= t('Ενέργειες', 'Actions') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($org['members'] as $m): ?>
                    <tr>
                        <td data-label="<?= t('Ονοματεπώνυμο', 'Name') ?>"><strong><?= htmlspecialchars("{$m['name']} {$m['surname']}") ?></strong></td>
                        <td data-label="Email" class="break-anywhere"><?= htmlspecialchars($m['email']) ?></td>
                        <td data-label="<?= t('Τηλέφωνο', 'Phone') ?>"><?= htmlspecialchars($m['telephone'] ?? '—') ?></td>
                        <td data-label="<?= t('Ρόλος', 'Role') ?>">
                            <?php if ($m['is_primary']): ?>
                                <span class="badge badge-primary"><?= t('Τακτικός', 'Primary') ?></span>
                            <?php else: ?>
                                <span class="badge badge-secondary"><?= t('Αναπληρωτής', 'Substitute') ?></span>
                            <?php endif; ?>
                        </td>
                        <td data-label="<?= t('Ενέργειες', 'Actions') ?>" class="actions-cell">
                            <div class="btn-row">
                                <?php if (!$m['is_primary']): ?>
                                    <form action="<?= url('/organizations/set-primary') ?>" method="POST">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                                        <input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>">
                                        <button type="submit" class="btn btn-secondary btn-sm"><?= t('Ορισμός ως τακτικός', 'Make Primary') ?></button>
                                    </form>
                                <?php endif; ?>
                                <form action="<?= url('/organizations/remove-member') ?>" method="POST" onsubmit="return confirm('<?= t('Να αφαιρεθεί το μέλος ', 'Remove member ') . htmlspecialchars(addslashes($m['name'])) ?>;');">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                                    <input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm"><?= t('Αφαίρεση', 'Remove') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Add Member -->
        <div style="margin-top: var(--s4); background: #f8fafc; border: 1px solid var(--border-light); border-radius: var(--radius-sm); padding: var(--s4);">
            <h3 style="font-size: 1rem; font-weight: 700; margin-bottom: var(--s3);">+ <?= t('Προσθήκη αναπληρωματικού μέλους', 'Add Substitute Member') ?></h3>
            <form action="<?= url('/organizations/add-member') ?>" method="POST" data-prevent-double>
                <?= Csrf::field() ?>
                <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">

                <div class="form-grid" style="margin-bottom: var(--s3);">
                    <div class="field">
                        <label class="form-label" for="new_name"><?= t('Όνομα', 'First Name') ?> <span class="req-mark">*</span></label>
                        <input type="text" id="new_name" name="name" class="form-control" required>
                    </div>
                    <div class="field">
                        <label class="form-label" for="new_surname"><?= t('Επώνυμο', 'Surname') ?> <span class="req-mark">*</span></label>
                        <input type="text" id="new_surname" name="surname" class="form-control" required>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="new_email">Email <span class="req-mark">*</span></label>
                        <input type="email" id="new_email" name="email" class="form-control" placeholder="convota@email.vlsi.gr" required>
                    </div>
                    <div class="field">
                        <label class="form-label" for="new_phone"><?= t('Τηλέφωνο (προαιρετικό)', 'Telephone (optional)') ?></label>
                        <input type="tel" id="new_phone" name="telephone" class="form-control" placeholder="+30 ...">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= t('Προσθήκη &amp; αποστολή email', 'Add &amp; Send Email') ?></button>
                </div>
            </form>
        </div>
    </div>
</section>

<!-- 3. Shared Access Key Management -->
<section class="card">
    <div class="card-header">
        <h2><?= t('Κοινός κωδικός πρόσβασης φορέα', 'Shared Organization Access Key') ?></h2>
        <span class="badge <?= $org['hash_auth_enabled'] ? 'badge-success' : 'badge-danger' ?>">
            <?= $org['hash_auth_enabled'] ? t('Ενεργός', 'Enabled') : t('Ανενεργός', 'Disabled') ?>
        </span>
    </div>
    <div class="card-body">
        <p class="form-text">
            <?= t('Αυτός ο κωδικός επιτρέπει σε οποιοδήποτε μέλος του φορέα «' . htmlspecialchars($org['name']) . '» να μπει γρήγορα στη σελίδα αυτή για να δηλώσει ποιος θα ψηφίσει. Μην τον μοιράζεστε εκτός του φορέα σας.', 'This key lets any member of "' . htmlspecialchars($org['name']) . '" quickly enter this portal to designate who will vote. Do not share it outside your organization.') ?>
        </p>

        <div class="field">
            <label class="form-label" for="shared-key-input"><?= t('Τρέχων κωδικός', 'Current key') ?></label>
            <div class="input-group">
                <input id="shared-key-input" type="text" class="form-control" value="<?= htmlspecialchars($org['common_hash']) ?>" readonly style="font-family: monospace;">
                <button type="button" class="btn btn-secondary" data-copy="<?= htmlspecialchars($org['common_hash']) ?>"><?= t('Αντιγραφή κωδικού', 'Copy key') ?></button>
            </div>
        </div>

        <?php $keyDirectUrl = full_url('/member_login.sh&hash=' . urlencode($org['common_hash'])); ?>
        <div class="field">
            <label class="form-label" for="shared-url-input"><?= t('Έτοιμος σύνδεσμος εισόδου', 'Direct login link') ?></label>
            <div class="input-group">
                <input id="shared-url-input" type="text" class="form-control" value="<?= htmlspecialchars($keyDirectUrl) ?>" readonly style="font-family: monospace;">
                <button type="button" class="btn btn-secondary" data-copy="<?= htmlspecialchars($keyDirectUrl) ?>"><?= t('Αντιγραφή συνδέσμου', 'Copy link') ?></button>
            </div>
        </div>

        <div class="btn-row">
            <form action="<?= url('/organizations/email-hash') ?>" method="POST">
                <?= Csrf::field() ?>
                <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                <button type="submit" class="btn btn-secondary"><?= t('Αποστολή στα μέλη με email', 'Email to Members') ?></button>
            </form>

            <form action="<?= url('/organizations/rotate-hash') ?>" method="POST" onsubmit="return confirm('<?= t('Να εκδοθεί νέος κωδικός; Ο παλιός θα σταματήσει να ισχύει αμέσως.', 'Rotate key? The old key will stop working immediately.') ?>');">
                <?= Csrf::field() ?>
                <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                <button type="submit" class="btn btn-warning"><?= t('Έκδοση νέου κωδικού', 'Rotate Key') ?></button>
            </form>

            <form action="<?= url('/organizations/toggle-hash') ?>" method="POST">
                <?= Csrf::field() ?>
                <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                <input type="hidden" name="enabled" value="<?= $org['hash_auth_enabled'] ? '0' : '1' ?>">
                <button type="submit" class="btn <?= $org['hash_auth_enabled'] ? 'btn-danger' : 'btn-success' ?>">
                    <?= $org['hash_auth_enabled'] ? t('Απενεργοποίηση κωδικού', 'Disable Key Login') : t('Ενεργοποίηση κωδικού', 'Enable Key Login') ?>
                </button>
            </form>

            <form action="<?= url('/organizations/toggle-email-alert') ?>" method="POST">
                <?= Csrf::field() ?>
                <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                <input type="hidden" name="enabled" value="<?= $org['email_on_hash_login'] ? '0' : '1' ?>">
                <button type="submit" class="btn btn-secondary">
                    <?= $org['email_on_hash_login'] ? t('Ειδοποίηση εισόδου: ΝΑΙ', 'Login Alerts: ON') : t('Ειδοποίηση εισόδου: ΟΧΙ', 'Login Alerts: OFF') ?>
                </button>
            </form>
        </div>
    </div>
</section>
