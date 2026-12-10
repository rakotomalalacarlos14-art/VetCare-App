<?php
/** Accès refusé. Variable : $message. */
?>
<h1>⛔ <?= e($title ?? 'Accès refusé') ?></h1>
<p><?= e($message ?? "Vous n'avez pas le droit d'accéder à cette page.") ?></p>
<p>
    <a class="btn" href="/clients">Retour à la liste des clients</a>
    <a href="/">Retour à l'accueil</a>
</p>
