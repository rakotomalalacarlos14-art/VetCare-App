<?php
/**
 * php tests/mot_de_passe_oublie.php — mot de passe oublié, de la demande au nouveau mot de passe.
 *
 * Le script crée une base temporaire (schema.sql + seed.sql), lance son propre serveur dessus
 * et lit les e-mails simulés dans un fichier temporaire : la vraie base n'est pas touchée.
 */
declare(strict_types=1);

const PORT = 8099;
const BASE = 'http://127.0.0.1:' . PORT;
const SAME_MESSAGE = 'Si un compte existe avec cette adresse';

$checks = 0;
function check(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) throw new RuntimeException('ÉCHEC : ' . $label);
    $checks++;
}

// --- Base et fichier d'e-mails temporaires -------------------------------------------
$tmp = sys_get_temp_dir() . '/vetcare-oubli-' . bin2hex(random_bytes(4));
mkdir($tmp);
$dbPath = "$tmp/test.sqlite";
$mailLog = "$tmp/mails.log";
$db = new PDO('sqlite:' . $dbPath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));

$server = proc_open(
    [PHP_BINARY, '-S', '127.0.0.1:' . PORT, '-t', __DIR__ . '/../public'],
    [1 => ['file', "$tmp/server.log", 'a'], 2 => ['file', "$tmp/server.log", 'a']],
    $pipes,
    null,
    ['VETCARE_DB' => $dbPath, 'VETCARE_MAIL_LOG' => $mailLog] + getenv()
);
for ($i = 0; $i < 50 && @fsockopen('127.0.0.1', PORT) === false; $i++) usleep(100000);

// --- Petit client HTTP : un « navigateur » = un tableau de cookies --------------------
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
        if (preg_match('/^Location:\s*(\S+)/i', $h, $m)) $location = $m[1];
    }
    preg_match('/\s(\d{3})\s/', $headers[0] ?? '', $m);
    return ['status' => (int) ($m[1] ?? 0), 'body' => $body, 'location' => $location, 'headers' => implode("\n", $headers)];
}

function csrf(array &$browser): string
{
    preg_match('/name="csrf_token" value="([^"]+)"/', http($browser, 'GET', '/connexion')['body'], $m);
    return $m[1];
}

/** Demande un lien et renvoie le message affiché ensuite (comme le navigateur après la redirection). */
function ask(string $email): string
{
    $browser = [];
    $r = http($browser, 'POST', '/mot-de-passe-oublie', ['csrf_token' => csrf($browser), 'email' => $email]);
    $page = http($browser, 'GET', parse_url($r['location'], PHP_URL_PATH));
    preg_match('/Si un compte[^<]*/', $page['body'], $m);
    return trim($m[0] ?? '');
}

function mails(string $email): int
{
    global $mailLog;
    return is_file($mailLog) ? substr_count(file_get_contents($mailLog), "À : $email\n") : 0;
}

function lastToken(): string
{
    global $mailLog;
    preg_match_all('/jeton=([0-9a-f]{64})/', file_get_contents($mailLog), $m);
    return end($m[1]);
}

function reset_password(string $token, string $password, string $confirm): array
{
    $browser = [];
    return http($browser, 'POST', '/reinitialiser-mot-de-passe', [
        'csrf_token' => csrf($browser), 'jeton' => $token, 'password' => $password, 'password_confirm' => $confirm,
    ]);
}

function can_login(string $email, string $password): bool
{
    $browser = [];
    $r = http($browser, 'POST', '/connexion', ['csrf_token' => csrf($browser), 'email' => $email, 'password' => $password]);
    return str_ends_with($r['location'], '/clients');
}

function rows(int $userId): int
{
    global $db;
    return (int) $db->query("SELECT COUNT(*) FROM password_resets WHERE user_id = $userId")->fetchColumn();
}

try {
    // 1. Page et lien depuis la connexion
    $visitor = [];
    check(http($visitor, 'GET', '/mot-de-passe-oublie')['status'] === 200, 'page « Mot de passe oublié » affichée');
    check(str_contains(http($visitor, 'GET', '/connexion')['body'], 'href="/mot-de-passe-oublie"'), 'lien depuis la page de connexion');

    // 2. Adresse connue : un e-mail, un jeton haché en base
    $known = ask('admin@example.com');
    check(str_starts_with($known, SAME_MESSAGE), 'message affiché pour une adresse connue');
    check(mails('admin@example.com') === 1 && rows(3) === 1, 'adresse connue : 1 e-mail et 1 jeton');
    $token = lastToken();
    $stored = $db->query('SELECT token_hash, expires_at, created_at FROM password_resets WHERE user_id = 3')->fetch();
    check($stored['token_hash'] === hash('sha256', $token), 'base : empreinte SHA-256 du jeton');
    check(!str_contains(json_encode($db->query('SELECT * FROM password_resets')->fetchAll()), $token), 'base : jeton jamais stocké en clair');
    $minutes = (strtotime($stored['expires_at']) - strtotime($stored['created_at'])) / 60;
    check($minutes == 30, 'jeton valable 30 minutes');

    // 3. Adresse inconnue : même message, rien de créé
    $before = (int) $db->query('SELECT COUNT(*) FROM password_resets')->fetchColumn();
    check(ask('personne@example.com') === $known, 'adresse inconnue : exactement le même message');
    check(mails('personne@example.com') === 0, 'adresse inconnue : aucun e-mail');
    check((int) $db->query('SELECT COUNT(*) FROM password_resets')->fetchColumn() === $before, 'adresse inconnue : aucun jeton');

    // 4. Demandes rapprochées : 3 au plus en 15 minutes, message inchangé
    ask('admin@example.com');
    ask('admin@example.com');
    check(ask('admin@example.com') === $known, '4e demande : même message');
    check(ask('ADMIN@EXAMPLE.COM') === $known, 'majuscules : même message');
    check(mails('admin@example.com') === 3 && rows(3) === 3, 'limite appliquée : 3 e-mails et 3 jetons, pas plus');
    $db->exec("UPDATE password_resets SET created_at = datetime('now', '-16 minutes') WHERE user_id = 3");
    ask('admin@example.com');
    check(mails('admin@example.com') === 4, '16 minutes plus tard : nouvelle demande acceptée');
    $token = lastToken();

    // 5. Page du nouveau mot de passe
    $browser = [];
    $page = http($browser, 'GET', '/reinitialiser-mot-de-passe?jeton=' . $token);
    check($page['status'] === 200 && str_contains($page['body'], 'name="password_confirm"'), 'lien valide : formulaire affiché');
    check(stripos($page['headers'], 'Referrer-Policy: no-referrer') !== false, 'adresse avec jeton non transmise aux autres sites');
    check(reset_password($token, 'nouveau-mdp-1', 'autre-chose')['status'] === 303 && can_login('admin@example.com', 'password'),
        'confirmation différente : refusée, ancien mot de passe inchangé');
    check(reset_password($token, 'court', 'court')['status'] === 303 && can_login('admin@example.com', 'password'),
        'mot de passe trop court : refusé');
    $browser = [];
    check(http($browser, 'POST', '/reinitialiser-mot-de-passe', ['jeton' => $token, 'password' => 'sans-csrf-1', 'password_confirm' => 'sans-csrf-1'])['status'] === 403,
        'envoi sans jeton CSRF : 403');

    // 6. Changement réussi
    $r = reset_password($token, 'nouveau-mdp-1', 'nouveau-mdp-1');
    check($r['status'] === 303 && str_ends_with($r['location'], '/connexion'), 'changement réussi : retour à la connexion');
    check(can_login('admin@example.com', 'nouveau-mdp-1') && !can_login('admin@example.com', 'password'), 'nouveau mot de passe actif, ancien refusé');

    // 7. Jeton déjà utilisé, et autres liens du compte annulés
    $browser = [];
    $again = http($browser, 'GET', '/reinitialiser-mot-de-passe?jeton=' . $token);
    check($again['status'] === 400 && str_contains($again['body'], 'déjà servi'), 'jeton déjà utilisé : refusé (lien ouvert)');
    check(reset_password($token, 'encore-mdp-1', 'encore-mdp-1')['status'] === 400 && can_login('admin@example.com', 'nouveau-mdp-1'),
        'jeton déjà utilisé : refusé (formulaire envoyé)');
    check((int) $db->query('SELECT COUNT(*) FROM password_resets WHERE user_id = 3 AND used_at IS NULL')->fetchColumn() === 0,
        'les autres liens du compte sont annulés');

    // 8. Jeton expiré
    ask('utilisateur@example.com');
    $expired = lastToken();
    $db->exec("UPDATE password_resets SET expires_at = datetime('now', '-1 minute') WHERE user_id = 1");
    $browser = [];
    $page = http($browser, 'GET', '/reinitialiser-mot-de-passe?jeton=' . $expired);
    check($page['status'] === 400 && str_contains($page['body'], 'a expiré') && str_contains($page['body'], 'href="/mot-de-passe-oublie"'),
        'jeton expiré : refusé avec un message clair et un lien pour recommencer');
    check(reset_password($expired, 'expire-mdp-1', 'expire-mdp-1')['status'] === 400 && can_login('utilisateur@example.com', 'password'),
        'jeton expiré : mot de passe inchangé');

    // 9. Jetons inventés ou mal formés
    foreach (['?jeton=' . str_repeat('a', 64), '?jeton=abc', '', '?jeton[]=x'] as $query) {
        $browser = [];
        $page = http($browser, 'GET', '/reinitialiser-mot-de-passe' . $query);
        check($page['status'] === 400 && str_contains($page['body'], "pas valide"), "jeton invalide refusé ($query)");
    }

    check(!preg_match('/Fatal|Warning|\[500\]/', (string) file_get_contents("$tmp/server.log")), 'aucune erreur PHP côté serveur');
    echo "$checks contrôles réussis.\n";
} finally {
    proc_terminate($server);
    proc_close($server);
    array_map('unlink', glob("$tmp/*"));
    rmdir($tmp);
}
