<?php
/** Formulaire d'inscription. Variables : $data (saisie conservée, sans mot de passe), $errors (erreurs par champ). */
$fields = [
    'name'             => ['Nom complet', 'text', 'name'],
    'email'            => ['E-mail', 'email', 'username'],
    'password'         => ['Mot de passe (8 caractères minimum)', 'password', 'new-password'],
    'password_confirm' => ['Confirmer le mot de passe', 'password', 'new-password'],
];
// Mêmes limites que le serveur (constantes de UserModel).
$limits = [
    'name'             => 'maxlength="' . UserModel::NAME_MAX . '"',
    'email'            => 'maxlength="' . UserModel::EMAIL_MAX . '"',
    'password'         => 'minlength="' . UserModel::PASSWORD_MIN . '" maxlength="' . UserModel::PASSWORD_MAX . '"',
    'password_confirm' => 'minlength="' . UserModel::PASSWORD_MIN . '" maxlength="' . UserModel::PASSWORD_MAX . '"',
];
?>
<?= breadcrumbs([['Inscription']]) ?>
<div class="auth-box">
    <h1>Créer un compte</h1>

    <?= error_summary($errors) ?>

    <form method="post" action="/inscription">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <?php foreach ($fields as $name => [$label, $type, $autocomplete]): ?>
            <div class="form-field">
                <label for="<?= $name ?>"><?= e($label) ?> *</label>
                <input id="<?= $name ?>" name="<?= $name ?>" type="<?= $type ?>" required <?= $limits[$name] ?>
                       autocomplete="<?= $autocomplete ?>"
                       value="<?= $type === 'password' ? '' : e($data[$name] ?? '') ?>"
                       <?= isset($errors[$name]) ? 'aria-invalid="true" aria-describedby="error-' . $name . '"' : '' ?>>
                <?php if (isset($errors[$name])): ?>
                    <p class="form-error" id="error-<?= $name ?>"><?= e($errors[$name]) ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
        <button class="btn" type="submit" data-loading="Création du compte…">Créer mon compte</button>
    </form>

    <p>Déjà un compte ? <a href="/connexion">Se connecter</a></p>
</div>
