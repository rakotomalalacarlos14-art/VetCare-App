<?php
// Tests des formulaires (étape 4 du niveau 2).
//
// Lancement (depuis le dossier flightphp-2, base déjà créée) :
//   php tests/formulaires_test.php
//
// Le script démarre son propre serveur de test, envoie chaque formulaire avec une erreur
// et vérifie la réponse. Il ne laisse aucune donnée dans la base (rien n'est enregistré
// puisque chaque envoi contient une erreur).

declare(strict_types=1);

const PORT = 8098;
const BASE = 'http://127.0.0.1:' . PORT;

// ------------------------------------------------------------------
// Petit client HTTP avec cookie de session (sans dépendance)
// ------------------------------------------------------------------
$cookie = '';

function http(string $method, string $path, array $form = []): array
{
    global $cookie;
    $context = stream_context_create(['http' => [
        'method'          => $method,
        'header'          => "Content-Type: application/x-www-form-urlencoded\r\nCookie: $cookie\r\n",
        'content'         => http_build_query($form),
        'follow_location' => 0,
        'ignore_errors'   => true,
    ]]);
    $body = (string) file_get_contents(BASE . $path, false, $context);
    $headers = $http_response_header ?? [];
    foreach ($headers as $h) {
        if (preg_match('/^Set-Cookie:\s*([^;]+)/i', $h, $m)) {
            $cookie = $m[1];
        }
    }
    preg_match('/\s(\d{3})\s/', $headers[0] ?? '', $m);
    return [(int) ($m[1] ?? 0), $body];
}

function csrf(string $path): string
{
    [, $body] = http('GET', $path);
    preg_match('/name="csrf_token" value="([^"]+)"/', $body, $m);
    return $m[1] ?? '';
}

function login(string $email): void
{
    http('POST', '/connexion', ['csrf_token' => csrf('/connexion'), 'email' => $email, 'password' => 'password']);
}

function logout(): void
{
    http('POST', '/deconnexion', ['csrf_token' => csrf('/profil')]);
}

/** Valeur réaffichée d'un champ dans le HTML : texte, liste déroulante ou bouton radio coché. */
function shown(string $html, string $name): ?string
{
    $doc = new DOMDocument();
    @$doc->loadHTML('<?xml encoding="UTF-8">' . $html);
    $xpath = new DOMXPath($doc);
    foreach ($xpath->query("//main//*[@name='$name']") as $el) {
        if ($el->nodeName === 'select') {
            $opt = $xpath->query(".//option[@selected]", $el)->item(0);
            return $opt?->getAttribute('value');
        }
        if ($el->getAttribute('type') === 'radio') {
            if ($el->hasAttribute('checked')) {
                return $el->getAttribute('value');
            }
            continue;
        }
        return $el->getAttribute('value');
    }
    return null;
}

$ok = true;
function check(string $label, bool $condition): void
{
    global $ok;
    echo ($condition ? '[OK]     ' : '[ÉCHEC]  ') . $label . PHP_EOL;
    $ok = $ok && $condition;
}

/**
 * Envoie un formulaire contenant une erreur et vérifie :
 * code 422, valeurs saisies réaffichées, mots de passe jamais réaffichés.
 */
function checkKept(string $label, string $formPath, string $action, array $sent, array $passwords = []): void
{
    [$code, $html] = http('POST', $action, ['csrf_token' => csrf($formPath)] + $sent + $passwords);
    check("$label : formulaire réaffiché avec une erreur (422)", $code === 422);
    $lost = [];
    foreach ($sent as $name => $value) {
        if (shown($html, $name) !== (string) $value) {
            $lost[] = $name;
        }
    }
    if ($sent !== []) {
        check("$label : saisie conservée (" . implode(', ', array_keys($sent)) . ')' . ($lost ? ' — perdu : ' . implode(', ', $lost) : ''), $lost === []);
    }
    foreach ($passwords as $name => $value) {
        check("$label : « $name » non réaffiché", shown($html, $name) === '' && !str_contains($html, (string) $value));
    }
}

// ------------------------------------------------------------------
// Serveur de test
// ------------------------------------------------------------------
$server = proc_open(
    [PHP_BINARY, '-S', '127.0.0.1:' . PORT, '-t', __DIR__ . '/../public'],
    [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
    $pipes
);
usleep(500000);

try {
    echo "--- Saisie conservée après une erreur ---\n";

    // Visiteur
    checkKept('Inscription', '/inscription', '/inscription',
        ['name' => 'Lova Test', 'email' => 'lova.test@example.com'],
        ['password' => 'court', 'password_confirm' => 'court']);

    [$code, $html] = http('POST', '/connexion', ['csrf_token' => csrf('/connexion'), 'email' => 'inconnu@example.com', 'password' => 'secret-123']);
    check('Connexion : refusée (401)', $code === 401);
    check('Connexion : e-mail conservé', shown($html, 'email') === 'inconnu@example.com');
    check('Connexion : mot de passe non réaffiché', !str_contains($html, 'secret-123'));

    // Gestionnaire (peut tout modifier)
    login('gestionnaire@example.com');

    checkKept('Client (nouveau)', '/clients/nouveau', '/clients',
        ['first_name' => 'Hery', 'last_name' => '', 'email' => 'hery@example.com', 'phone' => '034 11 222 33', 'address' => 'Lot II A 12']);
    checkKept('Client (modifier)', '/clients/1/modifier', '/clients/1',
        ['first_name' => 'Marie-Claire', 'last_name' => 'Rabe', 'email' => 'pas-un-email', 'phone' => '0340000001', 'address' => 'Tana']);
    checkKept('Produit (nouveau)', '/produits/nouveau', '/produits',
        ['name' => 'Pipette', 'category_id' => '4', 'kind' => 'prestation', 'price' => '12,5']);
    checkKept('Produit (modifier)', '/produits/2/modifier', '/produits/2',
        ['name' => 'Croquettes chat', 'category_id' => '2', 'kind' => 'produit', 'price' => '21000', 'stock' => '-3']);
    checkKept('Profil', '/profil', '/profil',
        ['name' => 'Nouveau Nom', 'email' => 'admin@example.com']);
    checkKept('Mot de passe', '/profil', '/profil/mot-de-passe', [],
        ['current_password' => 'ancien-faux', 'new_password' => 'nouveau-123', 'new_password_confirm' => 'nouveau-123']);

    logout();
} finally {
    proc_terminate($server);
}

echo PHP_EOL . ($ok ? 'RÉSULTAT : tous les tests des formulaires sont réussis.' : 'RÉSULTAT : au moins un test a échoué.') . PHP_EOL;
exit($ok ? 0 : 1);
