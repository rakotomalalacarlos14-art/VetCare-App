<?php

/** php tests/audit-actions.php — actions réelles sur SQLite en mémoire, contrôleur sans serveur. */
declare(strict_types=1);
require __DIR__ . '/../app/models/DeletionModel.php';
require __DIR__ . '/../app/models/UserModel.php';
require __DIR__ . '/../app/models/PasswordResetModel.php';
require __DIR__ . '/../app/models/EmailVerificationModel.php';
require __DIR__ . '/../app/models/UserPreferenceModel.php';
require __DIR__ . '/../app/controllers/AuthController.php';
class Flight
{
    public static PDO $db;
    public static function db(): PDO { return self::$db; }
    public static function redirect(string $path, int $code): void {}
}
function csrf_check(): void { if (($_POST['csrf_token'] ?? '') !== 'test') throw new RuntimeException('CSRF', 403); }
function form_error_redirect(string $path, array $data, array $errors, int $status): void { $GLOBALS['login_error'] = [$errors, $status]; }
function login_user(int $id): void { $GLOBALS['logged_in'] = $id; }
function forget_form_errors(string $path): void {}
function flash(string $type, string $message): void {}
// La connexion traduit son message (préférences, niveau 3-2) : la clé suffit ici.
function t(string $key, array $params = [], ?string $locale = null): string { return $key; }
$checks = 0;
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++;
}
function denied(callable $action, int $code): void
{
    try { $action(); } catch (RuntimeException $e) { check($e->getCode() === $code, 'Refus attendu'); return; }
    throw new RuntimeException('Action acceptée à tort');
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
Flight::$db = $db;
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
$auth = new AuthController();
foreach (['admin@example.com', 'inconnu-secret@example.test'] as $email) {
    $_POST = ['csrf_token' => 'test', 'email' => $email, 'password' => 'PASSWORD_SECRET', 'jeton' => 'TOKEN_SECRET'];
    $auth->login();
    $row = $db->query('SELECT * FROM audit_logs ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    check($row['action'] === 'login_failed' && $row['actor_id'] === null, 'Échec sans acteur authentifié');
    check($email === 'admin@example.com' ? (int) $row['target_id'] === 3 : $row['target_id'] === null, 'Compte ciblé identifié seulement si connu');
    check($GLOBALS['login_error'][1] === 401, 'Réponse de connexion conservée');
}
check(!str_contains(json_encode($db->query('SELECT * FROM audit_logs')->fetchAll()), 'SECRET'), 'Aucun secret journalisé');
$count = (int) $db->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
$_POST = ['csrf_token' => 'test', 'email' => 'admin@example.com', 'password' => 'password'];
$auth->login();
check($GLOBALS['logged_in'] === 3, 'Connexion valide conservée');
check((int) $db->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn() === $count, 'Connexion réussie sans faux échec');
$_POST = ['email' => 'admin@example.com', 'password' => 'incorrect'];
denied(fn () => $auth->login(), 403);
check((int) $db->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn() === $count, 'CSRF refusé avant authentification');
$model = new DeletionModel($db);
$admin = ['id' => 3, 'role' => 'administrateur'];
$user = ['id' => 1, 'role' => 'utilisateur'];
foreach (['clients' => 'clients', 'produits' => 'products', 'commandes' => 'orders'] as $type => $table) {
    $model->archive($type, 1, $admin);
    $row = $db->query('SELECT * FROM audit_logs ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
    check($row['action'] === 'archive' && $row['target_type'] === $table && (int) $row['actor_id'] === 3 && (int) $row['target_id'] === 1, 'Archivage tracé avec acteur et cible');
    denied(fn () => $model->archive($type, 1, $admin), 404);
}
$count = (int) $db->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn();
denied(fn () => $model->archive('clients', 2, $user), 403);
denied(fn () => $model->purge('clients', 1, $admin), 409);
denied(fn () => $model->purge('commandes', 1, $user), 403);
check((int) $db->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn() === $count, 'Aucun succès journalisé pour les refus');
$model->purge('commandes', 1, $admin);
$row = $db->query('SELECT * FROM audit_logs ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
check($row['action'] === 'purge' && $row['target_type'] === 'orders' && (int) $row['target_id'] === 1, 'Purge tracée après suppression');
check((int) $db->query('SELECT COUNT(*) FROM order_lines WHERE order_id = 1')->fetchColumn() === 0, 'Lignes supprimées avec la commande');
// Simuler un journal indisponible : aucune suppression ne doit être validée sans trace.
$db->exec("CREATE TRIGGER reject_audit BEFORE INSERT ON audit_logs BEGIN SELECT RAISE(ABORT, 'journal indisponible'); END");
try { $model->archive('clients', 2, $admin); throw new LogicException('Archivage accepté'); } catch (PDOException $e) {}
check($db->query('SELECT deleted_at FROM clients WHERE id = 2')->fetchColumn() === null, 'Archivage annulé si journal en échec');
$db->exec('DROP TRIGGER reject_audit');
$db->exec("INSERT INTO orders (id, client_id, user_id) VALUES (2, 2, 1)");
$db->exec("INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (2, 1, 1, 30000)");
$model->archive('commandes', 2, $admin);
$db->exec("CREATE TRIGGER reject_audit BEFORE INSERT ON audit_logs BEGIN SELECT RAISE(ABORT, 'journal indisponible'); END");
$lines = $db->query('SELECT * FROM order_lines WHERE order_id = 2')->fetchAll(PDO::FETCH_ASSOC);
try { $model->purge('commandes', 2, $admin); throw new LogicException('Purge acceptée'); } catch (RuntimeException $e) { check($e->getCode() === 409, 'Purge en échec signalée'); }
check($model->findDeleted('commandes', 2) !== null, 'Commande restaurée après échec du journal');
check($lines === $db->query('SELECT * FROM order_lines WHERE order_id = 2')->fetchAll(PDO::FETCH_ASSOC), 'Lignes restaurées après échec du journal');
check(!$db->inTransaction(), 'Aucune transaction laissée ouverte');
echo "$checks contrôles réussis.\n";
