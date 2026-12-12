<?php

/** php tests/audit-roles.php — droits et atomicité des changements de rôle. */
declare(strict_types=1);
require __DIR__ . '/../app/models/UserModel.php';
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
    throw new RuntimeException('Action interdite acceptée');
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
$model = new UserModel($db);
foreach ([1, 2, 99999] as $actor) denied(fn () => $model->changeRole(1, 'administrateur', $actor), 403);
denied(fn () => $model->changeRole(99999, 'utilisateur', 3), 404);
denied(fn () => $model->changeRole(1, 'root', 3), 422);
denied(fn () => $model->changeRole(3, 'utilisateur', 3), 409);
check((int) $db->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn() === 0, 'Refus sans fausse trace de changement');
check($model->changeRole(1, 'gestionnaire', 3), 'Changement accepté');
check($model->findById(1)['role'] === 'gestionnaire', 'Rôle changé en base');
$row = $db->query('SELECT * FROM audit_logs')->fetch(PDO::FETCH_ASSOC);
check($row['action'] === 'role_changed' && (int) $row['actor_id'] === 3 && $row['target_type'] === 'users' && (int) $row['target_id'] === 1, 'Trace avec administrateur et compte ciblé');
check(!$model->changeRole(1, 'gestionnaire', 3), 'Rôle identique sans modification');
check((int) $db->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn() === 1, 'Rôle identique sans doublon');
$db->exec("CREATE TRIGGER reject_audit BEFORE INSERT ON audit_logs BEGIN SELECT RAISE(ABORT, 'journal indisponible'); END");
try { $model->changeRole(1, 'administrateur', 3); throw new LogicException('Changement accepté'); } catch (PDOException $e) {}
check($model->findById(1)['role'] === 'gestionnaire', 'Rôle inchangé si journal en échec');
check(!$db->inTransaction(), 'Transaction fermée après échec');
$db->exec('DROP TRIGGER reject_audit');
check($model->changeRole(1, 'administrateur', 3), 'Promotion possible');
check($model->changeRole(3, 'utilisateur', 1), 'Rétrogradation possible avec un autre administrateur');
denied(fn () => $model->changeRole(2, 'administrateur', 3), 403);
check($model->findById(2)['role'] === 'gestionnaire', 'Ancien administrateur immédiatement refusé');
check((int) $db->query('SELECT COUNT(*) FROM audit_logs')->fetchColumn() === 3, 'Une trace par changement effectif');
echo "$checks contrôles réussis.\n";
