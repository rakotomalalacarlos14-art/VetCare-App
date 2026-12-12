<?php
/** Demande de réinitialisation. Variables : $email (saisie conservée), $errors (erreurs par champ). */
?>
<?= breadcrumbs([['Connexion', '/connexion'], ['Mot de passe oublié']]) ?>
<div class="auth-box">
    <h1>Mot de passe oublié</h1>
    <p>Saisissez l'adresse e-mail de votre compte. Vous recevrez un lien pour choisir un nouveau mot de passe.</p>

    <form method="post" action="/mot-de-passe-oublie">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-field">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" value="<?= e($email) ?>" required autocomplete="username"
                maxlength="<?= UserModel::EMAIL_MAX ?>" <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="error-email"' : '' ?>>
            <?php if (isset($errors['email'])): ?><p class="form-error" id="error-email">✖ <?= e($errors['email']) ?></p><?php endif; ?>
        </div>
        <button class="btn" type="submit" data-loading="Envoi…">Envoyer le lien</button>
    </form>

    <p><a href="/connexion">Retour à la connexion</a></p>
</div>
