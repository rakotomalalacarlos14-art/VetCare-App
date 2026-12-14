<?php
/**
 * php tests/droits-routes.php — droits vérifiés côté serveur sur CHAQUE route de l'application.
 *
 * 1. La liste des routes est lue dans le routeur de Flight (public/index.php chargé sans démarrer) :
 *    une route ajoutée sans être décrite dans le tableau $expected ci-dessous fait échouer le test.
 * 2. Chaque route (GET et POST) est appelée avec cinq profils : visiteur, compte pas encore vérifié,
 *    utilisateur, gestionnaire, administrateur. Les POST portent un vrai jeton CSRF : un refus vient
 *    donc bien des droits, pas du jeton.
 *
 * Base temporaire (schema.sql + seed.sql) et serveur de test (port 8090) : la vraie base n'est pas touchée.
 */
declare(strict_types=1);

const PORT = 8090;
const BASE = 'http://127.0.0.1:' . PORT;

$checks = 0;
function check(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) throw new RuntimeException('ÉCHEC : ' . $label);
    $checks++;
}

// Accès attendu pour chaque route :
//   tous           : ouvert à tout le monde
//   visiteur       : visiteur seulement (un connecté est renvoyé vers /clients)
//   compte         : tout compte connecté, même si son adresse n'est pas encore vérifiée
//   utilisateur, gestionnaire, administrateur : rôle minimum, adresse vérifiée
$expected = [
    'GET /'                                      => 'tous',
    'GET /verifier-email'                        => 'tous',
    'GET /connexion'                             => 'visiteur',
    'POST /connexion'                            => 'visiteur',
    'GET /mot-de-passe-oublie'                   => 'visiteur',
    'POST /mot-de-passe-oublie'                  => 'visiteur',
    'GET /reinitialiser-mot-de-passe'            => 'visiteur',
    'POST /reinitialiser-mot-de-passe'           => 'visiteur',
    'GET /inscription'                           => 'visiteur',
    'POST /inscription'                          => 'visiteur',
    'POST /deconnexion'                          => 'compte',
    'GET /verification-email'                    => 'compte',
    'POST /verification-email/renvoyer'          => 'compte',
    'GET /profil'                                => 'compte',
    'POST /profil'                               => 'compte',
    'POST /profil/mot-de-passe'                  => 'compte',
    'GET /profil/preferences'                    => 'compte',
    'POST /profil/preferences'                   => 'compte',
    'GET /clients'                               => 'utilisateur',
    'GET /clients/@id:[0-9]+'                    => 'utilisateur',
    'GET /clients/nouveau'                       => 'utilisateur',
    'POST /clients'                              => 'utilisateur',
    'GET /clients/@id:[0-9]+/modifier'           => 'utilisateur',
    'POST /clients/@id:[0-9]+'                   => 'utilisateur',
    'GET /produits'                              => 'utilisateur',
    'GET /produits/@id:[0-9]+'                   => 'utilisateur',
    'GET /produits/nouveau'                      => 'gestionnaire',
    'POST /produits'                             => 'gestionnaire',
    'GET /produits/@id:[0-9]+/modifier'          => 'gestionnaire',
    'POST /produits/@id:[0-9]+'                  => 'gestionnaire',
    'GET /commandes'                             => 'utilisateur',
    'GET /commandes/@id:[0-9]+'                  => 'utilisateur',
    'GET /commandes/nouveau'                     => 'utilisateur',
    'POST /commandes'                            => 'utilisateur',
    'GET /commandes/@id:[0-9]+/modifier'         => 'utilisateur',
    'POST /commandes/@id:[0-9]+'                 => 'utilisateur',
    'POST /commandes/@id:[0-9]+/statut'          => 'utilisateur',
    'GET /tableau-de-bord'                       => 'gestionnaire',
    'GET /clients/@id:[0-9]+/supprimer'          => 'gestionnaire',
    'POST /clients/@id:[0-9]+/supprimer'         => 'gestionnaire',
    'GET /produits/@id:[0-9]+/supprimer'         => 'gestionnaire',
    'POST /produits/@id:[0-9]+/supprimer'        => 'gestionnaire',
    'GET /commandes/@id:[0-9]+/supprimer'        => 'gestionnaire',
    'POST /commandes/@id:[0-9]+/supprimer'       => 'gestionnaire',
    'GET /admin/journal'                         => 'administrateur',
    'GET /corbeille'                             => 'administrateur',
    'GET /corbeille/@type/@id:[0-9]+/restaurer'  => 'administrateur',
    'POST /corbeille/@type/@id:[0-9]+/restaurer' => 'administrateur',
    'GET /corbeille/@type/@id:[0-9]+/supprimer'  => 'administrateur',
    'POST /corbeille/@type/@id:[0-9]+/supprimer' => 'administrateur',
];

// --- 1. Routes réellement déclarées dans public/index.php ------------------------------
$code = 'require $argv[1] . "/vendor/autoload.php"; Flight::map("start", function () {});'
    . 'require $argv[1] . "/public/index.php";'
    . 'foreach (Flight::router()->getRoutes() as $r) foreach ($r->methods as $m) if ($m === "GET" || $m === "POST") echo "$m $r->pattern\n";';
$declared = array_values(array_unique(array_filter(explode("\n",
    (string) shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code) . ' ' . escapeshellarg(dirname(__DIR__)) . ' 2>/dev/null')))));
check(count($declared) >= 40, 'routes lues dans le routeur de Flight (' . count($declared) . ')');
$missing = array_diff($declared, array_keys($expected));
check($missing === [], 'chaque route déclarée a un droit attendu dans ce test ; manquantes : ' . implode(', ', $missing));
$extra = array_diff(array_keys($expected), $declared);
check($extra === [], 'le tableau ne décrit pas de route inexistante : ' . implode(', ', $extra));

// --- 2. Base temporaire avec des éléments réservés aux essais ---------------------------
$tmp = sys_get_temp_dir() . '/vetcare-droits-' . bin2hex(random_bytes(4));
mkdir($tmp);
$dbPath = "$tmp/test.sqlite";
$db = new PDO('sqlite:' . $dbPath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
$db->exec("INSERT INTO clients (id, first_name, last_name) VALUES (90, 'Essai', 'Droits')");
$db->exec("INSERT INTO clients (id, first_name, last_name, deleted_at) VALUES (91, 'Essai', 'Corbeille', '2026-12-01 00:00:00')");
$db->exec("INSERT INTO products (id, category_id, name, kind, price, stock) VALUES (90, 1, 'Essai droits', 'produit', 1000, 3)");
$db->exec("INSERT INTO orders (id, client_id, user_id, status) VALUES (90, 90, 1, 'draft')");
$db->exec("INSERT INTO users (id, name, email, password_hash) VALUES (40, 'Non vérifié', 'nonverifie@example.com', "
    . $db->quote(password_hash('password', PASSWORD_DEFAULT)) . ')');

$server = proc_open(
    [PHP_BINARY, '-S', '127.0.0.1:' . PORT, '-t', __DIR__ . '/../public'],
    [1 => ['file', "$tmp/server.log", 'a'], 2 => ['file', "$tmp/server.log", 'a']],
    $pipes,
    null,
    ['VETCARE_DB' => $dbPath, 'VETCARE_MAIL_LOG' => "$tmp/mails.log"] + getenv()
);
for ($i = 0; $i < 50 && @fsockopen('127.0.0.1', PORT) === false; $i++) usleep(100000);

function http(array &$browser, string $method, string $path, array $form = []): array
{
    $cookie = implode('; ', array_map(fn ($k, $v) => "$k=$v", array_keys($browser), $browser));
    $context = stream_context_create(['http' => [
        'method' => $method, 'follow_location' => 0, 'ignore_errors' => true,
        'header' => "Content-Type: application/x-www-form-urlencoded\r\nCookie: $cookie\r\n",
        'content' => http_build_query($form),
    ]]);
    $body = (string) file_get_contents(BASE . $path, false, $context);
    $headers = $http_response_header ?? [];
    $location = '';
    foreach ($headers as $h) {
        if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $h, $m)) $browser[$m[1]] = $m[2];
        if (preg_match('/^Location:\s*(\S+)/i', $h, $m)) $location = (string) parse_url($m[1], PHP_URL_PATH);
    }
    preg_match('/\s(\d{3})\s/', $headers[0] ?? '', $m);
    return ['status' => (int) ($m[1] ?? 0), 'body' => $body, 'location' => $location];
}

function csrf(array &$browser, string $page): string
{
    preg_match('/name="csrf_token" value="([^"]+)"/', http($browser, 'GET', $page)['body'], $m);
    return $m[1] ?? '';
}

function login(string $email): array
{
    $browser = [];
    http($browser, 'POST', '/connexion', ['csrf_token' => csrf($browser, '/connexion'), 'email' => $email, 'password' => 'password']);
    return $browser;
}

/** Adresse concrète d'un motif de route : éléments réservés aux essais (n° 90, corbeille : n° 91). */
function concrete(string $pattern): string
{
    $path = str_replace('@type', 'clients', $pattern);
    $id = str_starts_with($pattern, '/corbeille') ? '91' : '90';
    return str_replace('@id:[0-9]+', $id, $path);
}

// Redirections faites par la page elle-même (pas par le garde) qui tombent sur une adresse de refus :
// un compte déjà vérifié est renvoyé vers les clients, une demande de lien revient sur la page de vérification,
// la déconnexion mène à la page de connexion, la suppression d'un client revient à la liste des clients.
const OWN_REDIRECTS = [
    'GET /verification-email'           => ['/clients'],
    'POST /verification-email/renvoyer' => ['/clients', '/verification-email'],
    'POST /deconnexion'                 => ['/connexion'],
    'POST /clients/@id:[0-9]+/supprimer' => ['/clients'],
];

/** Classe la réponse : refus du garde de la route, ou passage (la page peut ensuite répondre 200, 404, 422…). */
function verdict(array $r, string $route, string $path): string
{
    // Le garde des pages protégées laisse un message sur la page de connexion : c'est lui qui distingue
    // son refus d'une redirection normale vers /connexion (déconnexion, connexion ratée).
    if (!empty($r['guard_message'])) return 'connexion';
    // Formulaire incomplet renvoyé sur lui-même (ex. connexion ratée → /connexion) : la page a bien été atteinte.
    if ($r['status'] === 303 && ($r['location'] === $path || in_array($r['location'], OWN_REDIRECTS[$route] ?? [], true))) return 'passe';
    if ($r['status'] === 303 && $r['location'] === '/verification-email') return 'verification';
    if ($r['status'] === 303 && $r['location'] === '/clients') return 'deja-connecte';
    if ($r['status'] === 403 && str_contains($r['body'], 'Votre rôle ne vous permet pas')) return 'role';
    // Autre 403 : formulaire expiré (jeton CSRF) ou refus d'une deuxième protection dans le modèle.
    if ($r['status'] === 403) return 'autre-403';
    if ($r['status'] >= 500 || $r['status'] === 0) return 'erreur';
    return 'passe';
}

/** Ce que le garde doit répondre pour un profil et un accès attendu. */
function wanted(string $access, string $profile): string
{
    $rank = ['utilisateur' => 1, 'gestionnaire' => 2, 'administrateur' => 3];
    if ($access === 'tous') return 'passe';
    if ($access === 'visiteur') return $profile === 'visiteur' ? 'passe' : 'deja-connecte';
    if ($profile === 'visiteur') return 'connexion';
    if ($access === 'compte') return 'passe';
    if ($profile === 'non-verifie') return 'verification';
    return $rank[$profile] >= $rank[$access] ? 'passe' : 'role';
}

try {
    $profiles = [
        'visiteur'       => fn () => [],
        'non-verifie'    => fn () => login('nonverifie@example.com'),
        'utilisateur'    => fn () => login('utilisateur@example.com'),
        'gestionnaire'   => fn () => login('gestionnaire@example.com'),
        'administrateur' => fn () => login('admin@example.com'),
    ];
    // La déconnexion termine la session : elle est essayée en dernier pour chaque profil.
    $routes = array_merge(array_diff($declared, ['POST /deconnexion']), ['POST /deconnexion']);
    $table = [];
    foreach ($profiles as $profile => $open) {
        $browser = $open();
        $token = csrf($browser, $profile === 'visiteur' ? '/connexion' : '/profil');
        check($token !== '', "$profile : jeton CSRF obtenu");
        foreach ($routes as $route) {
            [$method, $pattern] = explode(' ', $route, 2);
            $path = concrete($pattern);
            $r = http($browser, $method, $path, $method === 'POST' ? ['csrf_token' => $token] : []);
            if ($r['status'] === 303 && $r['location'] === '/connexion') {
                $r['guard_message'] = str_contains(http($browser, 'GET', '/connexion')['body'], 'Veuillez vous connecter');
            }
            $got = verdict($r, $route, $path);
            $want = wanted($expected[$route], $profile);
            check($got === $want, "$profile, $route : attendu « $want », obtenu « $got » (HTTP {$r['status']} {$r['location']})");
            $table[$expected[$route]][$profile][$got] = ($table[$expected[$route]][$profile][$got] ?? 0) + 1;
        }
    }

    check(!preg_match('/Fatal|Warning|Notice|\[500\]/', (string) file_get_contents("$tmp/server.log")), 'aucune erreur PHP côté serveur');

    // str_pad compte les octets : on ajoute ceux des lettres accentuées pour garder les colonnes alignées.
    $pad = fn (string $text, int $width) => str_pad($text, $width + strlen($text) - preg_match_all('/./u', $text));
    // Résumé lisible : nombre de routes par accès attendu, et réponse obtenue pour chaque profil.
    echo $pad('Accès attendu', 20) . implode('', array_map(fn ($p) => $pad($p, 16), array_keys($profiles))) . "\n";
    foreach ($table as $access => $byProfile) {
        $line = $pad($access . ' (' . array_sum($byProfile['visiteur']) . ')', 20);
        foreach (array_keys($profiles) as $p) {
            $line .= $pad(implode('+', array_keys($byProfile[$p])), 16);
        }
        echo $line . "\n";
    }
    echo "$checks contrôles réussis : " . count($declared) . " routes × " . count($profiles) . " profils.\n";
} finally {
    proc_terminate($server);
    proc_close($server);
    array_map('unlink', glob("$tmp/*"));
    rmdir($tmp);
}
