<?php
// Test : le rôle ne peut PAS être modifié depuis la page profil.
//
// Lancement (depuis le dossier flightphp-3-1, base déjà créée) :
//   php tests/profil_role_test.php
//
// Le script démarre lui-même un serveur de test, crée un compte temporaire,
// tente de devenir administrateur par la requête de profil, vérifie dans la base,
// puis supprime le compte temporaire.

declare(strict_types=1);

const PORT = 8099;
const BASE = 'http://127.0.0.1:' . PORT;

$pdo = require __DIR__ . '/../database/connection.php';

// --- Petit client HTTP avec cookie de session (sans dépendance) ---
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

$ok = true;
function check(string $label, bool $condition): void
{
    global $ok;
    echo ($condition ? '[OK]     ' : '[ÉCHEC]  ') . $label . PHP_EOL;
    $ok = $ok && $condition;
}

// --- Serveur de test ---
$server = proc_open(
    [PHP_BINARY, '-S', '127.0.0.1:' . PORT, '-t', __DIR__ . '/../public'],
    [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
    $pipes
);
usleep(500000);

$email = 'test-role-' . bin2hex(random_bytes(4)) . '@example.com';
$adminBefore = $pdo->query('SELECT name, email, role FROM users WHERE id = 3')->fetch(PDO::FETCH_ASSOC);

try {
    // 1. Création d'un compte simple (rôle utilisateur).
    [$code] = http('POST', '/inscription', [
        'csrf_token' => csrf('/inscription'), 'name' => 'Test Rôle', 'email' => $email,
        'password' => 'motdepasse1', 'password_confirm' => 'motdepasse1',
    ]);
    check('Inscription du compte de test', $code === 303);
    // Depuis le niveau 3-1, un compte doit confirmer son adresse avant d'accéder aux pages protégées.
    // Ce test porte sur le rôle : l'adresse est marquée confirmée directement dans la base.
    $pdo->prepare('UPDATE users SET email_verified_at = CURRENT_TIMESTAMP WHERE email = :email')->execute([':email' => $email]);

    // 2. Requête de profil avec des champs « role » ajoutés à la main (comme avec curl ou les outils du navigateur).
    [$code] = http('POST', '/profil', [
        'csrf_token' => csrf('/profil'), 'name' => 'Test Rôle modifié', 'email' => $email,
        'role' => 'administrateur', 'user' => ['role' => 'administrateur'], 'id' => 3,
    ]);
    check('La requête de profil est acceptée (nom modifié)', $code === 303);

    $stmt = $pdo->prepare('SELECT name, role FROM users WHERE email = :email');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    check('Le nom a bien été modifié', $user['name'] === 'Test Rôle modifié');
    check('Le rôle est resté « utilisateur » dans la base', $user['role'] === 'utilisateur');

    // 3. Le champ « id » envoyé ne permet pas de modifier un autre compte (ici l'administrateur).
    $adminAfter = $pdo->query('SELECT name, email, role FROM users WHERE id = 3')->fetch(PDO::FETCH_ASSOC);
    check("Le compte administrateur (id 3) n'a pas été touché", $adminAfter === $adminBefore);

    // 4. Les pages réservées restent interdites.
    [$code] = http('GET', '/produits/nouveau');
    check('Page réservée au gestionnaire toujours refusée (403)', $code === 403);
} finally {
    // Nettoyage : suppression du compte temporaire et arrêt du serveur.
    $pdo->prepare('DELETE FROM email_verifications WHERE user_id IN (SELECT id FROM users WHERE email = :email)')->execute([':email' => $email]);
    $pdo->prepare('DELETE FROM users WHERE email = :email')->execute([':email' => $email]);
    proc_terminate($server);
}

echo PHP_EOL . ($ok ? 'RÉSULTAT : le rôle ne peut pas être modifié depuis le profil.' : 'RÉSULTAT : au moins un test a échoué.') . PHP_EOL;
exit($ok ? 0 : 1);
