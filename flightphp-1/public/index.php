<?php
// Point d'entrée unique : toutes les requêtes du navigateur arrivent ici.

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/helpers.php';
require __DIR__ . '/../app/models/ClientModel.php';
require __DIR__ . '/../app/controllers/ClientController.php';

// Session : nécessaire pour les messages de succès/erreur (et plus tard la connexion).
session_start();

// Les vues (pages HTML) sont dans app/views.
Flight::set('flight.views.path', __DIR__ . '/../app/views');

// Connexion à la base, partagée par toute l'application : Flight::db().
// Elle n'est ouverte qu'au premier appel, puis réutilisée (static).
Flight::map('db', function (): PDO {
    static $pdo = null;
    return $pdo ??= require __DIR__ . '/../database/connection.php';
});

// Page d'accueil.
Flight::route('GET /', function () {
    render('home', ['title' => 'Accueil']);
});

// ---------------------------------------------------------------
// Clients
// @id:[0-9]+ : l'identifiant doit être un nombre, sinon page 404.
// ---------------------------------------------------------------
$clients = new ClientController();

// Lecture (membre 1)
Flight::route('GET /clients', [$clients, 'index']);
Flight::route('GET /clients/@id:[0-9]+', [$clients, 'show']);

// Écriture (membre 2)
Flight::route('GET /clients/nouveau', [$clients, 'create']);
Flight::route('POST /clients', [$clients, 'store']);
Flight::route('GET /clients/@id:[0-9]+/modifier', [$clients, 'edit']);
Flight::route('POST /clients/@id:[0-9]+', [$clients, 'update']);
Flight::route('GET /clients/@id:[0-9]+/supprimer', [$clients, 'confirmDelete']);
Flight::route('POST /clients/@id:[0-9]+/supprimer', [$clients, 'delete']);

// Adresse inexistante ou identifiant introuvable : page 404.
// halt() remplace tout ce qui a déjà été préparé par cette page, envoie le code 404 et s'arrête.
Flight::map('notFound', function () {
    Flight::halt(404, page('errors/404', ['title' => 'Page introuvable']));
});

Flight::start();
