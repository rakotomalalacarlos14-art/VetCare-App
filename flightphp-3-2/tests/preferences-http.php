<?php
/**
 * php tests/preferences-http.php — page « Mes préférences » : affichage, enregistrement dans la base,
 * valeurs refusées, CSRF, compte pris dans la session.
 *
 * Le script crée une base temporaire (schema.sql + seed.sql) et lance son propre serveur dessus :
 * la vraie base n'est pas touchée.
 */
declare(strict_types=1);

const PORT = 8094;
const BASE = 'http://127.0.0.1:' . PORT;

$checks = 0;
function check(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) throw new RuntimeException('ÉCHEC : ' . $label);
    $checks++;
}

$tmp = sys_get_temp_dir() . '/vetcare-pref-' . bin2hex(random_bytes(4));
mkdir($tmp);
$dbPath = "$tmp/test.sqlite";
$db = new PDO('sqlite:' . $dbPath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));

$server = proc_open(
    [PHP_BINARY, '-S', '127.0.0.1:' . PORT, '-t', __DIR__ . '/../public'],
    [1 => ['file', "$tmp/server.log", 'a'], 2 => ['file', "$tmp/server.log", 'a']],
    $pipes,
    null,
    ['VETCARE_DB' => $dbPath, 'VETCARE_MAIL_LOG' => "$tmp/mails.log"] + getenv()
);
for ($i = 0; $i < 50 && @fsockopen('127.0.0.1', PORT) === false; $i++) usleep(100000);

/** Petit client HTTP : un « navigateur » = un tableau de cookies. */
function http(array &$browser, string $method, string $path, string|array $form = []): array
{
    $cookie = implode('; ', array_map(fn ($k, $v) => "$k=$v", array_keys($browser), $browser));
    $context = stream_context_create(['http' => [
        'method' => $method, 'follow_location' => 0, 'ignore_errors' => true,
        'header' => "Content-Type: application/x-www-form-urlencoded\r\nCookie: $cookie\r\n",
        'content' => is_string($form) ? $form : http_build_query($form),
    ]]);
    $body = (string) file_get_contents(BASE . $path, false, $context);
    $headers = $http_response_header ?? [];
    $location = '';
    $cookies = [];
    foreach ($headers as $h) {
        if (preg_match('/^Set-Cookie:\s*([^=]+)=([^;]*)/i', $h, $m)) { $browser[$m[1]] = $m[2]; $cookies[] = $m[1]; }
        if (preg_match('/^Location:\s*(\S+)/i', $h, $m)) $location = (string) parse_url($m[1], PHP_URL_PATH) . (parse_url($m[1], PHP_URL_QUERY) ? '?' . parse_url($m[1], PHP_URL_QUERY) : '');
    }
    preg_match('/\s(\d{3})\s/', $headers[0] ?? '', $m);
    return ['status' => (int) ($m[1] ?? 0), 'body' => $body, 'location' => $location, 'cookies' => $cookies];
}

function csrf(array &$browser): string
{
    preg_match('/name="csrf_token" value="([^"]+)"/', http($browser, 'GET', '/profil/preferences')['body'], $m);
    return $m[1] ?? '';
}

/** Envoie le formulaire des préférences (corps brut accepté pour tester les tableaux), puis suit la redirection. */
function save(array &$browser, string|array $form): array
{
    $token = csrf($browser);
    $body = is_string($form) ? 'csrf_token=' . urlencode($token) . '&' . $form : ['csrf_token' => $token] + $form;
    $r = http($browser, 'POST', '/profil/preferences', $body);
    $r['page'] = $r['location'] !== '' ? http($browser, 'GET', $r['location']) : $r;
    return $r;
}

function login(string $email): array
{
    $browser = [];
    preg_match('/name="csrf_token" value="([^"]+)"/', http($browser, 'GET', '/connexion')['body'], $m);
    http($browser, 'POST', '/connexion', ['csrf_token' => $m[1] ?? '', 'email' => $email, 'password' => 'password']);
    return $browser;
}

function stored(int $userId): array|false
{
    global $db;
    return $db->query("SELECT locale, notifications FROM user_preferences WHERE user_id = $userId")->fetch();
}

function checked(string $html, string $pattern): bool
{
    return (bool) preg_match('/<input[^>]*' . $pattern . '[^>]*\bchecked\b/s', $html);
}

try {
    // 1. Visiteur non connecté : renvoyé vers la connexion
    $guest = [];
    $r = http($guest, 'GET', '/profil/preferences');
    check($r['status'] === 303 && $r['location'] === '/connexion', 'visiteur : GET renvoyé vers /connexion');
    $r = http($guest, 'POST', '/profil/preferences', ['locale' => 'en']);
    check($r['status'] === 303 && $r['location'] === '/connexion', 'visiteur : POST renvoyé vers /connexion');
    check((int) $db->query('SELECT COUNT(*) FROM user_preferences')->fetchColumn() === 0, 'visiteur : rien enregistré');

    // 2. Affichage : valeurs par défaut, sans rien écrire dans la base (compte gestionnaire : il a des notifications)
    $user = login('gestionnaire@example.com');
    check(str_contains(http($user, 'GET', '/profil')['body'], 'href="/profil/preferences"'), 'lien vers les préférences depuis le profil');
    $r = http($user, 'GET', '/profil/preferences');
    check($r['status'] === 200 && str_contains($r['body'], '<h1>Mes préférences</h1>'), 'page affichée (200)');
    check(checked($r['body'], 'value="fr"'), 'défaut : français coché');
    check(!checked($r['body'], 'value="en"'), 'défaut : anglais non coché');
    check(checked($r['body'], 'name="notifications"'), 'défaut : notifications cochées');
    check(str_contains($r['body'], '<span lang="en">English</span>'), 'nom de la langue marqué avec sa langue (lang="en")');
    check(stored(2) === false, 'GET : aucune écriture dans la base');

    // 3. Enregistrement : anglais, notifications désactivées (case non envoyée)
    $r = save($user, ['locale' => 'en']);
    check($r['status'] === 303 && $r['location'] === '/profil/preferences', 'enregistrement : redirection 303');
    check(str_contains($r['page']['body'], 'Your preferences have been saved.'), 'message de confirmation dans la langue choisie (anglais)');
    check(stored(2) === ['locale' => 'en', 'notifications' => 0], 'base : anglais et notifications désactivées');
    check(checked($r['page']['body'], 'value="en"') && !checked($r['page']['body'], 'value="fr"'), 'page : anglais coché');
    check(!checked($r['page']['body'], 'name="notifications"'), 'page : notifications décochées');

    // 3 bis. L'interface passe en anglais pour ce compte seulement
    $home = http($user, 'GET', '/');
    check(str_contains($home['body'], '<html lang="en">'), 'anglais : <html lang="en">');
    foreach (['<a href="/clients">Clients</a>', '<a href="/produits">Products</a>', '<a href="/commandes">Orders</a>',
              '<h1>Welcome to VetCare</h1>', '(Manager)</a>', '>Log out</button>', '<title>Home – VetCare</title>'] as $text) {
        check(str_contains($home['body'], $text), "anglais : $text");
    }
    check(!str_contains($home['body'], 'Déconnexion'), 'anglais : plus de « Déconnexion » en français');
    $page = http($user, 'GET', '/profil/preferences')['body'];
    check(str_contains($page, '<h1>My preferences</h1>') && str_contains($page, 'Application language'), 'anglais : page des préférences traduite');
    check(str_contains($page, 'aria-label="Breadcrumb"') && str_contains($page, '<a href="/">Home</a>'), 'anglais : fil d\'Ariane traduit');
    $guest = [];
    check(str_contains(http($guest, 'GET', '/')['body'], '<html lang="fr">'), 'visiteur : reste en français');
    // Nouvelle connexion du même compte : le message de bienvenue est déjà en anglais.
    $again = login('gestionnaire@example.com');
    check(str_contains(http($again, 'GET', '/clients')['body'], 'You are logged in.'), 'anglais : message de connexion traduit');
    $other = login('utilisateur@example.com');
    $otherHome = http($other, 'GET', '/')['body'];
    check(str_contains($otherHome, '<html lang="fr">') && str_contains($otherHome, '>Déconnexion</button>'), 'autre compte : reste en français');

    // 4. Réactivation des notifications
    save($user, ['locale' => 'fr', 'notifications' => '1']);
    check(stored(2) === ['locale' => 'fr', 'notifications' => 1], 'base : français et notifications réactivées');
    check((int) $db->query('SELECT COUNT(*) FROM user_preferences WHERE user_id = 2')->fetchColumn() === 1, 'une seule ligne pour le compte');
    save($user, ['locale' => 'fr', 'notifications' => 'oui']);
    check(stored(2)['notifications'] === 0, 'notifications : seule la valeur « 1 » active la case');

    // 5. Valeurs refusées : message clair, base inchangée
    save($user, ['locale' => 'en', 'notifications' => '1']);
    foreach (['langue inconnue' => ['locale' => 'de'], 'langue vide' => ['locale' => ''], 'langue absente' => []] as $case => $form) {
        $r = save($user, $form + ['notifications' => '0']);
        check($r['status'] === 303 && str_contains($r['location'], '/profil/preferences?saisie='), "$case : renvoi vers le formulaire");
        check($r['page']['status'] === 422 && str_contains($r['page']['body'], 'Choose a language from the list.'), "$case : erreur 422 avec message (dans la langue du compte)");
        check(stored(2) === ['locale' => 'en', 'notifications' => 1], "$case : base inchangée");
    }
    $r = save($user, 'locale[]=en');
    check($r['page']['status'] === 422 && stored(2)['locale'] === 'en', 'langue envoyée en tableau : refusée');
    check(!checked($r['page']['body'], 'name="notifications"'), 'après erreur : la case garde le choix envoyé');

    // 6. CSRF absent ou faux : refusé
    $r = http($user, 'POST', '/profil/preferences', ['locale' => 'fr']);
    check($r['status'] === 403 && stored(2)['locale'] === 'en', 'sans jeton CSRF : 403, base inchangée');
    $r = http($user, 'POST', '/profil/preferences', ['csrf_token' => 'faux', 'locale' => 'fr']);
    check($r['status'] === 403 && stored(2)['locale'] === 'en', 'jeton CSRF faux : 403, base inchangée');

    // 7. Le compte vient de la session : un user_id envoyé est ignoré
    save($user, ['locale' => 'fr', 'notifications' => '1', 'user_id' => '1']);
    check(stored(2)['locale'] === 'fr' && stored(1) === false, 'user_id envoyé ignoré : seul le compte connecté change');
    $admin = login('admin@example.com');
    $r = http($admin, 'GET', '/profil/preferences');
    check(checked($r['body'], 'value="fr"') && checked($r['body'], 'name="notifications"'), 'autre compte : ses propres valeurs par défaut');

    // 8. Compte pas encore vérifié : la page reste ouverte, comme le profil
    $db->exec("INSERT INTO users (id, name, email, password_hash) VALUES (40, 'Non vérifié', 'nonverifie@example.com', "
        . $db->quote(password_hash('password', PASSWORD_DEFAULT)) . ')');
    $unverified = login('nonverifie@example.com');
    check(http($unverified, 'GET', '/profil/preferences')['status'] === 200, 'compte non vérifié : page accessible');
    save($unverified, ['locale' => 'en']);
    check(stored(40) === ['locale' => 'en', 'notifications' => 1], 'compte non vérifié : préférences enregistrées');

    // 9. Rôle « Utilisateur » : pas de tableau de bord, donc pas de case des notifications
    $simple = login('utilisateur@example.com');
    $page = http($simple, 'GET', '/profil/preferences')['body'];
    check(!str_contains($page, 'name="notifications"'), 'utilisateur : pas de case des notifications');
    check(str_contains($page, 'Aucune notification pour votre rôle'), 'utilisateur : explication affichée');
    save($simple, ['locale' => 'fr', 'notifications' => '0']);
    check(stored(1) === ['locale' => 'fr', 'notifications' => 1], 'utilisateur : notifications envoyées ignorées, valeur gardée');
    $db->exec('UPDATE user_preferences SET notifications = 0 WHERE user_id = 1');
    save($simple, ['locale' => 'fr', 'notifications' => '1']);
    check(stored(1)['notifications'] === 0, 'utilisateur : la valeur enregistrée ne change pas non plus dans l\'autre sens');

    // 10. Tableau de bord : alertes affichées ou masquées selon les notifications
    $db->exec("UPDATE products SET stock = 0 WHERE id = (SELECT MIN(id) FROM products WHERE kind = 'produit')");
    save($user, ['locale' => 'fr', 'notifications' => '1']);
    $dash = http($user, 'GET', '/tableau-de-bord')['body'];
    check(str_contains($dash, 'Alertes à traiter') && str_contains($dash, '/produits?stock=bas'), 'notifications activées : alertes affichées');
    check(!str_contains($dash, 'Réactiver les notifications'), 'notifications activées : pas de message « masquées »');
    save($user, ['locale' => 'fr']);
    $r = http($user, 'GET', '/tableau-de-bord');
    check($r['status'] === 200, 'notifications désactivées : tableau de bord toujours accessible');
    check(!str_contains($r['body'], 'Alertes à traiter') && !str_contains($r['body'], '/produits?stock=bas') && !str_contains($r['body'], 'Commandes en retard :'), 'notifications désactivées : alertes masquées');
    check(str_contains($r['body'], 'Les alertes du tableau de bord sont masquées') && str_contains($r['body'], 'href="/profil/preferences"'), 'notifications désactivées : message et lien pour les réactiver');
    check(str_contains($r['body'], 'Commandes du jour'), 'notifications désactivées : le reste du tableau de bord reste affiché');
    $dashAdmin = http($admin, 'GET', '/tableau-de-bord')['body'];
    check(str_contains($dashAdmin, 'Alertes à traiter'), 'autre compte (administrateur) : alertes toujours affichées');
    save($user, ['locale' => 'en']);
    check(str_contains(http($user, 'GET', '/tableau-de-bord')['body'], 'Dashboard alerts are hidden'), 'message « alertes masquées » traduit en anglais');

    // 11. Retrouvées après déconnexion puis connexion depuis un autre navigateur
    $db->exec('DELETE FROM user_preferences WHERE user_id = 3');
    $browserA = login('admin@example.com');
    $r = save($browserA, ['locale' => 'en']);
    $setCookies = array_unique(array_merge($r['cookies'], $r['page']['cookies']));
    check(array_diff($setCookies, ['PHPSESSID']) === [], 'enregistrement : aucun cookie de préférence, seulement la session');
    check(count($browserA) === 1 && isset($browserA['PHPSESSID']), 'navigateur A : il ne garde que le cookie de session');
    preg_match('/name="csrf_token" value="([^"]+)"/', http($browserA, 'GET', '/')['body'], $m);
    $r = http($browserA, 'POST', '/deconnexion', ['csrf_token' => $m[1] ?? '']);
    check($r['status'] === 303, 'navigateur A : déconnexion');
    $after = http($browserA, 'GET', '/')['body'];
    check(str_contains($after, '<html lang="fr">') && str_contains($after, '>Connexion</a>'), 'navigateur A déconnecté : visiteur, donc français');

    $browserB = login('admin@example.com');   // nouveau navigateur : aucun cookie de A
    check($browserB['PHPSESSID'] !== ($browserA['PHPSESSID'] ?? ''), 'navigateur B : session différente de A');
    $home = http($browserB, 'GET', '/')['body'];
    check(str_contains($home, '<html lang="en">') && str_contains($home, '>Log out</button>'), 'navigateur B : interface en anglais retrouvée');
    $page = http($browserB, 'GET', '/profil/preferences')['body'];
    check(checked($page, 'value="en"') && !checked($page, 'name="notifications"'), 'navigateur B : anglais coché, notifications décochées');
    $dash = http($browserB, 'GET', '/tableau-de-bord')['body'];
    check(!str_contains($dash, 'Alertes à traiter') && str_contains($dash, 'Dashboard alerts are hidden'), 'navigateur B : alertes masquées');

    // Dans l'autre sens : B change les préférences, A les retrouve à sa prochaine connexion.
    save($browserB, ['locale' => 'fr', 'notifications' => '1']);
    $browserA = login('admin@example.com');
    $home = http($browserA, 'GET', '/')['body'];
    check(str_contains($home, '<html lang="fr">') && str_contains($home, '>Déconnexion</button>'), 'navigateur A reconnecté : français choisi depuis B');
    check(str_contains(http($browserA, 'GET', '/tableau-de-bord')['body'], 'Alertes à traiter'), 'navigateur A reconnecté : alertes réactivées depuis B');
    check(stored(3) === ['locale' => 'fr', 'notifications' => 1], 'base : une seule valeur pour le compte, quel que soit le navigateur');

    check(!preg_match('/Fatal|Warning|Notice|\[500\]/', (string) file_get_contents("$tmp/server.log")), 'aucune erreur PHP côté serveur');
    echo "$checks contrôles HTTP réussis.\n";
} finally {
    proc_terminate($server);
    proc_close($server);
    array_map('unlink', glob("$tmp/*"));
    rmdir($tmp);
}
