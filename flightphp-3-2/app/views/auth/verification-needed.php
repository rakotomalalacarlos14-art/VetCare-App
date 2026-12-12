<?php
/** Compte dont l'adresse e-mail n'est pas encore confirmée. Variable : $email. */
?>
<?= breadcrumbs([['Vérifiez votre adresse e-mail']]) ?>
<div class="auth-box">
    <h1>Vérifiez votre adresse e-mail</h1>
    <p>Un lien de vérification a été envoyé à <strong><?= e($email) ?></strong>. Ouvrez-le pour confirmer que cette adresse est bien la vôtre.</p>
    <p>Tant que l'adresse n'est pas confirmée, les clients, les produits et les commandes restent inaccessibles : ils contiennent des données personnelles.</p>
    <p class="muted">Le lien expire au bout de <?= EmailVerificationModel::LIFETIME_HOURS ?> heures. Pensez à regarder dans les courriers indésirables.</p>

    <form method="post" action="/verification-email/renvoyer">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <button class="btn" type="submit" data-loading="Envoi…">Renvoyer le lien</button>
    </form>
    <p>Adresse incorrecte ? <a href="/profil">Modifier mon profil</a></p>
</div>
