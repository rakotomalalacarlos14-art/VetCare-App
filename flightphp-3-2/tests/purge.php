<?php

/** php tests/purge.php — suppression définitive sur SQLite en mémoire. */
declare(strict_types=1);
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
        check($e->getCode() === $code, 'Code attendu : ' . $code);
        return;
    }
    throw new RuntimeException('Suppression interdite acceptée');
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
$model = new DeletionModel($db);
$user = ['id' => 1, 'role' => 'utilisateur'];
$manager = ['id' => 2, 'role' => 'gestionnaire'];
$admin = ['id' => 3, 'role' => 'administrateur'];

foreach (['clients', 'produits', 'commandes'] as $type) {
    foreach ([$user, $manager, ['id' => 0, 'role' => 'inconnu']] as $actor) {
        denied(fn () => $model->purge($type, 1, $actor), 403);
    }
    denied(fn () => $model->purge($type, 1, $admin), 404);
    check($model->find($type, 1) !== null && $model->findDeleted($type, 1) === null, 'Élément actif protégé');
    denied(fn () => $model->purge($type, 99999, $admin), 404);
}
foreach (['users', 'products', 'clients; DROP TABLE users; --'] as $type) {
    denied(fn () => $model->purge($type, 1, $admin), 404);
}
check((int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn() === 3, 'Tables hors périmètre protégées');
$model->archive('clients', 1, $manager);
$model->archive('produits', 2, $manager);
$model->archive('commandes', 1, $manager);
check($model->blockedReason('clients', 1) !== null, 'Client lié bloqué');
check($model->blockedReason('produits', 2) !== null, 'Produit lié bloqué');
denied(fn () => $model->purge('clients', 1, $admin), 409);
denied(fn () => $model->purge('produits', 2, $admin), 409);
check($model->findDeleted('clients', 1) !== null && $model->findDeleted('produits', 2) !== null, 'Éléments conservés après refus');
check((int) $db->query('SELECT SUM(quantity * unit_price) FROM order_lines WHERE order_id = 1')->fetchColumn() === 70000, 'Prix historiques conservés');
$lines = $db->query('SELECT * FROM order_lines ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$db->exec("CREATE TRIGGER test_failure BEFORE DELETE ON orders BEGIN SELECT RAISE(ABORT, 'test failure'); END");
denied(fn () => $model->purge('commandes', 1, $admin), 409);
check($lines === $db->query('SELECT * FROM order_lines ORDER BY id')->fetchAll(PDO::FETCH_ASSOC), 'Rollback restaure toutes les lignes');
check($model->findDeleted('commandes', 1) !== null, 'Rollback conserve la commande');
check(!$db->inTransaction(), 'Transaction fermée après échec');
$db->exec('DROP TRIGGER test_failure');
$model->purge('commandes', 1, $admin);
check((int) $db->query('SELECT COUNT(*) FROM orders WHERE id = 1')->fetchColumn() === 0, 'Commande effacée');
check($db->query('SELECT * FROM order_lines WHERE order_id = 1')->fetchAll() === [], 'Lignes effacées avec la commande');
check($model->blockedReason('produits', 2) === null, 'Produit libéré de la référence');
$model->purge('produits', 2, $admin);
check((int) $db->query('SELECT COUNT(*) FROM products WHERE id = 2')->fetchColumn() === 0, 'Produit effacé après suppression de sa commande');
check($model->countDeleted() === 1, 'Corbeille actualisée');
denied(fn () => $model->purge('commandes', 1, $admin), 404);
$db->exec('UPDATE animals SET deleted_at = CURRENT_TIMESTAMP WHERE client_id = 1');
denied(fn () => $model->purge('clients', 1, $admin), 409);
check($model->findDeleted('clients', 1) !== null, 'Animaux même archivés bloquent le client');
$db->exec("INSERT INTO clients (id, first_name, last_name) VALUES (99, 'Sans', 'Lien')");
$model->archive('clients', 99, $admin);
check($model->blockedReason('clients', 99) === null, 'Client sans lien autorisé');
$model->purge('clients', 99, $admin);
check((int) $db->query('SELECT COUNT(*) FROM clients WHERE id = 99')->fetchColumn() === 0, 'Client sans lien effacé');
$model->archive('produits', 5, $admin);
$model->purge('produits', 5, $admin);
check((int) $db->query('SELECT COUNT(*) FROM products WHERE id = 5')->fetchColumn() === 0, 'Produit sans lien effacé');
$db->exec('INSERT INTO orders (id, client_id, user_id) VALUES (99, 2, 1)');
$model->archive('commandes', 99, $admin);
$model->purge('commandes', 99, $admin);
check((int) $db->query('SELECT COUNT(*) FROM orders WHERE id = 99')->fetchColumn() === 0, 'Commande sans ligne effacée');
check(!$db->inTransaction(), 'Aucune transaction ouverte');
check($db->query('PRAGMA foreign_key_check')->fetchAll() === [], 'Références intactes');
check($db->query('PRAGMA integrity_check')->fetchColumn() === 'ok', 'Intégrité SQLite');
echo "$checks contrôles réussis.\n";
