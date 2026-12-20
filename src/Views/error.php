<div class="card" style="max-width: 600px; margin: 3rem auto; text-align: center;">
    <div class="card-body" style="padding: var(--s8) var(--s5); align-items: center;">
        <h1 style="font-size: 2.75rem; color: var(--danger);"><?= htmlspecialchars((string)($code ?? 500)) ?></h1>
        <h2 style="font-size: 1.25rem; color: var(--text-main);">Παρουσιάστηκε σφάλμα</h2>
        <p style="color: var(--text-muted);">
            <?= nl2br(htmlspecialchars($message ?? 'Προέκυψε ένα απρόσμενο σφάλμα.')) ?>
        </p>
        <div class="btn-row" style="justify-content: center; margin-top: var(--s3);">
            <a href="<?= url('/dashboard') ?>" class="btn btn-primary">Επιστροφή στην Αρχική</a>
            <a href="<?= url('/login') ?>" class="btn btn-secondary">Είσοδος</a>
        </div>
    </div>
</div>
