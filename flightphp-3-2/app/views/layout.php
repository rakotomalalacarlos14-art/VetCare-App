<?php
/**
 * Mise en page commune à toutes les pages.
 * Variables : $title (titre de la page), $content (contenu de la vue), $flash (message ou null).
 */
?>
<!DOCTYPE html>
<html lang="<?= e(locale()) ?>">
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
            <a href="/"><?= e(t('nav.home')) ?></a>
            <?php if ($user !== null && !email_verified()): ?>
                <a href="/verification-email"><?= e(t('nav.verify')) ?></a>
            <?php elseif ($user !== null): ?>
                <?php if (can('gestionnaire')): ?><a href="/tableau-de-bord"><?= e(t('nav.dashboard')) ?></a><?php endif; ?>
                <a href="/clients"><?= e(t('nav.clients')) ?></a>
                <a href="/produits"><?= e(t('nav.products')) ?></a>
                <a href="/commandes"><?= e(t('nav.orders')) ?></a>
                <?php if (can('administrateur')): ?><a href="/corbeille"><?= e(t('nav.trash')) ?></a><a href="/admin/journal"><?= e(t('nav.journal')) ?></a><?php endif; ?>
            <?php endif; ?>
        </nav>
        <div class="user-menu">
            <?php if ($user === null): ?>
                <a href="/connexion"><?= e(t('nav.login')) ?></a>
                <a href="/inscription"><?= e(t('nav.register')) ?></a>
            <?php else: ?>
                <a href="/profil" title="<?= e(t('nav.profile')) ?>"><?= e($user['name']) ?> (<?= e(t('role.' . $user['role'])) ?>)</a>
                <form method="post" action="/deconnexion">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <button class="link-button" type="submit" data-loading="<?= e(t('nav.logout_loading')) ?>"><?= e(t('nav.logout')) ?></button>
                </form>
            <?php endif; ?>
        </div>
    </header>

    <main class="container">
        <!-- État du réseau (perte de connexion) : rempli par public/js/app.js, annoncé aux lecteurs d'écran. -->
        <p id="network-status" class="network-status" role="status" aria-live="polite" hidden
           data-offline="<?= e(t('net.offline')) ?>" data-online="<?= e(t('net.online')) ?>"
           data-send-failed="<?= e(t('net.send_failed')) ?>" data-draft-restored="<?= e(t('net.draft_restored')) ?>"
           data-retry="<?= e(t('net.retry')) ?>" data-retrying="<?= e(t('net.retrying')) ?>" data-back-online="<?= e(t('net.back_online')) ?>"></p>
        <?php if (!empty($flash)): ?>
            <div class="flash flash-<?= e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>" tabindex="-1">
                <strong><?= e(t($flash['type'] === 'success' ? 'flash.success' : 'flash.error')) ?></strong> <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>
</body>
</html>
