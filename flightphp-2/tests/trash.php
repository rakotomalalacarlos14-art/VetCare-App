<?php

/** php tests/trash.php — consultation de la corbeille sur SQLite en mémoire. */
declare(strict_types=1);
require __DIR__ . '/../app/models/DeletionModel.php';
$checks = 0;
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++;
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
$model = new DeletionModel($db);
$manager = ['id' => 2, 'role' => 'gestionnaire'];
check($model->countDeleted() === 0, 'Comptage vide');
check($model->deletedPage(1, 10) === [], 'Liste vide');
foreach (['clients', 'produits', 'commandes'] as $type) $model->archive($type, 1, $manager);
check($model->countDeleted() === 3, 'Trois types archivés');
$items = $model->deletedPage(1, 10);
check(count($items) === 3, 'Trois lignes malgré le même identifiant');
check(array_column($items, 'type') === ['clients', 'commandes', 'produits'], 'Ordre stable entre types');
$names = array_column($items, 'name', 'type');
check($names['clients'] === 'Marie Rabe', 'Nom complet du client');
check($names['produits'] === 'Consultation', 'Nom du produit');
check($names['commandes'] === 'Commande n°1', 'Numéro de commande');
check(count(array_filter(array_column($items, 'deleted_at'))) === 3, 'Dates présentes');
$db->exec("UPDATE clients SET deleted_at = '2026-12-10 10:00:00' WHERE id = 1");
$db->exec("UPDATE products SET deleted_at = '2026-12-11 10:00:00' WHERE id = 1");
$db->exec("UPDATE orders SET deleted_at = '2026-12-11 11:00:00' WHERE id = 1");
check(array_column($model->deletedPage(1, 10), 'type') === ['commandes', 'produits', 'clients'], 'Plus récemment supprimé en premier');
check($model->countDeleted() === 3, 'Éléments actifs exclus');

for ($i = 100; $i < 112; $i++) {
    $db->exec("INSERT INTO clients (id, first_name, last_name, deleted_at) VALUES ($i, 'Client', 'Archivé', '2026-12-11 12:00:00')");
}
check($model->countDeleted() === 15, 'Comptage pour pagination');
$first = $model->deletedPage(1, 10);
$second = $model->deletedPage(2, 10);
check(count($first) === 10 && count($second) === 5, 'Deux pages complètes');
$key = fn (array $item): string => $item['type'] . ':' . $item['id'];
check(array_intersect(array_map($key, $first), array_map($key, $second)) === [], 'Aucun doublon entre pages');
check((int) $first[0]['id'] === 111 && (int) $second[0]['id'] === 101, 'Pagination stable à date identique');
check($model->deletedPage(3, 10) === [], 'Page au-delà des données');
$before = $db->query('SELECT * FROM orders')->fetchAll(PDO::FETCH_ASSOC);
$lines = $db->query('SELECT * FROM order_lines')->fetchAll(PDO::FETCH_ASSOC);
$model->countDeleted();
$model->deletedPage(1, 10);
check($before === $db->query('SELECT * FROM orders')->fetchAll(PDO::FETCH_ASSOC), 'Consultation sans modification des commandes');
check($lines === $db->query('SELECT * FROM order_lines')->fetchAll(PDO::FETCH_ASSOC), 'Consultation sans modification des lignes');
check((int) $db->query('SELECT COUNT(*) FROM clients')->fetchColumn() === 14, 'Aucun client effacé');
check($db->query('PRAGMA foreign_key_check')->fetchAll() === [], 'Intégrité des références');
echo "$checks contrôles réussis.\n";
