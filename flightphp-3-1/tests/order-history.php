<?php

/** php tests/order-history.php — enregistrement atomique de l'historique sur SQLite en mémoire. */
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
    try { $action(); } catch (RuntimeException $e) { check($e->getCode() === $code, 'Refus attendu'); return; }
    throw new RuntimeException('Action interdite acceptée');
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
$model = new OrderModel($db);
$user = ['id' => 1, 'role' => 'utilisateur'];
$manager = ['id' => 2, 'role' => 'gestionnaire'];
$other = ['id' => 3, 'role' => 'utilisateur'];
check((int) $db->query('SELECT COUNT(*) FROM order_status_history')->fetchColumn() === 0, 'Pas de faux événement initial');
denied(fn () => $model->changeStatus(1, 'validated', $other), 403);
denied(fn () => $model->changeStatus(1, 'delivered', $user), 409);
denied(fn () => $model->changeStatus(1, 'cancelled', $user), 403);
check((int) $db->query('SELECT COUNT(*) FROM order_status_history')->fetchColumn() === 0, 'Refus sans événement');
$model->changeStatus(1, 'validated', $user);
$row = $db->query('SELECT * FROM order_status_history')->fetch(PDO::FETCH_ASSOC);
check((int) $row['order_id'] === 1 && $row['old_status'] === 'draft' && $row['new_status'] === 'validated' && (int) $row['user_id'] === 1, 'Ancien statut, nouveau statut et auteur exacts');
check(abs(time() - strtotime($row['created_at'] . ' UTC')) < 5, 'Date automatique UTC');
denied(fn () => $model->changeStatus(1, 'validated', $user), 409);
check((int) $db->query('SELECT COUNT(*) FROM order_status_history')->fetchColumn() === 1, 'Double envoi sans doublon');
$model->changeStatus(1, 'delivered', $manager);
check($db->query('SELECT old_status, new_status, user_id FROM order_status_history ORDER BY id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC) === ['old_status' => 'validated', 'new_status' => 'delivered', 'user_id' => 2], 'Deuxième transition avec son auteur');
denied(fn () => $model->changeStatus(1, 'cancelled', $manager), 409);
$db->exec('INSERT INTO orders (id, client_id, user_id) VALUES (2, 1, 1)');
$model->changeStatus(2, 'cancelled', $manager);
check($db->query('SELECT new_status FROM order_status_history WHERE order_id=2')->fetchColumn() === 'cancelled', 'Annulation historisée');
$db->exec('INSERT INTO orders (id, client_id, user_id) VALUES (3, 1, 1)');
$db->exec("CREATE TRIGGER reject_history BEFORE INSERT ON order_status_history BEGIN SELECT RAISE(ABORT, 'historique indisponible'); END");
try { $model->changeStatus(3, 'cancelled', $manager); throw new LogicException('Transition acceptée'); } catch (PDOException $e) {}
check($model->findById(3)['status'] === 'draft', 'Statut annulé si historique indisponible');
check((int) $db->query('SELECT COUNT(*) FROM order_status_history WHERE order_id=3')->fetchColumn() === 0, 'Aucun événement partiel');
check(!$db->inTransaction(), 'Transaction fermée après échec');
$db->exec('DROP TRIGGER reject_history');
$db->exec('UPDATE orders SET deleted_at=CURRENT_TIMESTAMP WHERE id=2');
check((int) $db->query('SELECT COUNT(*) FROM order_status_history WHERE order_id=2')->fetchColumn() === 1, 'Archivage conserve historique');
$db->exec('DELETE FROM orders WHERE id=2');
check((int) $db->query('SELECT COUNT(*) FROM order_status_history WHERE order_id=2')->fetchColumn() === 0, 'Purge retire historique de la commande');
// Migration depuis une base sans la table, puis relance après un événement.
$before = $db->query('SELECT * FROM orders ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$db->exec('DROP TABLE order_status_history');
$sql = file_get_contents(__DIR__ . '/../database/migrations/003_order_status_history.sql');
$db->exec($sql);
check((int) $db->query('SELECT COUNT(*) FROM order_status_history')->fetchColumn() === 0, 'Migration sans historique inventé');
$model->changeStatus(3, 'cancelled', $manager);
$db->exec($sql);
check((int) $db->query('SELECT COUNT(*) FROM order_status_history')->fetchColumn() === 1, 'Migration répétée conserve événements');
$after = $db->query('SELECT * FROM orders ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$before[1]['status'] = 'cancelled';
check($before === $after, 'Migration préserve les commandes');
try {
    $db->exec("INSERT INTO order_status_history (order_id,old_status,new_status,user_id) VALUES (3,'draft','delivered',1)");
    throw new LogicException('Transition SQL acceptée');
} catch (PDOException $e) { check(true, 'Schéma refuse saut de statut'); }
check($db->query('PRAGMA foreign_key_check')->fetchAll() === [], 'Références intactes');
// Lecture : événements d'une seule commande, ordre stable, auteur éventuellement effacé.
check($model->statusHistory(99999) === [], 'Commande absente sans historique');
$db->exec('INSERT INTO orders (id, client_id, user_id) VALUES (4, 1, 1)');
check($model->statusHistory(4) === [], 'Commande neuve sans historique');
$db->exec('INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (4, 1, 1, 30000)');
$model->changeStatus(4, 'validated', $user);
$model->changeStatus(4, 'delivered', $manager);
$db->exec("UPDATE order_status_history SET created_at='2026-12-12 12:00:00' WHERE order_id=4");
$history = $model->statusHistory(4);
check(count($history) === 2 && array_column($history, 'new_status') === ['validated', 'delivered'], 'Ordre chronologique stable à date identique');
check(array_column($history, 'user_name') === ['Utilisateur Démo', 'Gestionnaire Démo'], 'Noms des auteurs joints');
check(count($model->statusHistory(3)) === 1 && (int) $model->statusHistory(3)[0]['order_id'] === 3, 'Lecture limitée à la commande demandée');
$db->exec("INSERT INTO users (id,name,email,password_hash) VALUES (9999,'Temp','history@example.test','hash')");
$db->exec('INSERT INTO orders (id,client_id,user_id) VALUES (5,1,1)');
$model->changeStatus(5, 'cancelled', ['id'=>9999,'role'=>'gestionnaire']);
$db->exec('DELETE FROM users WHERE id=9999');
check($model->statusHistory(5)[0]['user_id'] === null && $model->statusHistory(5)[0]['user_name'] === null, 'Événement lisible après effacement auteur');
echo "$checks contrôles réussis.\n";
