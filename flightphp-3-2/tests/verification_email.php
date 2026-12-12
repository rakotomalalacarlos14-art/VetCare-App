<?php
/**
 * php tests/verification_email.php — vérification de l'adresse e-mail (inscription, accès limité,
 * renvoi du lien, changement d'adresse depuis le profil).
 *
 * Le script crée une base temporaire (schema.sql + seed.sql), lance son propre serveur dessus
 * et lit les e-mails simulés dans un fichier temporaire : la vraie base n'est pas touchée.
 */
declare(strict_types=1);

const PORT = 8097;
const BASE = 'http://127.0.0.1:' . PORT;

$checks = 0;
function check(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) throw new RuntimeException('ÉCHEC : ' . $label);
    $checks++;
}

// --- Base et fichier d'e-mails temporaires -------------------------------------------
$tmp = sys_get_temp_dir() . '/vetcare-verif-' . bin2hex(random_bytes(4));
mkdir($tmp);
$dbPath = "$tmp/test.sqlite";
$mailLog = "$tmp/mails.log";
$db = new PDO('sqlite:' . $dbPath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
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
        if (preg_match('/^Location:\s*(\S+)/i', $h, $m)) $location = (string) parse_url($m[1], PHP_URL_PATH) . (parse_url($m[1], PHP_URL_QUERY) ? '?' . parse_url($m[1], PHP_URL_QUERY) : '');
    }
    preg_match('/\s(\d{3})\s/', $headers[0] ?? '', $m);
    return ['status' => (int) ($m[1] ?? 0), 'body' => $body, 'location' => $location, 'headers' => implode("\n", $headers)];
}

/** Envoie un formulaire avec le jeton CSRF lu sur $formPage, puis suit la redirection éventuelle. */
function submit(array &$browser, string $formPage, string $action, array $form): array
{
    preg_match('/name="csrf_token" value="([^"]+)"/', http($browser, 'GET', $formPage)['body'], $m);
    $r = http($browser, 'POST', $action, ['csrf_token' => $m[1] ?? ''] + $form);
    $r['page'] = $r['location'] !== '' ? http($browser, 'GET', $r['location']) : $r;
    return $r;
}

function login(string $email, string $password): array
{
    $browser = [];
    $r = submit($browser, '/connexion', '/connexion', ['email' => $email, 'password' => $password]);
    return [$browser, $r['location']];
}

function mails(string $email, string $subject = ''): int
{
    global $mailLog;
    if (!is_file($mailLog)) return 0;
    return preg_match_all('/^À : ' . preg_quote($email, '/') . '\nObjet : [^\n]*' . preg_quote($subject, '/') . '/m', file_get_contents($mailLog));
}

function lastLink(string $email): string
{
    global $mailLog;
    $blocks = array_filter(explode('==== ', (string) file_get_contents($mailLog)), fn ($b) => str_contains($b, "À : $email\n"));
    preg_match('/jeton=([0-9a-f]{64})/', (string) end($blocks), $m);
    return $m[1] ?? '';
}

function user(string $where): array|false
{
    global $db;
    return $db->query("SELECT id, email, email_verified_at FROM users WHERE $where")->fetch();
}

try {
    // 1. Inscription : un lien est envoyé, le compte n'est pas encore vérifié
    $hanta = [];
    $r = submit($hanta, '/inscription', '/inscription', [
        'name' => 'Hanta', 'email' => 'hanta@example.com', 'password' => 'motdepasse1', 'password_confirm' => 'motdepasse1',
    ]);
    check($r['location'] === '/verification-email', 'inscription : renvoi vers « Vérifiez votre adresse e-mail »');
    check(str_contains($r['page']['body'], 'hanta@example.com'), 'la page rappelle l\'adresse à vérifier');
    check(mails('hanta@example.com', 'confirmez votre adresse') === 1, 'inscription : 1 e-mail de vérification');
    $account = user("email = 'hanta@example.com'");
    check($account['email_verified_at'] === null, 'inscription : compte pas encore vérifié');
    $token = lastLink('hanta@example.com');
    $row = $db->query("SELECT token_hash, expires_at, created_at FROM email_verifications WHERE user_id = {$account['id']}")->fetch();
    check($row['token_hash'] === hash('sha256', $token), 'base : empreinte SHA-256 du jeton, jamais le jeton');
    check((strtotime($row['expires_at']) - strtotime($row['created_at'])) / 3600 == 24, 'lien valable 24 heures');
    check(array_sum(array_map(fn ($u) => $u['email_verified_at'] !== null ? 1 : 0, $db->query('SELECT email_verified_at FROM users WHERE id <= 3')->fetchAll())) === 3,
        'comptes de démonstration déjà vérifiés');

    // 2. Accès limité tant que l'adresse n'est pas vérifiée (contrôle côté serveur)
    foreach (['/clients', '/clients/1', '/clients/nouveau', '/produits', '/commandes', '/commandes/nouveau', '/tableau-de-bord', '/corbeille'] as $path) {
        $page = http($hanta, 'GET', $path);
        check($page['status'] === 303 && $page['location'] === '/verification-email', "non vérifié : $path bloqué");
    }
    $before = (int) $db->query('SELECT COUNT(*) FROM clients')->fetchColumn();
    $r = submit($hanta, '/verification-email', '/clients', ['first_name' => 'Rado', 'last_name' => 'Test']);
    check($r['location'] === '/verification-email' && (int) $db->query('SELECT COUNT(*) FROM clients')->fetchColumn() === $before,
        'non vérifié : création de client envoyée à la main refusée');
    check(http($hanta, 'GET', '/profil')['status'] === 200, 'non vérifié : profil accessible');
    $menu = http($hanta, 'GET', '/verification-email')['body'];
    check(!str_contains($menu, 'href="/clients"') && str_contains($menu, 'Vérifier mon adresse'), 'non vérifié : menu réduit');

    // 3. Renvoi du lien : 3 liens au plus en 15 minutes (celui de l'inscription compris)
    $r1 = submit($hanta, '/verification-email', '/verification-email/renvoyer', []);
    $r2 = submit($hanta, '/verification-email', '/verification-email/renvoyer', []);
    check(str_contains($r1['page']['body'], 'Un nouveau lien') && str_contains($r2['page']['body'], 'Un nouveau lien'), 'renvoi : 2 nouveaux liens');
    $r3 = submit($hanta, '/verification-email', '/verification-email/renvoyer', []);
    check(str_contains($r3['page']['body'], 'Attendez quelques minutes'), 'renvoi : limite atteinte, message clair');
    check(mails('hanta@example.com', 'confirmez votre adresse') === 3, 'renvoi : 3 e-mails au total, pas plus');
    $tmpBrowser = $hanta;
    check(http($tmpBrowser, 'POST', '/verification-email/renvoyer', [])['status'] === 403, 'renvoi sans jeton CSRF : 403');

    // 4. Le lien : expiré, inventé, valide, puis déjà utilisé
    $latest = lastLink('hanta@example.com');
    $db->exec("UPDATE email_verifications SET expires_at = datetime('now', '-1 minute') WHERE token_hash = '" . hash('sha256', $latest) . "'");
    $page = http($hanta, 'GET', '/verifier-email?jeton=' . $latest);
    check($page['status'] === 400 && str_contains($page['body'], 'a expiré') && user("email = 'hanta@example.com'")['email_verified_at'] === null,
        'lien expiré : refusé, compte toujours non vérifié');
    foreach (['?jeton=' . str_repeat('c', 64), '?jeton=abc', '', '?jeton[]=x'] as $query) {
        $page = http($hanta, 'GET', '/verifier-email' . $query);
        check($page['status'] === 400 && str_contains($page['body'], 'pas valide'), "lien invalide refusé ($query)");
    }
    check(stripos(http($hanta, 'GET', '/verifier-email?jeton=x')['headers'], 'Referrer-Policy: no-referrer') !== false, 'adresse du lien non transmise aux autres sites');
    $r = http($hanta, 'GET', '/verifier-email?jeton=' . $token);
    check($r['status'] === 303 && user("email = 'hanta@example.com'")['email_verified_at'] !== null, 'lien valide : adresse confirmée');
    check(http($hanta, 'GET', '/clients')['status'] === 200, 'après vérification : clients accessibles');
    check(http($hanta, 'GET', '/verifier-email?jeton=' . $token)['status'] === 400, 'lien déjà utilisé : refusé');
    check((int) $db->query("SELECT COUNT(*) FROM email_verifications WHERE user_id = {$account['id']} AND used_at IS NULL")->fetchColumn() === 0,
        'les autres liens du compte sont annulés');

    // 5. Changement d'adresse depuis le profil
    [$user] = login('utilisateur@example.com', 'password');
    $r = submit($user, '/profil', '/profil', ['name' => 'Utilisateur Démo', 'email' => 'nouvelle@example.com']);
    check($r['page']['status'] === 422 && str_contains($r['page']['body'], 'mot de passe actuel'), 'changement sans mot de passe : refusé');
    $r = submit($user, '/profil', '/profil', ['name' => 'Utilisateur Démo', 'email' => 'nouvelle@example.com', 'current_password_email' => 'faux']);
    check($r['page']['status'] === 422 && !str_contains($r['page']['body'], 'value="faux"'), 'mauvais mot de passe : refusé, jamais réaffiché');
    $r = submit($user, '/profil', '/profil', ['name' => 'Utilisateur Démo', 'email' => 'admin@example.com', 'current_password_email' => 'password']);
    check($r['page']['status'] === 422 && str_contains($r['page']['body'], 'déjà utilisée'), 'adresse d\'un autre compte : refusée');
    check(mails('nouvelle@example.com') === 0, 'aucun lien envoyé après un refus');

    $r = submit($user, '/profil', '/profil', ['name' => 'Utilisateur Renommé', 'email' => 'nouvelle@example.com', 'current_password_email' => 'password']);
    check(str_contains($r['page']['body'], 'Changement en attente'), 'bon mot de passe : changement en attente affiché');
    check(user('id = 1')['email'] === 'utilisateur@example.com', 'ancienne adresse conservée jusqu\'à la confirmation');
    check($db->query('SELECT name FROM users WHERE id = 1')->fetchColumn() === 'Utilisateur Renommé', 'le nom, lui, change tout de suite');
    check(mails('nouvelle@example.com', 'confirmez votre adresse') === 1, 'lien envoyé à la nouvelle adresse');
    check(mails('utilisateur@example.com', 'changement d\'adresse') === 1, 'avertissement envoyé à l\'ancienne adresse');
    check(login('utilisateur@example.com', 'password')[1] === '/clients' && login('nouvelle@example.com', 'password')[1] !== '/clients',
        'avant le clic : connexion avec l\'ancienne adresse seulement');

    http($user, 'GET', '/verifier-email?jeton=' . lastLink('nouvelle@example.com'));
    check(user('id = 1')['email'] === 'nouvelle@example.com' && user('id = 1')['email_verified_at'] !== null, 'après le clic : nouvelle adresse enregistrée et vérifiée');
    check(login('nouvelle@example.com', 'password')[1] === '/clients' && login('utilisateur@example.com', 'password')[1] !== '/clients',
        'après le clic : connexion avec la nouvelle adresse seulement');

    // 6. Adresse prise par un autre compte entre la demande et le clic
    [$manager] = login('gestionnaire@example.com', 'password');
    submit($manager, '/profil', '/profil', ['name' => 'Gestionnaire Démo', 'email' => 'libre@example.com', 'current_password_email' => 'password']);
    $managerLink = lastLink('libre@example.com');
    $other = [];
    submit($other, '/inscription', '/inscription', ['name' => 'Autre', 'email' => 'libre@example.com', 'password' => 'motdepasse1', 'password_confirm' => 'motdepasse1']);
    $page = http($manager, 'GET', '/verifier-email?jeton=' . $managerLink);
    check($page['status'] === 400 && str_contains($page['body'], 'déjà utilisée') && user('id = 2')['email'] === 'gestionnaire@example.com',
        'adresse prise entre-temps : refusée, le compte garde son adresse');

    check(!preg_match('/Fatal|Warning|\[500\]/', (string) file_get_contents("$tmp/server.log")), 'aucune erreur PHP côté serveur');
    echo "$checks contrôles réussis.\n";
} finally {
    proc_terminate($server);
    proc_close($server);
    array_map('unlink', glob("$tmp/*"));
    rmdir($tmp);
}
