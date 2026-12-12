<?php

/** php tests/form-history.php — état d'erreur en session, sans base ni serveur. */
declare(strict_types=1);
// Double du transport HTTP uniquement : les helpers de production sont chargés ci-dessous.
class HistoryResponse
{
    public int $code = 200;
    public function status(int $code): void { $this->code = $code; }
}
class Flight
{
    public static array $query = [];
    public static array $redirect = [];
    public static HistoryResponse $response;
    public static function request(): object { return (object) ['query' => self::$query]; }
    public static function response(): HistoryResponse { return self::$response; }
    public static function redirect(string $path, int $code): void { self::$redirect = [$path, $code]; }
}
require __DIR__ . '/../app/helpers.php';
$checks = 0;
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++;
}
$_SESSION = [];
Flight::$response = new HistoryResponse();
check(form_error_state('/clients/nouveau') === null, 'Aucun état par défaut');
form_error_redirect('/clients/nouveau', ['first_name' => 'Nom & Prénom', 'email' => 'invalide'], ['email' => 'E-mail invalide']);
[$url, $code] = Flight::$redirect;
check($code === 303, 'Erreur redirigée par 303');
check(str_starts_with($url, '/clients/nouveau?saisie='), 'Adresse GET du formulaire');
check(!str_contains($url, 'Prénom') && !str_contains($url, 'invalide'), 'Aucune saisie dans l’adresse');
parse_str(parse_url($url, PHP_URL_QUERY), Flight::$query);
$state = form_error_state('/clients/nouveau');
check($state['data']['first_name'] === 'Nom & Prénom', 'Saisie conservée');
check($state['errors']['email'] === 'E-mail invalide', 'Erreur conservée');
check(Flight::$response->code === 422, 'Code de validation au GET');
check(form_error_state('/clients/nouveau') === $state, 'Rafraîchir conserve la saisie et les erreurs');
check(form_error_state('/produits/nouveau') === null, 'État non réutilisable pour un autre formulaire');
$session = $_SESSION;
$_SESSION = [];
check(form_error_state('/clients/nouveau') === null, 'Jeton inutilisable dans une autre session');
$_SESSION = $session;
Flight::$query = ['saisie' => ['invalide']];
check(form_error_state('/clients/nouveau') === null, 'Jeton mal formé ignoré');
Flight::$query = ['saisie' => 'inexistant'];
check(form_error_state('/clients/nouveau') === null, 'Jeton inconnu ignoré');
form_error_redirect('/connexion', ['email' => 'test@example.com'], ['login' => 'Identifiants incorrects'], 401);
parse_str(parse_url(Flight::$redirect[0], PHP_URL_QUERY), Flight::$query);
check(form_error_state('/connexion')['status'] === 401, 'Échec de connexion conserve son statut');
forget_form_errors('/clients/nouveau');
check(form_error_state('/connexion') !== null, 'Nettoyage ciblé préserve les autres formulaires');
parse_str(parse_url($url, PHP_URL_QUERY), Flight::$query);
check(form_error_state('/clients/nouveau') === null, 'Après succès, ancien lien sans erreurs');
for ($i = 0; $i < 15; $i++) form_error_redirect('/clients/nouveau', ['first_name' => (string) $i], ['email' => 'Erreur']);
check(count($_SESSION['form_errors']) === 10, 'Mémoire de session bornée à dix erreurs');
parse_str(parse_url(Flight::$redirect[0], PHP_URL_QUERY), Flight::$query);
check(form_error_state('/clients/nouveau')['data']['first_name'] === '14', 'État le plus récent conservé');
forget_form_errors('/clients/nouveau');
check($_SESSION['form_errors'] === [], 'Nettoyage après succès');
echo "$checks contrôles réussis.\n";
