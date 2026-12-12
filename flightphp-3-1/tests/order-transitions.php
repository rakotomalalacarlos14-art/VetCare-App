<?php

/** php tests/order-transitions.php — matrice complète sur SQLite en mémoire. */
declare(strict_types=1);
require __DIR__ . '/../app/models/OrderModel.php';
$checks = 0;
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++;
}
function denied(callable $action, int $code): void
{
    try { $action(); } catch (RuntimeException $e) {
        check($e->getCode() === $code, 'Code attendu : ' . $code . ', obtenu : ' . $e->getCode());
        return;
    }
    throw new RuntimeException('Transition interdite acceptée');
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
$model = new OrderModel($db);
$user = ['id' => 1, 'role' => 'utilisateur'];
$other = ['id' => 4, 'role' => 'utilisateur'];
$manager = ['id' => 2, 'role' => 'gestionnaire'];
$admin = ['id' => 3, 'role' => 'administrateur'];
$lines = $model->lines(1);

// Attentes indépendantes : aucun saut, retour arrière ou changement après un état final.
foreach ([$user, $other, $manager, $admin] as $actor) {
    foreach (['draft', 'validated', 'delivered', 'cancelled'] as $from) {
        foreach (['draft', 'validated', 'delivered', 'cancelled', 'inconnu', ''] as $to) {
            $db->prepare('UPDATE orders SET status = ? WHERE id = 1')->execute([$from]);
            $owns = $actor['id'] !== 4;
            $staff = in_array($actor['id'], [2, 3], true);
            $allowed = $owns && (($from === 'draft' && $to === 'validated')
                || ($from === 'validated' && $to === 'delivered')
                || ($staff && in_array($from, ['draft', 'validated'], true) && $to === 'cancelled'));
            if ($allowed) {
                $model->changeStatus(1, $to, $actor);
                check($model->findById(1)['status'] === $to, 'Transition autorisée appliquée');
            } else {
                $code = !$owns || ($to === 'cancelled' && !$staff) ? 403 : 409;
                denied(fn () => $model->changeStatus(1, $to, $actor), $code);
                check($model->findById(1)['status'] === $from, 'Refus sans changement');
            }
            check(!$db->inTransaction(), 'Transaction fermée');
        }
    }
}
check($model->lines(1) === $lines, 'Lignes et prix inchangés après transitions');
check((int) $model->findById(1)['total'] === 70000, 'Total conservé');
$db->exec("UPDATE orders SET status = 'draft' WHERE id = 1");
$model->changeStatus(1, 'validated', $user);
denied(fn () => $model->changeStatus(1, 'validated', $user), 409);
$model->changeStatus(1, 'delivered', $user);
denied(fn () => $model->save(1, [], $manager), 409);
$db->exec("UPDATE orders SET status = 'draft' WHERE id = 1");
$model->changeStatus(1, 'cancelled', $manager);
denied(fn () => $model->save(1, [], $user), 409);
check(OrderModel::transitions($model->findById(1), $admin) === [], 'Aucun bouton après annulation');
$db->exec("INSERT INTO orders (id, client_id, user_id) VALUES (2, 1, 1)");
denied(fn () => $model->changeStatus(2, 'validated', $user), 409);
check($model->findById(2)['status'] === 'draft', 'Commande vide non validée');
$model->changeStatus(2, 'cancelled', $manager);
check($model->findById(2)['status'] === 'cancelled', 'Brouillon vide annulable');
denied(fn () => $model->changeStatus(99999, 'validated', $user), 404);
$db->exec('UPDATE orders SET deleted_at = CURRENT_TIMESTAMP WHERE id = 1');
denied(fn () => $model->changeStatus(1, 'validated', $manager), 404);
check($db->query('PRAGMA foreign_key_check')->fetchAll() === [], 'Références intactes');
echo "$checks contrôles réussis.\n";
