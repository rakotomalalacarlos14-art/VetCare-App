<?php
/**
 * Page « Mon profil ».
 * Variables : $profile (nom, e-mail, rôle), $profileErrors (erreurs par champ).
 */
$fields = [
    'name'  => ['Nom complet', 'text', 'name'],
    'email' => ['E-mail', 'email', 'username'],
];
?>
<h1>Mon profil</h1>

<section class="card">
    <h2>Mes informations</h2>

    <?php if ($profileErrors !== []): ?>
        <p class="form-error" role="alert">✖ Veuillez corriger les champs indiqués.</p>
    <?php endif; ?>

    <form method="post" action="/profil">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <?php foreach ($fields as $name => [$label, $type, $autocomplete]): ?>
            <div class="form-field">
                <label for="<?= $name ?>"><?= e($label) ?> *</label>
                <input id="<?= $name ?>" name="<?= $name ?>" type="<?= $type ?>" required maxlength="100"
                       autocomplete="<?= $autocomplete ?>" value="<?= e($profile[$name] ?? '') ?>"
                       <?= isset($profileErrors[$name]) ? 'aria-invalid="true" aria-describedby="error-' . $name . '"' : '' ?>>
                <?php if (isset($profileErrors[$name])): ?>
                    <p class="form-error" id="error-<?= $name ?>"><?= e($profileErrors[$name]) ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <div class="form-field">
            <span class="label">Rôle</span>
            <p class="muted hint"><?= e(ROLE_LABELS[$profile['role']]) ?> (seul un administrateur peut le changer)</p>
        </div>

        <button class="btn" type="submit" data-loading="Enregistrement…">Enregistrer</button>
    </form>
</section>
