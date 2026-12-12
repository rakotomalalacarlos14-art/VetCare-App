<?php

/** php tests/deletions.php — suppression logique sur SQLite en mémoire. */
declare(strict_types=1);
require __DIR__ . '/../app/helpers.php';
require __DIR__ . '/../app/models/ClientModel.php';
require __DIR__ . '/../app/models/ProductModel.php';
require __DIR__ . '/../app/models/OrderModel.php';
require __DIR__ . '/../app/models/DeletionModel.php';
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
        check($e->getCode() === $code, 'Code de refus attendu : ' . $code);
        return;
    }
    throw new RuntimeException('Action interdite acceptée');
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
$model = new DeletionModel($db);
$clients = new ClientModel($db);
$products = new ProductModel($db);
$orders = new OrderModel($db);
$user = ['id' => 1, 'role' => 'utilisateur'];
$manager = ['id' => 2, 'role' => 'gestionnaire'];
$admin = ['id' => 3, 'role' => 'administrateur'];
$params = ['tri' => 'nom', 'ordre' => 'asc', 'q' => ''];

foreach (['clients', 'produits', 'commandes'] as $type) {
    check($model->find($type, 1) !== null, 'Élément actif trouvé');
    foreach ([$user, ['id' => 0, 'role' => 'inconnu']] as $actor) {
        denied(fn () => $model->archive($type, 1, $actor), 403);
    }
    check($model->find($type, 1) !== null, 'Élément préservé après refus');
    denied(fn () => $model->archive($type, 99999, $manager), 404);
}
foreach (['users', 'orders', 'clients; DROP TABLE users; --'] as $type) {
    denied(fn () => $model->archive($type, 1, $admin), 404);
}
check((int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn() === 3, 'Tables hors périmètre protégées');

$model->archive('produits', 2, $manager);
$deletedAt = $db->query('SELECT deleted_at FROM products WHERE id = 2')->fetchColumn();
check(is_string($deletedAt) && $deletedAt !== '', 'Date de suppression du produit');
check($model->find('produits', 2) === null && $products->findById(2) === null, 'Produit masqué du détail');
check($products->count($params + ['categorie' => '2']) === 0, 'Produit masqué des filtres');
check($products->count(array_replace($params, ['q' => 'Croquettes'])) === 0, 'Produit masqué de la recherche');
check(!in_array(2, array_column($products->findPage($params, 1, 10), 'id')), 'Produit absent de la liste');
check(!in_array(2, array_column($orders->products(), 'id')), 'Produit absent des nouvelles commandes');
check(count($orders->lines(1)) === 2 && (int) $orders->findById(1)['total'] === 70000, 'Historique et total conservés');
denied(fn () => $model->archive('produits', 2, $manager), 404);
check($db->query('SELECT deleted_at FROM products WHERE id = 2')->fetchColumn() === $deletedAt, 'Archivage répété sans changement');

$model->archive('clients', 1, $manager);
check($clients->findById(1) === null && $clients->count(array_replace($params, ['q' => 'Marie'])) === 0, 'Client masqué du détail et de la recherche');
check(!in_array(1, array_column($clients->findPage($params, 1, 10), 'id')), 'Client absent de la liste');
check(!in_array(1, array_column($orders->clients(), 'id')), 'Client absent du sélecteur');
check($orders->findById(1) !== null && count($orders->lines(1)) === 2, 'Commande du client conservée');
check((int) $db->query('SELECT COUNT(*) FROM animals WHERE client_id = 1 AND deleted_at IS NULL')->fetchColumn() === 2, 'Animaux conservés sans cascade');
$db->exec("UPDATE orders SET status = 'delivered' WHERE id = 1");
$model->archive('commandes', 1, $manager);
check($orders->findById(1) === null && $orders->count() === 0, 'Commande masquée de la liste et du détail');
check($db->query('SELECT status FROM orders WHERE id = 1')->fetchColumn() === 'delivered', 'Archivage distinct de l’annulation');
check(count($orders->lines(1)) === 2, 'Lignes conservées après archivage');
check((int) $db->query('SELECT SUM(quantity * unit_price) FROM order_lines WHERE order_id = 1')->fetchColumn() === 70000, 'Prix historiques conservés après archivage');
$model->archive('produits', 5, $admin);
check($products->findById(5) === null, 'Administrateur autorisé à archiver');
check((int) $db->query('SELECT COUNT(*) FROM clients')->fetchColumn() === 2, 'Aucun client effacé');
check((int) $db->query('SELECT COUNT(*) FROM products')->fetchColumn() === 5, 'Aucun produit effacé');
check((int) $db->query('SELECT COUNT(*) FROM orders')->fetchColumn() === 1, 'Aucune commande effacée');
check($db->query('PRAGMA foreign_key_check')->fetchAll() === [], 'Clés étrangères intactes');
check($db->query('PRAGMA integrity_check')->fetchColumn() === 'ok', 'Intégrité SQLite');
echo "$checks contrôles réussis.\n";
