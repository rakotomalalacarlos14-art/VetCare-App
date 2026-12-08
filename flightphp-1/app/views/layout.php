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
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <header class="site-header">
        <a class="logo" href="/">VetCare</a>
        <nav>
            <a href="/">Accueil</a>
            <a href="/clients">Clients</a>
        </nav>
    </header>

    <main class="container">
        <?php if (!empty($flash)): ?>
            <div class="flash flash-<?= e($flash['type']) ?>" role="status">
                <?= $flash['type'] === 'success' ? '✔' : '✖' ?> <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?= $content ?>
    </main>
</body>
</html>
