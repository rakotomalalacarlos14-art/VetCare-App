<?php
/** Lien de vérification d'adresse e-mail qui ne peut pas servir. Variable : $error. */
?>
<?= breadcrumbs([['Vérification de l\'adresse e-mail']]) ?>
<div class="auth-box">
    <h1>Vérification de l'adresse e-mail</h1>
    <p class="form-error" role="alert">✖ <?= e($error) ?></p>
    <?php if (current_user() !== null): ?>
        <p><a href="/profil">Aller à mon profil</a></p>
    <?php else: ?>
        <p><a href="/connexion">Se connecter</a> pour demander un nouveau lien.</p>
    <?php endif; ?>
</div>
