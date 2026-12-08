<?php
// Point d'entrée unique : toutes les requêtes du navigateur arrivent ici.

// Charge automatiquement les classes installées par Composer (dont Flight).
require __DIR__ . '/../vendor/autoload.php';

// Route GET / : affiche un premier message.
Flight::route('GET /', function () {
    echo 'Hello VetCare !';
});

// Route avec paramètre : /hello/Rex affiche « Hello Rex ! ».
Flight::route('GET /hello/@name', function (string $name) {
    echo 'Hello ' . htmlspecialchars($name) . ' !';
});

// Adresse inexistante : page 404 personnalisée.
Flight::map('notFound', function () {
    Flight::halt(404, 'Page introuvable');
});

// Lance Flight : il compare l'adresse demandée aux routes et exécute la bonne.
Flight::start();
