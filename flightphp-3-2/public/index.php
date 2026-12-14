<?php
// Point d'entrée unique : toutes les requêtes du navigateur arrivent ici.

declare(strict_types=1);

// Les diagnostics restent dans les journaux du serveur, pas dans les pages HTML.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../app/helpers.php';
require_once __DIR__ . '/../app/models/AuditLogModel.php';
require __DIR__ . '/../app/models/ClientModel.php';
require __DIR__ . '/../app/models/UserModel.php';
require __DIR__ . '/../app/models/ProductModel.php';
require __DIR__ . '/../app/models/OrderModel.php';
require __DIR__ . '/../app/models/DeletionModel.php';
require __DIR__ . '/../app/models/DashboardModel.php';
require __DIR__ . '/../app/models/PasswordResetModel.php';
require __DIR__ . '/../app/models/EmailVerificationModel.php';
require __DIR__ . '/../app/models/UserPreferenceModel.php';
require __DIR__ . '/../app/controllers/ClientController.php';
require __DIR__ . '/../app/controllers/AuthController.php';
require __DIR__ . '/../app/controllers/ProductController.php';
require __DIR__ . '/../app/controllers/ProfileController.php';
require __DIR__ . '/../app/controllers/OrderController.php';
require __DIR__ . '/../app/controllers/DeletionController.php';
require __DIR__ . '/../app/controllers/DashboardController.php';
require __DIR__ . '/../app/controllers/AuditLogController.php';

// Session : garde l'utilisateur connecté et les messages de succès/erreur.
// Cookie inaccessible au JavaScript (HttpOnly) et non envoyé depuis un autre site (SameSite=Lax).
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// Les vues (pages HTML) sont dans app/views.
Flight::set('flight.views.path', __DIR__ . '/../app/views');
Flight::set('flight.debug', false);
Flight::map('error', function (Throwable $error): void {
    error_log((string) $error);
    if (ob_get_level() > 0) ob_clean();
    // Cette page reste disponible même si la base ou la mise en page habituelle échoue.
    Flight::response()->cache(0)->clearBody()->status(500)
        ->write(file_get_contents(__DIR__ . '/../app/views/errors/500.php'))->send();
});

// Adresse publique de l'application, utilisée dans les liens envoyés par e-mail.
// Elle est fixée ici, et non lue dans l'en-tête Host de la requête, qu'un attaquant peut falsifier.
Flight::set('app.url', getenv('APP_URL') ?: 'http://localhost:8000');
// Envoi d'e-mails simulé : chaque message est ajouté à ce fichier au lieu d'être envoyé.
Flight::set('mail.log', getenv('VETCARE_MAIL_LOG') ?: __DIR__ . '/../storage/mails.log');

// Connexion à la base, partagée par toute l'application : Flight::db().
// Elle n'est ouverte qu'au premier appel, puis réutilisée (static).
Flight::map('db', function (): PDO {
    static $pdo = null;
    return $pdo ??= require __DIR__ . '/../database/connection.php';
});

// Formulaires envoyés en arrière-plan par public/js/app.js (en-tête X-Background-Submit).
// Une redirection 303 serait suivie par fetch lui-même : la page suivante serait chargée en
// arrière-plan et son message « ✔ … » consommé là. On renvoie donc seulement l'adresse
// (en-tête X-Redirect-To) ; le navigateur l'ouvre ensuite normalement.
Flight::map('redirect', function (string $url, int $code = 303): void {
    if (($_SERVER['HTTP_X_BACKGROUND_SUBMIT'] ?? '') !== '1') {
        Flight::app()->_redirect($url, $code);
        return;
    }
    Flight::response()->clearBody()->status(204)
        ->header('X-Redirect-To', $url)
        ->header('Cache-Control', 'no-store')
        ->send();
});

// Page d'accueil.
Flight::route('GET /', function () {
    render('home', ['title' => t('nav.home')]);
});

// ---------------------------------------------------------------
// Authentification
// guest_only : réservé aux visiteurs (un connecté est renvoyé vers /clients).
// ---------------------------------------------------------------
$auth = new AuthController();

Flight::route('GET /connexion', guest_only([$auth, 'showLogin']));
Flight::route('POST /connexion', guest_only([$auth, 'login']));
Flight::route('GET /mot-de-passe-oublie', guest_only([$auth, 'showForgot']));
Flight::route('POST /mot-de-passe-oublie', guest_only([$auth, 'sendForgot']));
Flight::route('GET /reinitialiser-mot-de-passe', guest_only([$auth, 'showReset']));
Flight::route('POST /reinitialiser-mot-de-passe', guest_only([$auth, 'reset']));
Flight::route('GET /inscription', guest_only([$auth, 'showRegister']));
Flight::route('POST /inscription', guest_only([$auth, 'register']));
Flight::route('POST /deconnexion', allow('utilisateur', [$auth, 'logout'], false));
// Compte dont l'adresse n'est pas encore confirmée : page d'attente et renvoi du lien.
Flight::route('GET /verification-email', allow('utilisateur', [$auth, 'showVerificationNeeded'], false));
Flight::route('POST /verification-email/renvoyer', allow('utilisateur', [$auth, 'resendVerification'], false));
// Lien reçu par e-mail : ouvert connecté ou non.
Flight::route('GET /verifier-email', [$auth, 'verifyEmail']);

// ---------------------------------------------------------------
// Tableau de bord : chiffres clés (lecture seule), réservés au gestionnaire et à l'administrateur.
// ---------------------------------------------------------------
Flight::route('GET /tableau-de-bord', allow('gestionnaire', [new DashboardController(), 'index']));

// ---------------------------------------------------------------
// Profil : chaque connecté modifie uniquement SON compte (id lu dans la session).
// ---------------------------------------------------------------
$profile = new ProfileController();

Flight::route('GET /profil', allow('utilisateur', [$profile, 'show'], false));
Flight::route('POST /profil', allow('utilisateur', [$profile, 'update'], false));
Flight::route('POST /profil/mot-de-passe', allow('utilisateur', [$profile, 'updatePassword'], false));
Flight::route('GET /profil/preferences', allow('utilisateur', [$profile, 'showPreferences'], false));
Flight::route('POST /profil/preferences', allow('utilisateur', [$profile, 'updatePreferences'], false));

// ---------------------------------------------------------------
// Clients
// allow('rôle', ...) : le droit est vérifié côté serveur sur CHAQUE route
// (voir le tableau des droits). @id:[0-9]+ : l'identifiant doit être un nombre.
// ---------------------------------------------------------------
$clients = new ClientController();

// Lecture : utilisateur et plus
Flight::route('GET /clients', allow('utilisateur', [$clients, 'index']));
Flight::route('GET /clients/@id:[0-9]+', allow('utilisateur', [$clients, 'show']));

// Création et modification : utilisateur et plus
Flight::route('GET /clients/nouveau', allow('utilisateur', [$clients, 'create']));
Flight::route('POST /clients', allow('utilisateur', [$clients, 'store']));
Flight::route('GET /clients/@id:[0-9]+/modifier', allow('utilisateur', [$clients, 'edit']));
Flight::route('POST /clients/@id:[0-9]+', allow('utilisateur', [$clients, 'update']));

// ---------------------------------------------------------------
// Produits et prestations
// Lecture : utilisateur et plus. Création et modification : gestionnaire et plus.
// ---------------------------------------------------------------
$products = new ProductController();

Flight::route('GET /produits', allow('utilisateur', [$products, 'index']));
Flight::route('GET /produits/@id:[0-9]+', allow('utilisateur', [$products, 'show']));

Flight::route('GET /produits/nouveau', allow('gestionnaire', [$products, 'create']));
Flight::route('POST /produits', allow('gestionnaire', [$products, 'store']));
Flight::route('GET /produits/@id:[0-9]+/modifier', allow('gestionnaire', [$products, 'edit']));
Flight::route('POST /produits/@id:[0-9]+', allow('gestionnaire', [$products, 'update']));

// Commandes : lecture, brouillons et changements de statut.
// Le contrôleur et le modèle vérifient aussi l'auteur et le statut de la commande.
$orders = new OrderController();
Flight::route('GET /commandes', allow('utilisateur', [$orders, 'index']));
Flight::route('GET /commandes/@id:[0-9]+', allow('utilisateur', [$orders, 'show']));
Flight::route('GET /commandes/nouveau', allow('utilisateur', [$orders, 'create']));
Flight::route('POST /commandes', allow('utilisateur', [$orders, 'store']));
Flight::route('GET /commandes/@id:[0-9]+/modifier', allow('utilisateur', [$orders, 'edit']));
Flight::route('POST /commandes/@id:[0-9]+', allow('utilisateur', [$orders, 'update']));
Flight::route('POST /commandes/@id:[0-9]+/statut', allow('utilisateur', [$orders, 'status']));

// Suppression logique commune aux clients, produits et commandes.
$deletions = new DeletionController();
foreach (array_keys(DeletionModel::TYPES) as $type) {
    Flight::route('GET /' . $type . '/@id:[0-9]+/supprimer', allow('gestionnaire', function ($id) use ($deletions, $type) {
        $deletions->confirmArchive($type, $id);
    }));
    Flight::route('POST /' . $type . '/@id:[0-9]+/supprimer', allow('gestionnaire', function ($id) use ($deletions, $type) {
        $deletions->archive($type, $id);
    }));
}

// Journal en lecture seule : administrateur uniquement.
Flight::route('GET /admin/journal', allow('administrateur', [new AuditLogController(), 'index']));

// Consultation de la corbeille : administrateur uniquement.
Flight::route('GET /corbeille', allow('administrateur', [$deletions, 'trash']));
Flight::route('GET /corbeille/@type/@id:[0-9]+/restaurer', allow('administrateur', [$deletions, 'confirmRestore']));
Flight::route('POST /corbeille/@type/@id:[0-9]+/restaurer', allow('administrateur', [$deletions, 'restore']));
Flight::route('GET /corbeille/@type/@id:[0-9]+/supprimer', allow('administrateur', [$deletions, 'confirmPurge']));
Flight::route('POST /corbeille/@type/@id:[0-9]+/supprimer', allow('administrateur', [$deletions, 'purge']));

// Adresse inexistante ou identifiant introuvable : page 404.
// halt() remplace tout ce qui a déjà été préparé par cette page, envoie le code 404 et s'arrête.
Flight::map('notFound', function () {
    Flight::halt(404, page('errors/404', ['title' => 'Page introuvable']));
});

Flight::start();
