<?php
// Tests des formulaires (étape 4 du niveau 2).
//
// Lancement (depuis le dossier flightphp-3-1, base déjà créée) :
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
$lastHeaders = [];

function http(string $method, string $path, array $form = []): array
{
    global $cookie, $lastHeaders;
    $context = stream_context_create(['http' => [
        'method'          => $method,
        'header'          => "Content-Type: application/x-www-form-urlencoded\r\nCookie: $cookie\r\n",
        'content'         => http_build_query($form),
        'follow_location' => 0,
        'ignore_errors'   => true,
    ]]);
    $body = (string) file_get_contents(BASE . $path, false, $context);
    $headers = $http_response_header ?? [];
    $lastHeaders = $headers;
    foreach ($headers as $h) {
        if (preg_match('/^Set-Cookie:\s*([^;]+)/i', $h, $m)) {
            $cookie = $m[1];
        }
    }
    // Saisie refusée : le serveur redirige vers le formulaire (?saisie=…), qui affiche les erreurs.
    // On suit cette redirection comme le fait le navigateur.
    if ($method === 'POST' && str_contains(location(), '?saisie=')) {
        return http('GET', location());
    }
    preg_match('/\s(\d{3})\s/', $headers[0] ?? '', $m);
    return [(int) ($m[1] ?? 0), $body];
}

function csrf(string $path): string
{
    return tokens($path)[0];
}

/** Jeton CSRF et jeton à usage unique (form_token) d'un formulaire. */
function tokens(string $path): array
{
    [, $body] = http('GET', $path);
    preg_match('/name="csrf_token" value="([^"]+)"/', $body, $csrf);
    preg_match('/name="form_token" value="([^"]+)"/', $body, $form);
    return [$csrf[1] ?? '', $form[1] ?? ''];
}

/** Adresse de redirection de la dernière réponse. */
function location(): string
{
    global $lastHeaders;
    foreach ($lastHeaders as $h) {
        if (preg_match('/^Location:\s*(\S+)/i', $h, $m)) {
            return $m[1];
        }
    }
    return '';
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

/** Attributs de validation du navigateur pour un champ : required, minlength, maxlength, type. */
function browserRules(string $html, string $name): array
{
    $doc = new DOMDocument();
    @$doc->loadHTML('<?xml encoding="UTF-8">' . $html);
    $el = (new DOMXPath($doc))->query("//main//*[@name='$name']")->item(0);
    if ($el === null) {
        return [];
    }
    return [
        'required'  => $el->hasAttribute('required'),
        'minlength' => $el->hasAttribute('minlength') ? (int) $el->getAttribute('minlength') : null,
        'maxlength' => $el->hasAttribute('maxlength') ? (int) $el->getAttribute('maxlength') : null,
        'type'      => $el->getAttribute('type'),
    ];
}

/**
 * Pour chaque champ : lit ce que le NAVIGATEUR exige (required, minlength, maxlength, type email),
 * puis envoie directement au SERVEUR une valeur qui viole cette règle (comme avec curl).
 * Le serveur doit refuser (422) avec une erreur sur ce champ : il est au moins aussi strict.
 * $valid : données valides de base ; $twins : champs à remplir avec la même valeur (confirmation).
 */
function checkServerStrict(string $label, string $formPath, string $action, array $valid, array $fields, array $twins = []): void
{
    [$csrf, $formToken] = tokens($formPath);
    [, $page] = http('GET', $formPath);
    foreach ($fields as $field) {
        $rules = browserRules($page, $field);
        $bad = [];
        if ($rules['required'] ?? false) {
            $bad['vide (required)'] = '';
        }
        if (($rules['maxlength'] ?? null) !== null) {
            $max = $rules['maxlength'];
            $bad["trop long (maxlength $max)"] = $rules['type'] === 'email'
                ? str_repeat('a', $max - 11) . '@example.com'
                : str_repeat('7', $max + 1);
        }
        if (($rules['minlength'] ?? null) !== null) {
            $bad["trop court (minlength {$rules['minlength']})"] = str_repeat('b', $rules['minlength'] - 1);
        }
        if (($rules['type'] ?? '') === 'email') {
            $bad['e-mail invalide (type=email)'] = 'pas-un-email';
        }
        if ($bad === []) {
            check("$label / $field : aucune règle côté navigateur à comparer", true);
            continue;
        }
        foreach ($bad as $what => $value) {
            $data = [$field => $value] + $valid;
            if (isset($twins[$field])) {
                $data[$twins[$field]] = $value;
            }
            [$code, $html] = http('POST', $action, ['csrf_token' => $csrf, 'form_token' => $formToken] + $data);
            check("$label / $field $what : refusé par le serveur", $code === 422 && str_contains($html, 'id="error-' . $field . '"'));
        }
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

    echo "\n--- Validation serveur au moins aussi stricte que le navigateur ---\n";
    checkServerStrict('Client', '/clients/nouveau', '/clients',
        ['first_name' => 'Test', 'last_name' => 'Valide', 'email' => '', 'phone' => '', 'address' => ''],
        ['first_name', 'last_name', 'email', 'phone', 'address']);
    checkServerStrict('Produit', '/produits/nouveau', '/produits',
        ['name' => 'Test', 'category_id' => '1', 'kind' => 'prestation', 'price' => '100'],
        ['name', 'category_id', 'price']);
    checkServerStrict('Profil', '/profil', '/profil',
        ['name' => 'Gestionnaire Démo', 'email' => 'gestionnaire@example.com'],
        ['name', 'email']);
    checkServerStrict('Mot de passe', '/profil', '/profil/mot-de-passe',
        ['current_password' => 'password', 'new_password' => 'nouveau-123', 'new_password_confirm' => 'nouveau-123'],
        ['new_password'], ['new_password' => 'new_password_confirm']);

    echo "\n--- Double envoi (jeton à usage unique côté serveur) ---\n";
    $pdo = require __DIR__ . '/../database/connection.php';
    $name = 'Doublon-' . bin2hex(random_bytes(3));

    [$csrf, $formToken] = tokens('/clients/nouveau');
    check('Formulaire « nouveau client » : jeton à usage unique présent', strlen($formToken) === 32);
    $sent = ['csrf_token' => $csrf, 'form_token' => $formToken, 'first_name' => 'Test', 'last_name' => $name];
    [$code1] = http('POST', '/clients', $sent);
    $first = location();
    [$code2] = http('POST', '/clients', $sent); // même formulaire renvoyé (double clic, F5…)
    $second = location();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM clients WHERE last_name = :n');
    $stmt->execute([':n' => $name]);
    check('Deux envois du même formulaire : un seul client créé', (int) $stmt->fetchColumn() === 1);
    check('Le 2e envoi renvoie vers le client déjà créé', $code1 === 303 && $code2 === 303 && $first !== '' && $first === $second);

    [$code, $html] = http('POST', '/clients', ['csrf_token' => $csrf, 'form_token' => 'invente', 'first_name' => 'Test', 'last_name' => $name . '-x']);
    $stmt->execute([':n' => $name . '-x']);
    check('Jeton inconnu : rien créé, formulaire réaffiché (422) avec un message', $code === 422 && str_contains($html, 'Ce formulaire a expiré') && (int) $stmt->fetchColumn() === 0);

    // Nettoyage : le client de test est supprimé.
    $pdo->prepare('DELETE FROM clients WHERE last_name = :n')->execute([':n' => $name]);

    logout();

    echo "\n--- Validation serveur (inscription, en visiteur) ---\n";
    checkServerStrict('Inscription', '/inscription', '/inscription',
        ['name' => 'Test', 'email' => 'test.inscription@example.com', 'password' => 'motdepasse1', 'password_confirm' => 'motdepasse1'],
        ['name', 'email', 'password'], ['password' => 'password_confirm']);
} finally {
    proc_terminate($server);
}

echo PHP_EOL . ($ok ? 'RÉSULTAT : tous les tests des formulaires sont réussis.' : 'RÉSULTAT : au moins un test a échoué.') . PHP_EOL;
exit($ok ? 0 : 1);
