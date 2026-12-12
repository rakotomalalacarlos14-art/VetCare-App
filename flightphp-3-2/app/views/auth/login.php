<?php
/** Formulaire de connexion. Variables : $email (saisie conservée), $error (message ou null). */
?>
<?= breadcrumbs([['Connexion']]) ?>
<div class="auth-box">
    <h1>Connexion</h1>

    <?php if ($error !== null): ?>
        <p class="form-error" role="alert">✖ <?= e($error) ?></p>
    <?php endif; ?>

    <form method="post" action="/connexion">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="form-field">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" value="<?= e($email) ?>" required autocomplete="username">
        </div>
        <div class="form-field">
            <label for="password">Mot de passe</label>
            <input id="password" name="password" type="password" required autocomplete="current-password">
        </div>
        <button class="btn" type="submit" data-loading="Connexion…">Se connecter</button>
    </form>

    <p><a href="/mot-de-passe-oublie">Mot de passe oublié ?</a></p>
    <p>Pas encore de compte ? <a href="/inscription">Créer un compte</a></p>
</div>
