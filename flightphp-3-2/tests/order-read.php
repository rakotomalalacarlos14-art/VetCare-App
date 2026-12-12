<?php

/** php tests/order-read.php — lecture et calculs sur SQLite en mémoire. */
declare(strict_types=1);
require __DIR__ . '/../app/models/OrderModel.php';
$checks = 0;
function check(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) throw new RuntimeException($label);
    $checks++;
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
$model = new OrderModel($db);
$user = ['id' => 1, 'role' => 'utilisateur'];
check($model->count() === 1, 'Nombre initial');
check((int) $model->findById(1)['total'] === 70000, 'Total de démonstration');
check((int) $model->findPage(1, 10)[0]['total'] === 70000, 'Total identique dans la liste');
check(array_map(fn ($line) => (int) $line['subtotal'], $model->lines(1)) === [30000, 40000], 'Sous-totaux');
check($model->findById(999999) === null, 'Commande inexistante');
check($model->findById(1)['first_name'] === 'Marie' && $model->findById(1)['user_name'] === 'Utilisateur Démo', 'Client et auteur joints');

$input = ['client_id' => '1', 'lines' => [['product_id' => '1', 'quantity' => '2'], ['product_id' => '2', 'quantity' => '3']]];
$id = $model->save(null, $input, $user);
check((int) $model->findById($id)['total'] === 120000, 'Total après création');
$input['lines'][0]['quantity'] = '4';
$model->save($id, $input, $user);
check((int) $model->findById($id)['total'] === 180000, 'Recalcul après changement de quantité');
$input['lines'][] = ['product_id' => '3', 'quantity' => '2'];
$model->save($id, $input, $user);
check((int) $model->findById($id)['total'] === 230000, 'Recalcul après ajout de ligne');
array_shift($input['lines']);
$model->save($id, $input, $user);
check((int) $model->findById($id)['total'] === 110000, 'Recalcul après retrait de ligne');
$db->exec('UPDATE products SET price = 1 WHERE id IN (2, 3)');
check((int) $model->findById($id)['total'] === 110000, 'Prix du catalogue sans effet sur le total historique');
$model->save($id, $input, $user);
check((int) $model->findById($id)['total'] === 110000, 'Prix historique conservé après réenregistrement');
$db->exec('UPDATE products SET deleted_at = CURRENT_TIMESTAMP WHERE id = 2');
$db->exec('UPDATE clients SET deleted_at = CURRENT_TIMESTAMP WHERE id = 1');
check(count($model->lines($id)) === 2 && (int) $model->findById($id)['total'] === 110000, 'Références archivées conservées dans les calculs');
check($model->findById($id)['client_deleted_at'] !== null, 'Client archivé signalé');
foreach ($model->findPage(1, 10) as $order) {
    $sum = array_sum(array_column($model->lines((int) $order['id']), 'subtotal'));
    check((int) $order['total'] === (int) $sum, 'Liste, détail et sous-totaux cohérents');
}

// Une commande historique sans ligne reste lisible avec un total de zéro.
$db->exec('INSERT INTO orders (id, client_id, user_id) VALUES (99, 2, 1)');
check((int) $model->findById(99)['total'] === 0 && $model->lines(99) === [], 'Commande sans ligne');
$db->exec('UPDATE orders SET deleted_at = CURRENT_TIMESTAMP WHERE id = 1');
check($model->findById(1) === null && $model->count() === 2, 'Commande supprimée exclue');
for ($i = 100; $i < 112; $i++) $db->exec("INSERT INTO orders (id, client_id, user_id) VALUES ($i, 2, 1)");
check($model->count() === 14, 'Comptage pour pagination');
$first = $model->findPage(1, 10);
$second = $model->findPage(2, 10);
check(count($first) === 10 && count($second) === 4, 'Deux pages');
check((int) $first[0]['id'] === 111 && (int) $second[0]['id'] === 101, 'Ordre stable, plus récent en premier');
check(array_intersect(array_column($first, 'id'), array_column($second, 'id')) === [], 'Aucun doublon entre pages');
$db->exec('UPDATE orders SET deleted_at = CURRENT_TIMESTAMP');
check($model->count() === 0 && $model->findPage(1, 10) === [], 'Liste vide');
check($db->query('PRAGMA foreign_key_check')->fetchAll() === [], 'Intégrité des références');
echo "$checks contrôles réussis.\n";
