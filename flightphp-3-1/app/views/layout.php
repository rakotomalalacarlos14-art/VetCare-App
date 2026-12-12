<?php
/**
 * Mise en page commune à toutes les pages.
 * Variables : $title (titre de la page), $content (contenu de la vue), $flash (message ou null).
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'VetCare') ?> – VetCare</title>
    <link rel="icon" type="image/svg+xml" href="/img/logo.svg">
    <link rel="stylesheet" href="/css/style.css">
    <script src="/js/app.js" defer></script>
</head>
<body>
    <header class="site-header">
        <a class="logo" href="/"><img src="/img/logo.svg" alt="" width="36" height="36">VetCare</a>
        <?php $user = current_user(); ?>
        <nav>
            <a href="/">Accueil</a>
            <?php if ($user !== null && !email_verified()): ?>
                <a href="/verification-email">Vérifier mon adresse</a>
            <?php elseif ($user !== null): ?>
                <?php if (can('gestionnaire')): ?><a href="/tableau-de-bord">Tableau de bord</a><?php endif; ?>
                <a href="/clients">Clients</a>
                <a href="/produits">Produits</a>
                <a href="/commandes">Commandes</a>
                <?php if (can('administrateur')): ?><a href="/corbeille">Corbeille</a><a href="/admin/journal">Journal</a><?php endif; ?>
            <?php endif; ?>
        </nav>
        <div class="user-menu">
            <?php if ($user === null): ?>
                <a href="/connexion">Connexion</a>
                <a href="/inscription">Inscription</a>
            <?php else: ?>
                <a href="/profil" title="Mon profil"><?= e($user['name']) ?> (<?= e(ROLE_LABELS[$user['role']]) ?>)</a>
                <form method="post" action="/deconnexion">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <button class="link-button" type="submit" data-loading="Déconnexion…">Déconnexion</button>
                </form>
            <?php endif; ?>
        </div>
    </header>

    <main class="container">
        <?php if (!empty($flash)): ?>
            <div class="flash flash-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>" tabindex="-1">
                <strong><?= $flash['type'] === 'success' ? '✔ Succès :' : '✖ Erreur :' ?></strong> <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>
</body>
</html>
