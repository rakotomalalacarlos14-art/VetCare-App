<?php
/**
 * Page « Mon profil ».
 * Variables : $profile (nom, e-mail, rôle), $pendingEmail (nouvelle adresse en attente ou null),
 * $profileErrors et $passwordErrors (erreurs par champ).
 */
$fields = [
    'name'  => ['Nom complet', 'text', 'name'],
    'email' => ['E-mail', 'email', 'username'],
];
$passwordFields = [
    'current_password'     => ['Ancien mot de passe', 'current-password'],
    'new_password'         => ['Nouveau mot de passe (8 caractères minimum)', 'new-password'],
    'new_password_confirm' => ['Confirmer le nouveau mot de passe', 'new-password'],
];
?>
<?= breadcrumbs([['Mon profil']]) ?>
<h1>Mon profil</h1>
<p><a href="/profil/preferences">Mes préférences (langue, notifications)</a></p>

<section class="card">
    <h2>Mes informations</h2>

    <?= error_summary($profileErrors) ?>

    <form method="post" action="/profil">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <?php foreach ($fields as $name => [$label, $type, $autocomplete]): ?>
            <div class="form-field">
                <label for="<?= $name ?>"><?= e($label) ?> *</label>
                <input id="<?= $name ?>" name="<?= $name ?>" type="<?= $type ?>" required
                       maxlength="<?= $name === 'email' ? UserModel::EMAIL_MAX : UserModel::NAME_MAX ?>"
                       autocomplete="<?= $autocomplete ?>" value="<?= e($profile[$name] ?? '') ?>"
                       <?= isset($profileErrors[$name]) ? 'aria-invalid="true" aria-describedby="error-' . $name . '"' : '' ?>>
                <?php if (isset($profileErrors[$name])): ?>
                    <p class="form-error" id="error-<?= $name ?>"><?= e($profileErrors[$name]) ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <?php if ($pendingEmail !== null): ?>
            <p class="muted hint">Changement en attente : <strong><?= e($pendingEmail) ?></strong>. Ouvrez le lien envoyé à cette adresse pour confirmer.</p>
        <?php endif; ?>

        <div class="form-field">
            <label for="current_password_email">Mot de passe actuel (seulement pour changer d'adresse e-mail)</label>
            <input id="current_password_email" name="current_password_email" type="password" autocomplete="current-password"
                   <?= isset($profileErrors['current_password_email']) ? 'aria-invalid="true" aria-describedby="error-current_password_email"' : '' ?>>
            <?php if (isset($profileErrors['current_password_email'])): ?>
                <p class="form-error" id="error-current_password_email"><?= e($profileErrors['current_password_email']) ?></p>
            <?php endif; ?>
        </div>

        <div class="form-field">
            <span class="label">Rôle</span>
            <p class="muted hint"><?= e(ROLE_LABELS[$profile['role']]) ?> (seul un administrateur peut le changer)</p>
        </div>

        <button class="btn" type="submit" data-loading="Enregistrement…">Enregistrer</button>
    </form>
</section>

<section class="card">
    <h2>Changer mon mot de passe</h2>

    <?= error_summary($passwordErrors) ?>

    <form method="post" action="/profil/mot-de-passe">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <?php foreach ($passwordFields as $name => [$label, $autocomplete]): ?>
            <div class="form-field">
                <label for="<?= $name ?>"><?= e($label) ?> *</label>
                <input id="<?= $name ?>" name="<?= $name ?>" type="password" required autocomplete="<?= $autocomplete ?>"
                       <?= $name === 'current_password' ? '' : 'minlength="' . UserModel::PASSWORD_MIN . '" maxlength="' . UserModel::PASSWORD_MAX . '"' ?>
                       <?= isset($passwordErrors[$name]) ? 'aria-invalid="true" aria-describedby="error-' . $name . '"' : '' ?>>
                <?php if (isset($passwordErrors[$name])): ?>
                    <p class="form-error" id="error-<?= $name ?>"><?= e($passwordErrors[$name]) ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <button class="btn" type="submit" data-loading="Modification…">Changer le mot de passe</button>
    </form>
</section>
