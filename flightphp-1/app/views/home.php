<h1>Bienvenue sur VetCare</h1>
<p>Gestion de la clinique vétérinaire : clients, animaux, produits et commandes.</p>
<?php if (current_user() === null): ?>
    <p>
        <a class="btn" href="/connexion">Se connecter</a>
        <a href="/inscription">Créer un compte</a>
    </p>
<?php else: ?>
    <p><a class="btn" href="/clients">Voir les clients</a></p>
<?php endif; ?>
