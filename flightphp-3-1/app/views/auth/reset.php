<?php
/**
 * Choix d'un nouveau mot de passe depuis le lien reçu par e-mail.
 * Variables : $linkError (message si le lien ne peut pas servir, sinon null), $token, $errors.
 */
$fields = [
    'password'         => 'Nouveau mot de passe (' . UserModel::PASSWORD_MIN . ' caractères minimum)',
    'password_confirm' => 'Confirmer le nouveau mot de passe',
];
?>
<?= breadcrumbs([['Connexion', '/connexion'], ['Nouveau mot de passe']]) ?>
<div class="auth-box">
    <h1>Nouveau mot de passe</h1>

    <?php if ($linkError !== null): ?>
        <p class="form-error" role="alert">✖ <?= e($linkError) ?></p>
        <p><a class="btn" href="/mot-de-passe-oublie">Demander un nouveau lien</a></p>
    <?php else: ?>
        <?= error_summary($errors) ?>
        <form method="post" action="/reinitialiser-mot-de-passe">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="jeton" value="<?= e($token) ?>">
            <?php foreach ($fields as $name => $label): ?>
                <div class="form-field">
                    <label for="<?= $name ?>"><?= e($label) ?></label>
                    <input id="<?= $name ?>" name="<?= $name ?>" type="password" required autocomplete="new-password"
                        minlength="<?= UserModel::PASSWORD_MIN ?>" maxlength="<?= UserModel::PASSWORD_MAX ?>"
                        <?= isset($errors[$name]) ? 'aria-invalid="true" aria-describedby="error-' . $name . '"' : '' ?>>
                    <?php if (isset($errors[$name])): ?><p class="form-error" id="error-<?= $name ?>">✖ <?= e($errors[$name]) ?></p><?php endif; ?>
                </div>
            <?php endforeach; ?>
            <button class="btn" type="submit" data-loading="Enregistrement…">Enregistrer le mot de passe</button>
        </form>
    <?php endif; ?>
</div>
