<?php

/** php tests/order-write.php — SQLite en mémoire, aucune donnée locale modifiée. */
declare(strict_types=1);
require __DIR__ . '/../app/models/OrderModel.php';

$checks = 0;
function check(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) throw new RuntimeException($label);
    $checks++;
}
function denied(callable $action, int $code): void
{
    try { $action(); } catch (RuntimeException $e) {
        check($e->getCode() === $code, 'Code du refus attendu : ' . $code);
        return;
    }
    throw new RuntimeException('Action interdite acceptée');
}
function invalid(callable $action): void
{
    try { $action(); } catch (OrderValidationException) {
        check(true, 'Validation rejetée');
        return;
    }
    throw new RuntimeException('Données invalides acceptées');
}

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
$model = new OrderModel($db);
$user = ['id' => 1, 'role' => 'utilisateur'];
$manager = ['id' => 2, 'role' => 'gestionnaire'];
$db->exec("INSERT INTO users (id, name, email, password_hash) VALUES (4, 'Autre', 'autre@example.com', 'test')");
$other = ['id' => 4, 'role' => 'utilisateur'];
$input = ['client_id' => '1', 'user_id' => '3', 'status' => 'delivered', 'lines' => [
    ['product_id' => '1', 'quantity' => '1', 'unit_price' => '1'],
    ['product_id' => '2', 'quantity' => '2', 'unit_price' => '1'],
]];
$id = $model->save(null, $input, $user);
$order = $model->findById($id);
check((int) $order['user_id'] === 1 && $order['status'] === 'draft', 'Auteur et statut imposés côté serveur');
$lines = $model->lines($id);
check(count($lines) === 2, 'Création de deux lignes');
check((int) $lines[0]['unit_price'] === 30000 && (int) $lines[1]['unit_price'] === 20000, 'Prix injecté ignoré');
$db->exec('UPDATE products SET price = 99999 WHERE id = 2');
$input['client_id'] = '2';
$input['lines'][1]['quantity'] = '3';
$input['lines'][] = ['product_id' => '3', 'quantity' => '1'];
$model->save($id, $input, $user);
$lines = $model->lines($id);
check(count($lines) === 3 && (int) $lines[1]['quantity'] === 3, 'Ajout et changement de quantité');
check((int) $lines[1]['unit_price'] === 20000, 'Prix historique conservé après changement du catalogue');
check((int) $lines[2]['unit_price'] === 25000, 'Nouvel ajout au prix catalogue');
check((int) $model->findById($id)['client_id'] === 2, 'Changement du client');
$input['lines'] = [['product_id' => '2', 'quantity' => '1']];
$model->save($id, $input, $user);
check(count($model->lines($id)) === 1 && (int) $model->lines($id)[0]['unit_price'] === 20000, 'Retrait de lignes');

foreach (['0', '-1', '1.5', '1001', '999999999999999999999999', 'abc', [], ''] as $quantity) {
    invalid(fn () => $model->save($id, ['client_id' => '2', 'lines' => [['product_id' => '2', 'quantity' => $quantity]]], $user));
}
foreach (['99999', 'abc', [], ''] as $clientId) {
    invalid(fn () => $model->save($id, ['client_id' => $clientId, 'lines' => $input['lines']], $user));
}
foreach (['99999', 'abc', []] as $productId) {
    invalid(fn () => $model->save($id, ['client_id' => '2', 'lines' => [['product_id' => $productId, 'quantity' => '1']]], $user));
}
invalid(fn () => $model->save($id, ['client_id' => '2', 'lines' => []], $user));
invalid(fn () => $model->save($id, ['client_id' => '2', 'lines' => [['product_id' => '', 'quantity' => '1']]], $user));
invalid(fn () => $model->save($id, ['client_id' => '2', 'lines' => [$input['lines'][0], $input['lines'][0]]], $user));
invalid(fn () => $model->save(null, ['client_id' => '1', 'lines' => array_fill(0, 101, $input['lines'][0])], $user));
check(count($model->lines($id)) === 1 && (int) $model->lines($id)[0]['quantity'] === 1, 'Les erreurs conservent le brouillon');
denied(fn () => $model->save($id, $input, $other), 403);
denied(fn () => $model->save(99999, $input, $user), 404);
$model->save($id, $input, $manager);
check((int) $model->findById($id)['user_id'] === 1, 'Gestionnaire autorisé sans changer l’auteur');
foreach (['validated', 'delivered', 'cancelled'] as $status) {
    $db->exec("UPDATE orders SET status = '$status' WHERE id = $id");
    denied(fn () => $model->save($id, $input, $user), 409);
}
$db->exec("UPDATE orders SET status = 'draft' WHERE id = $id");
$db->exec('UPDATE products SET deleted_at = CURRENT_TIMESTAMP WHERE id = 2');
$model->save($id, $input, $user);
check((int) $model->lines($id)[0]['unit_price'] === 20000, 'Produit archivé déjà présent conservé');
invalid(fn () => $model->save(null, $input, $user));
$db->exec('UPDATE clients SET deleted_at = CURRENT_TIMESTAMP WHERE id = 2');
$model->save($id, $input, $user);
check((int) $model->findById($id)['client_id'] === 2, 'Client archivé déjà lié conservé');
invalid(fn () => $model->save(null, ['client_id' => '2', 'lines' => [['product_id' => '1', 'quantity' => '1']]], $user));
$db->exec("UPDATE orders SET deleted_at = CURRENT_TIMESTAMP WHERE id = $id");
denied(fn () => $model->save($id, $input, $user), 404);
$db->exec("UPDATE orders SET deleted_at = NULL WHERE id = $id");

// Provoquer une panne après la suppression des anciennes lignes : le rollback doit les restaurer.
$db->exec("CREATE TRIGGER test_failure BEFORE INSERT ON order_lines BEGIN SELECT RAISE(ABORT, 'test failure'); END");
$before = $model->lines($id);
$beforeOrders = $db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
try { $model->save($id, $input, $user); throw new RuntimeException('Panne non déclenchée'); }
catch (PDOException) { check($before === $model->lines($id), 'Rollback des lignes après panne'); }
try { $model->save(null, ['client_id' => '1', 'lines' => [['product_id' => '1', 'quantity' => '1']]], $user); throw new RuntimeException('Panne non déclenchée'); }
catch (PDOException) { check($beforeOrders === $db->query('SELECT COUNT(*) FROM orders')->fetchColumn(), 'Pas de commande partielle après panne'); }
check(!$db->inTransaction(), 'Transaction fermée après erreur');
check($db->query('PRAGMA foreign_key_check')->fetchAll() === [], 'Intégrité des références');
echo "$checks contrôles réussis.\n";
