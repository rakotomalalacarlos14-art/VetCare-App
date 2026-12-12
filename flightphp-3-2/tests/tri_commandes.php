<?php

/**
 * php tests/tri_commandes.php — tri de la liste des commandes sur toutes les pages.
 * Base SQLite en mémoire : la vraie base n'est pas touchée.
 */
declare(strict_types=1);
require __DIR__ . '/../app/models/OrderModel.php';
require __DIR__ . '/../app/models/DashboardModel.php';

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
$db->exec("INSERT INTO clients (id, first_name, last_name) VALUES (3, 'Aina', 'Rabe'), (4, 'Zo', 'Andry')");
$db->exec('DELETE FROM order_lines; DELETE FROM orders');
$orders = new OrderModel($db);

// 47 commandes au hasard (tirage fixe), avec des égalités volontaires (même client, même date, même total).
mt_srand(7);
$statuses = array_keys(OrderModel::STATUSES);
for ($id = 1; $id <= 47; $id++) {
    $date = sprintf('2026-12-%02d 10:00:00', mt_rand(1, 5));
    $db->prepare('INSERT INTO orders (id, client_id, user_id, status, created_at) VALUES (?, ?, ?, ?, ?)')
        ->execute([$id, mt_rand(1, 4), mt_rand(1, 3), $statuses[mt_rand(0, 3)], $date]);
    if ($id % 9 !== 0) { // quelques commandes sans ligne : total 0
        $db->prepare('INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (?, 1, ?, 5000)')->execute([$id, mt_rand(1, 3)]);
    }
}

/** Toutes les pages de la liste mises bout à bout. */
$all = function (array $params) use ($orders): array {
    $rows = [];
    for ($page = 1; $chunk = $orders->findPage($page, 10, $params); $page++) array_push($rows, ...$chunk);
    return $rows;
};
$rank = array_flip($statuses); // brouillon, validée, livrée, annulée
$keys = [
    'numero' => fn ($o) => [(int) $o['id']],
    'client' => fn ($o) => [$o['last_name'], $o['first_name']],
    'auteur' => fn ($o) => [$o['user_name']],
    'statut' => fn ($o) => [$rank[$o['status']]],
    'date'   => fn ($o) => [$o['created_at']],
    'total'  => fn ($o) => [(int) $o['total']],
];
check(array_keys($keys) === array_keys(OrderModel::SORTS), 'Chaque colonne triable est testée');

foreach ($keys as $sort => $key) {
    foreach (['asc', 'desc'] as $order) {
        $rows = $all(['tri' => $sort, 'ordre' => $order]);
        $label = "Tri $sort $order";
        check(count($rows) === 47, "$label : toutes les commandes");
        check(count(array_unique(array_column($rows, 'id'))) === 47, "$label : aucune commande en double entre les pages");
        for ($i = 1; $i < 47; $i++) {
            // Clé de tri, puis numéro pour départager : l'ordre doit être respecté d'une page à l'autre.
            $previous = [...$key($rows[$i - 1]), (int) $rows[$i - 1]['id']];
            $current = [...$key($rows[$i]), (int) $rows[$i]['id']];
            check(($order === 'asc' ? $previous <=> $current : $current <=> $previous) < 0, "$label : ligne " . ($i + 1));
        }
    }
}

$default = array_column($all([]), 'id');
check($default === array_column($all(['tri' => 'date', 'ordre' => 'desc']), 'id'), 'Par défaut : plus récentes en premier');
check($default === array_column($all(['tri' => 'inconnu', 'ordre' => 'desc']), 'id'), 'Colonne inconnue : tri par date');

$filtered = $all(['statut' => 'ventes', 'tri' => 'total', 'ordre' => 'desc']);
check(count($filtered) === $orders->count(['statut' => 'ventes']), 'Tri et filtre ensemble : même nombre que le comptage');
check(array_diff(array_column($filtered, 'status'), OrderModel::SALE_STATUSES) === [], 'Tri et filtre ensemble : seulement les ventes');

echo "$checks contrôles réussis.\n";
