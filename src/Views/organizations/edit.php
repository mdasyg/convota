<?php
use Convota\Security\Csrf;
?>
<div style="max-width: 860px; margin: 0 auto;">
    <div class="page-header">
        <div>
            <h1><?= t('Επεξεργασία φορέα', 'Edit Organization') ?></h1>
            <p class="page-subtitle">
                <?= t('Ενημέρωση στοιχείων, βαρύτητας ψήφου και μελών για τον φορέα', 'Update details, voting weight, and delegation members for') ?> «<?= htmlspecialchars($org['name']) ?>».
            </p>
        </div>
        <div class="btn-row">
            <a href="<?= url('/organizations') ?>" class="btn btn-secondary btn-sm">← <?= t('Επιστροφή', 'Back') ?></a>
        </div>
    </div>

    <form action="<?= url('/organizations/edit') ?>" method="POST" data-prevent-double>
        <?= Csrf::field() ?>
        <input type="hidden" name="id" value="<?= (int)$org['id'] ?>">

        <section class="card">
            <div class="card-header">
                <h2><?= t('Στοιχεία φορέα', 'Organization Details') ?></h2>
            </div>
            <div class="card-body">
                <div class="field">
                    <label class="form-label" for="name"><?= t('Επωνυμία φορέα', 'Organization Name') ?> <span class="req-mark">*</span></label>
                    <input type="text" id="name" name="name" class="form-control" value="<?= htmlspecialchars($org['name']) ?>" required>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="short_name"><?= t('Σύντομο όνομα', 'Short Name') ?></label>
                        <input type="text" id="short_name" name="short_name" class="form-control" value="<?= htmlspecialchars($org['short_name'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label class="form-label" for="country"><?= t('Χώρα', 'Country') ?></label>
                        <input type="text" id="country" name="country" class="form-control" value="<?= htmlspecialchars($org['country'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="website"><?= t('Ιστοσελίδα', 'Website') ?></label>
                        <input type="url" id="website" name="website" class="form-control" value="<?= htmlspecialchars($org['website'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label class="form-label" for="voting_weight"><?= t('Βαρύτητα ψήφου', 'Voting Weight') ?></label>
                        <input type="number" id="voting_weight" name="voting_weight" class="form-control" value="<?= htmlspecialchars((string)$org['voting_weight']) ?>" step="0.1" min="0">
                    </div>
                </div>

                <div class="field">
                    <label class="form-label" for="status"><?= t('Κατάσταση λειτουργίας', 'Status') ?></label>
                    <select id="status" name="status" class="form-control">
                        <option value="active" <?= $org['status'] === 'active' ? 'selected' : '' ?>><?= t('Ενεργός', 'Active') ?></option>
                        <option value="inactive" <?= $org['status'] === 'inactive' ? 'selected' : '' ?>><?= t('Ανενεργός', 'Inactive') ?></option>
                        <option value="suspended" <?= $org['status'] === 'suspended' ? 'selected' : '' ?>><?= t('Σε αναστολή', 'Suspended') ?></option>
                    </select>
                </div>

                <div class="field">
                    <label class="form-label" for="description"><?= t('Περιγραφή / Σημειώσεις', 'Description / Notes') ?></label>
                    <textarea id="description" name="description" class="form-control" rows="3"><?= htmlspecialchars($org['description'] ?? '') ?></textarea>
                </div>

                <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; min-height: 2.5rem;">
                    <input type="checkbox" name="is_observer" value="1" <?= $org['is_observer'] ? 'checked' : '' ?> style="width: 1.15rem; height: 1.15rem;">
                    <span><strong><?= t('Παρατηρητής', 'Observer') ?></strong> <?= t('(0 ψήφοι — χωρίς δικαίωμα ψήφου)', '(0 votes — non-voting)') ?></span>
                </label>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" data-busy-text="<?= t('Αποθήκευση…', 'Saving…') ?>"><?= t('Αποθήκευση αλλαγών φορέα', 'Save Changes') ?></button>
                </div>
            </div>
        </section>
    </form>

    <!-- Delegation Members Management -->
    <section class="card">
        <div class="card-header">
            <h2><?= t('Μέλη &amp; εκπρόσωποι φορέα', 'Delegation Members') ?></h2>
            <span class="badge badge-info"><?= count($org['members'] ?? []) ?> <?= t('μέλη', 'members') ?></span>
        </div>
        <div class="card-body card-body--flush">
            <?php if (!empty($org['members'])): ?>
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
                                <td data-label="<?= t('Ονοματεπώνυμο', 'Name') ?>"><strong><?= htmlspecialchars($m['name'] . ' ' . $m['surname']) ?></strong></td>
                                <td data-label="Email" class="break-anywhere"><?= htmlspecialchars($m['email']) ?></td>
                                <td data-label="<?= t('Τηλέφωνο', 'Phone') ?>"><?= htmlspecialchars($m['telephone'] ?? '—') ?></td>
                                <td data-label="<?= t('Ρόλος', 'Role') ?>">
                                    <?php if ($m['is_primary']): ?>
                                        <span class="badge badge-success"><?= t('Τακτικός', 'Primary') ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary"><?= t('Αναπληρωτής', 'Substitute') ?></span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="<?= t('Ενέργειες', 'Actions') ?>" class="actions-cell">
                                    <div class="btn-row">
                                        <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('edit-member-modal-<?= (int)$m['id'] ?>').style.display='flex'"><?= t('Επεξεργασία', 'Edit') ?></button>
                                        <?php if (!$m['is_primary']): ?>
                                            <form action="<?= url('/organizations/set-primary') ?>" method="POST">
                                                <?= Csrf::field() ?>
                                                <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                                                <input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>">
                                                <input type="hidden" name="redirect_to" value="<?= url('/organizations/edit?id=' . (int)$org['id']) ?>">
                                                <button type="submit" class="btn btn-secondary btn-sm"><?= t('Ορισμός ως τακτικός', 'Make Primary') ?></button>
                                            </form>
                                        <?php endif; ?>
                                        <form action="<?= url('/organizations/remove-member') ?>" method="POST" onsubmit="return confirm('<?= t('Να αφαιρεθεί το μέλος ', 'Remove member ') . htmlspecialchars(addslashes($m['name'] . ' ' . $m['surname'])) ?>;');">
                                            <?= Csrf::field() ?>
                                            <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                                            <input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>">
                                            <input type="hidden" name="redirect_to" value="<?= url('/organizations/edit?id=' . (int)$org['id']) ?>">
                                            <button type="submit" class="btn btn-danger btn-sm"><?= t('Αφαίρεση', 'Remove') ?></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state__title"><?= t('Δεν υπάρχουν μέλη ακόμη', 'No members yet') ?></div>
                    <p><?= t('Προσθέστε το πρώτο μέλος με την παρακάτω φόρμα.', 'Add the first member using the form below.') ?></p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Member Edit Modals -->
    <?php foreach ($org['members'] ?? [] as $m): ?>
        <div id="edit-member-modal-<?= (int)$m['id'] ?>" class="convota-modal" role="dialog" aria-modal="true" style="display: none;">
            <div class="convota-modal-backdrop" onclick="document.getElementById('edit-member-modal-<?= (int)$m['id'] ?>').style.display='none'"></div>
            <div class="convota-modal-content">
                <div class="convota-modal-header">
                    <h3 style="font-size: 1.15rem; font-weight: 700;"><?= t('Επεξεργασία μέλους', 'Edit Member') ?></h3>
                    <button type="button" class="convota-modal-close" aria-label="<?= t('Κλείσιμο', 'Close') ?>" onclick="document.getElementById('edit-member-modal-<?= (int)$m['id'] ?>').style.display='none'">&times;</button>
                </div>
                <form action="<?= url('/organizations/update-member') ?>" method="POST">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                    <input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>">
                    <input type="hidden" name="redirect_to" value="<?= url('/organizations/edit?id=' . (int)$org['id']) ?>">

                    <div class="convota-modal-body">
                        <div class="form-grid">
                            <div class="field">
                                <label class="form-label"><?= t('Όνομα', 'First Name') ?> <span class="req-mark">*</span></label>
                                <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($m['name']) ?>" required>
                            </div>
                            <div class="field">
                                <label class="form-label"><?= t('Επώνυμο', 'Surname') ?> <span class="req-mark">*</span></label>
                                <input type="text" name="surname" class="form-control" value="<?= htmlspecialchars($m['surname']) ?>" required>
                            </div>
                        </div>
                        <div class="form-grid">
                            <div class="field">
                                <label class="form-label">Email <span class="req-mark">*</span></label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($m['email']) ?>" required>
                            </div>
                            <div class="field">
                                <label class="form-label"><?= t('Τηλέφωνο', 'Telephone') ?></label>
                                <input type="tel" name="telephone" class="form-control" value="<?= htmlspecialchars($m['telephone'] ?? '') ?>">
                            </div>
                        </div>
                        <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; margin-top: 0.75rem; min-height: 2.5rem;">
                            <input type="checkbox" name="is_primary" value="1" <?= $m['is_primary'] ? 'checked' : '' ?> style="width: 1.15rem; height: 1.15rem;">
                            <span><strong><?= t('Ορισμός ως τακτικός εκπρόσωπος', 'Set as primary delegate') ?></strong></span>
                        </label>
                        <div class="form-actions">
                            <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('edit-member-modal-<?= (int)$m['id'] ?>').style.display='none'"><?= t('Ακύρωση', 'Cancel') ?></button>
                            <button type="submit" class="btn btn-primary btn-sm"><?= t('Αποθήκευση', 'Save') ?></button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    <?php endforeach; ?>

    <!-- Add Member Card -->
    <section class="card">
        <div class="card-header">
            <h2>+ <?= t('Προσθήκη νέου μέλους', 'Add New Member') ?></h2>
        </div>
        <div class="card-body">
            <form action="<?= url('/organizations/add-member') ?>" method="POST" data-prevent-double>
                <?= Csrf::field() ?>
                <input type="hidden" name="organization_id" value="<?= (int)$org['id'] ?>">
                <input type="hidden" name="redirect_to" value="<?= url('/organizations/edit?id=' . (int)$org['id']) ?>">

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="add_name"><?= t('Όνομα', 'First Name') ?> <span class="req-mark">*</span></label>
                        <input type="text" id="add_name" name="name" class="form-control" required>
                    </div>
                    <div class="field">
                        <label class="form-label" for="add_surname"><?= t('Επώνυμο', 'Surname') ?> <span class="req-mark">*</span></label>
                        <input type="text" id="add_surname" name="surname" class="form-control" required>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="field">
                        <label class="form-label" for="add_email">Email <span class="req-mark">*</span></label>
                        <input type="email" id="add_email" name="email" class="form-control" placeholder="convota@email.vlsi.gr" required>
                    </div>
                    <div class="field">
                        <label class="form-label" for="add_phone"><?= t('Τηλέφωνο (προαιρετικό)', 'Telephone (optional)') ?></label>
                        <input type="tel" id="add_phone" name="telephone" class="form-control" placeholder="+30 ...">
                    </div>
                </div>

                <label style="display: flex; align-items: center; gap: 0.6rem; cursor: pointer; min-height: 2.5rem;">
                    <input type="checkbox" name="is_primary" value="1" <?= empty($org['members']) ? 'checked' : '' ?> style="width: 1.15rem; height: 1.15rem;">
                    <span><strong><?= t('Ορισμός ως τακτικός εκπρόσωπος', 'Set as primary delegate') ?></strong></span>
                </label>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" data-busy-text="<?= t('Προσθήκη…', 'Adding…') ?>"><?= t('Προσθήκη μέλους &amp; αποστολή email', 'Add Member &amp; Send Email') ?></button>
                </div>
            </form>
        </div>
    </section>
</div>
