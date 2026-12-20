<?php
use Convota\Security\Csrf;
?>
<div class="page-header">
    <div>
        <h1>Ο φορέας μου: <?= htmlspecialchars($org['name']) ?></h1>
        <p class="page-subtitle">
            Επιλέξτε ποιο μέλος θα ψηφίσει στη συνέλευση, διαχειριστείτε τους αναπληρωτές σας ή δώστε εξουσιοδότηση.
        </p>
    </div>

    <div class="cluster">
        <span class="badge badge-info">Βάρος: <?= htmlspecialchars((string)$org['voting_weight']) ?> <?= $org['voting_weight'] == 1 ? 'ψήφος' : 'ψήφοι' ?></span>
        <?php if ($org['is_observer']): ?>
            <span class="badge badge-warning">Παρατηρητής</span>
        <?php endif; ?>
        <?php if ($org['is_president']): ?>
            <span class="badge badge-president">Προεδρεύων φορέας</span>
        <?php endif; ?>
        <a href="<?= url('/proxies') ?>" class="btn btn-primary btn-sm">Παροχή Εξουσιοδότησης</a>
    </div>
</div>

<!-- 1. Active Assembly Representative -->
<?php if (!empty($activeMeeting)): ?>
    <section class="card" style="border: 2px solid var(--accent); background: var(--primary-light);">
        <div class="card-header" style="background: #dbeafe;">
            <h2 style="color: var(--primary);">Ενεργή συνεδρίαση: <?= htmlspecialchars($activeMeeting['title']) ?></h2>
            <span class="badge badge-primary">Τώρα</span>
        </div>
        <div class="card-body">
            <p>
                Επιλέξτε ποιο μέλος του φορέα σας συμμετέχει και θα ασκήσει το δικαίωμα ψήφου. Αν θέλετε να σας εκπροσωπήσει άτομο από <strong>άλλο φορέα</strong> ή εξωτερικό email, χρησιμοποιήστε τις <a href="<?= url('/proxies') ?>"><strong>Εξουσιοδοτήσεις</strong></a>.
            </p>

            <form action="<?= url('/meetings/set-presence') ?>" method="POST">
                <?= Csrf::field() ?>
                <input type="hidden" name="meeting_id" value="<?= (int)$activeMeeting['id'] ?>">
                <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">

                <div class="input-group">
                    <label class="sr-only" for="representative_user_id">Εκπρόσωπος που θα ψηφίσει</label>
                    <select id="representative_user_id" name="representative_user_id" class="form-control" required>
                        <?php foreach ($org['members'] as $m): ?>
                            <?php
                                $isSelected = (!empty($presence['representative_user_id']) && (int)$presence['representative_user_id'] === (int)$m['id'])
                                    || (empty($presence['representative_user_id']) && $m['is_primary']);
                            ?>
                            <option value="<?= (int)$m['id'] ?>" <?= $isSelected ? 'selected' : '' ?>>
                                <?= htmlspecialchars("{$m['name']} {$m['surname']} ({$m['email']})") ?><?= $m['is_primary'] ? ' [Τακτικός]' : ' [Αναπληρωτής]' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary">Επιβεβαίωση παρουσίας</button>
                    <?php if (!empty($presence['is_present'])): ?>
                        <button type="submit" name="mark_absent" value="1" class="btn btn-secondary" onclick="return confirm('Να δηλωθεί ο φορέας ως απών από αυτή τη συνεδρίαση;');">Δήλωση απουσίας</button>
                    <?php endif; ?>
                </div>
            </form>

            <?php if (!empty($presence['is_present'])): ?>
                <div style="font-size: 0.9rem; color: var(--success); font-weight: 700;">
                    ✓ Ο φορέας είναι δηλωμένος ως ΠΑΡΩΝ (<?= htmlspecialchars($presence['checked_in_at']) ?> UTC)
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<!-- 2. Delegation Roster -->
<section class="card">
    <div class="card-header">
        <h2>Μέλη &amp; αναπληρωτές του φορέα</h2>
        <span class="badge badge-secondary"><?= count($org['members']) ?> μέλη</span>
    </div>
    <div class="card-body">
        <table class="table table--stack">
            <thead>
                <tr>
                    <th>Ονοματεπώνυμο</th>
                    <th>Email</th>
                    <th>Τηλέφωνο</th>
                    <th>Ρόλος</th>
                    <th class="actions-cell">Ενέργειες</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($org['members'] as $m): ?>
                    <tr>
                        <td data-label="Ονοματεπώνυμο"><strong><?= htmlspecialchars("{$m['name']} {$m['surname']}") ?></strong></td>
                        <td data-label="Email" class="break-anywhere"><?= htmlspecialchars($m['email']) ?></td>
                        <td data-label="Τηλέφωνο"><?= htmlspecialchars($m['telephone'] ?? '—') ?></td>
                        <td data-label="Ρόλος">
                            <?php if ($m['is_primary']): ?>
                                <span class="badge badge-primary">Τακτικός</span>
                            <?php else: ?>
                                <span class="badge badge-secondary">Αναπληρωτής</span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Ενέργειες" class="actions-cell">
                            <div class="btn-row">
                                <?php if (!$m['is_primary']): ?>
                                    <form action="<?= url('/organizations/set-primary') ?>" method="POST">
                                        <?= Csrf::field() ?>
                                        <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                                        <input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>">
                                        <button type="submit" class="btn btn-secondary btn-sm">Ορισμός ως τακτικός</button>
                                    </form>
                                <?php endif; ?>
                                <form action="<?= url('/organizations/remove-member') ?>" method="POST" onsubmit="return confirm('Να αφαιρεθεί το μέλος <?= htmlspecialchars(addslashes($m['name'])) ?>;');">
                                    <?= Csrf::field() ?>
                                    <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                                    <input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Αφαίρεση</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <!-- Add Member -->
        <div style="margin-top: var(--s4); background: #f8fafc; border: 1px solid var(--border-light); border-radius: var(--radius-sm); padding: var(--s4);">
            <h3 style="font-size: 1rem; font-weight: 700; margin-bottom: var(--s3);">+ Προσθήκη αναπληρωματικού μέλους</h3>
            <form action="<?= url('/organizations/add-member') ?>" method="POST" data-prevent-double>
                <?= Csrf::field() ?>
                <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">

                <div class="form-grid" style="margin-bottom: var(--s3);">
                    <div class="field">
                        <label class="form-label" for="new_name">Όνομα <span class="req-mark">*</span></label>
                        <input type="text" id="new_name" name="name" class="form-control" required>
                    </div>
                    <div class="field">
                        <label class="form-label" for="new_surname">Επώνυμο <span class="req-mark">*</span></label>
                        <input type="text" id="new_surname" name="surname" class="form-control" required>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="new_email">Email <span class="req-mark">*</span></label>
                        <input type="email" id="new_email" name="email" class="form-control" placeholder="convota@email.vlsi.gr" required>
                    </div>
                    <div class="field">
                        <label class="form-label" for="new_phone">Τηλέφωνο (προαιρετικό)</label>
                        <input type="tel" id="new_phone" name="telephone" class="form-control" placeholder="+30 ...">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Προσθήκη &amp; αποστολή email</button>
                </div>
            </form>
        </div>
    </div>
</section>

<!-- 3. Shared Access Key Management -->
<section class="card">
    <div class="card-header">
        <h2>Κοινός κωδικός πρόσβασης φορέα</h2>
        <span class="badge <?= $org['hash_auth_enabled'] ? 'badge-success' : 'badge-danger' ?>">
            <?= $org['hash_auth_enabled'] ? 'Ενεργός' : 'Ανενεργός' ?>
        </span>
    </div>
    <div class="card-body">
        <p class="form-text">
            Αυτός ο κωδικός επιτρέπει σε οποιοδήποτε μέλος του φορέα «<?= htmlspecialchars($org['name']) ?>» να μπει γρήγορα στη σελίδα αυτή για να δηλώσει ποιος θα ψηφίσει. Μην τον μοιράζεστε εκτός του φορέα σας.
        </p>

        <div class="field">
            <label class="form-label" for="shared-key-input">Τρέχων κωδικός</label>
            <div class="input-group">
                <input id="shared-key-input" type="text" class="form-control" value="<?= htmlspecialchars($org['common_hash']) ?>" readonly style="font-family: monospace;">
                <button type="button" class="btn btn-secondary" data-copy="<?= htmlspecialchars($org['common_hash']) ?>">Αντιγραφή κωδικού</button>
            </div>
        </div>

        <?php $keyDirectUrl = full_url('/member_login.sh&hash=' . urlencode($org['common_hash'])); ?>
        <div class="field">
            <label class="form-label" for="shared-url-input">Έτοιμος σύνδεσμος εισόδου</label>
            <div class="input-group">
                <input id="shared-url-input" type="text" class="form-control" value="<?= htmlspecialchars($keyDirectUrl) ?>" readonly style="font-family: monospace;">
                <button type="button" class="btn btn-secondary" data-copy="<?= htmlspecialchars($keyDirectUrl) ?>">Αντιγραφή συνδέσμου</button>
            </div>
        </div>

        <div class="btn-row">
            <form action="<?= url('/organizations/email-hash') ?>" method="POST">
                <?= Csrf::field() ?>
                <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                <button type="submit" class="btn btn-secondary">Αποστολή στα μέλη με email</button>
            </form>

            <form action="<?= url('/organizations/rotate-hash') ?>" method="POST" onsubmit="return confirm('Να εκδοθεί νέος κωδικός; Ο παλιός θα σταματήσει να ισχύει αμέσως.');">
                <?= Csrf::field() ?>
                <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                <button type="submit" class="btn btn-warning">Έκδοση νέου κωδικού</button>
            </form>

            <form action="<?= url('/organizations/toggle-hash') ?>" method="POST">
                <?= Csrf::field() ?>
                <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                <input type="hidden" name="enabled" value="<?= $org['hash_auth_enabled'] ? '0' : '1' ?>">
                <button type="submit" class="btn <?= $org['hash_auth_enabled'] ? 'btn-danger' : 'btn-success' ?>">
                    <?= $org['hash_auth_enabled'] ? 'Απενεργοποίηση κωδικού' : 'Ενεργοποίηση κωδικού' ?>
                </button>
            </form>

            <form action="<?= url('/organizations/toggle-email-alert') ?>" method="POST">
                <?= Csrf::field() ?>
                <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                <input type="hidden" name="enabled" value="<?= $org['email_on_hash_login'] ? '0' : '1' ?>">
                <button type="submit" class="btn btn-secondary">
                    <?= $org['email_on_hash_login'] ? 'Ειδοποίηση εισόδου: ΝΑΙ' : 'Ειδοποίηση εισόδου: ΟΧΙ' ?>
                </button>
            </form>
        </div>
    </div>
</section>
