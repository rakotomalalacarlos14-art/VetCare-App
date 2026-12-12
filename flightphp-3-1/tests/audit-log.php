<?php

/** php tests/audit-log.php — journal et migration sur SQLite en mémoire. */
declare(strict_types=1);
require __DIR__ . '/../app/models/AuditLogModel.php';
$checks = 0;
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++;
}
function refused(callable $action): void
{
    try { $action(); } catch (InvalidArgumentException | PDOException $e) {
        check(true, 'Écriture invalide refusée');
        return;
    }
    throw new RuntimeException('Écriture invalide acceptée');
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
$model = new AuditLogModel($db);
check((int) $db->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn() === 0, 'Journal initial vide');
$id = $model->record('login_failed', null, 'users', null);
$row = $db->query('SELECT * FROM audit_logs')->fetch(PDO::FETCH_ASSOC);
check($row['actor_id'] === null && $row['target_id'] === null, 'Connexion inconnue sans donnée personnelle');
check((int) $row['id'] === $id && $row['action'] === 'login_failed', 'Identifiant et code enregistrés');
check(abs(time() - strtotime($row['created_at'] . ' UTC')) < 5, 'Date automatique UTC');
foreach (['archive', 'purge'] as $action) {
    foreach (['clients', 'products', 'orders'] as $type) {
        $model->record($action, 3, $type, 1);
    }
}
$model->record('role_changed', 3, 'users', 1);
check((int) $db->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn() === 8, 'Toutes les actions prévues acceptées');
foreach ([['secret-password', 3, 'users', 1], ['archive', 3, 'users', 1], ['role_changed', 3, 'clients', 1], ['purge', 3, 'clients', null], ['login_failed', 0, 'users', null], ['archive', 3, 'clients', -1], ['login_failed', null, 'token-secret', null]] as $args) {
    refused(fn () => $model->record(...$args));
}
refused(fn () => $model->record('archive', 99999, 'clients', 1));
refused(fn () => $db->exec("INSERT INTO audit_logs (action, target_type, target_id) VALUES ('purge', 'users', 1)"));
// Une cible purgée ne doit pas faire disparaître son historique.
$db->exec("INSERT INTO clients (id, first_name, last_name) VALUES (9999, 'Temp', 'Journal')");
$targetLog = $model->record('purge', 3, 'clients', 9999);
$db->exec('DELETE FROM clients WHERE id = 9999');
check((int) $db->query("SELECT target_id FROM audit_logs WHERE id = $targetLog")->fetchColumn() === 9999, 'Trace conservée après purge');
// L'effacement éventuel d'un acteur conserve aussi la trace.
$db->exec("INSERT INTO users (id, name, email, password_hash) VALUES (9999, 'Temp', 'audit@example.test', 'hash')");
$actorLog = $model->record('login_failed', 9999, 'users', null);
$db->exec('DELETE FROM users WHERE id = 9999');
check($db->query("SELECT actor_id FROM audit_logs WHERE id = $actorLog")->fetchColumn() === null, 'Acteur effacé sans perte de trace');
$before = $db->query('SELECT * FROM clients ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$db->exec('DROP TABLE audit_logs');
$sql = file_get_contents(__DIR__ . '/../database/migrations/002_audit_logs.sql');
$db->exec($sql);
$model->record('login_failed', null, 'users', null);
$db->exec($sql);
check((int) $db->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn() === 1, 'Migration répétable sans effacer le journal');
check($before === $db->query('SELECT * FROM clients ORDER BY id')->fetchAll(PDO::FETCH_ASSOC), 'Migration sans modification des clients');
check($db->query('PRAGMA foreign_key_check')->fetchAll() === [], 'Clés étrangères valides');
echo "$checks contrôles réussis.\n";
