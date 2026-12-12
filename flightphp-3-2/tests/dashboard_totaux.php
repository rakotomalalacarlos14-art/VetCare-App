<?php

/**
 * php tests/dashboard_totaux.php — les chiffres du tableau de bord sont ceux de la liste des commandes.
 * Base SQLite en mémoire : la vraie base n'est pas touchée.
 */
declare(strict_types=1);
require __DIR__ . '/../app/models/OrderModel.php';
require __DIR__ . '/../app/models/DashboardModel.php';

$checks = 0;
function check(mixed $actual, mixed $expected, string $label): void
{
    global $checks;
    if ($actual !== $expected) {
        throw new RuntimeException("$label : " . json_encode($actual) . ' au lieu de ' . json_encode($expected));
    }
    $checks++;
}

$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
$db->exec('DELETE FROM order_lines; DELETE FROM orders');
$orders = new OrderModel($db);
$dashboard = new DashboardModel($db);

$addOrder = $db->prepare('INSERT INTO orders (client_id, user_id, status, created_at, deleted_at) VALUES (1, 1, ?, ?, ?)');
$addLine = $db->prepare('INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (?, 1, ?, ?)');
$add = function (string $status, string $utc, array $lines, bool $deleted = false) use ($db, $addOrder, $addLine): void {
    $addOrder->execute([$status, $utc, $deleted ? $utc : null]);
    $id = $db->lastInsertId();
    foreach ($lines as [$quantity, $price]) $addLine->execute([$id, $quantity, $price]);
};

// 1. Cas connus : valeurs attendues écrites à la main. Minuit à Madagascar = 21:00 UTC la veille.
$add('validated', '2026-12-09 20:59:59', [[1, 1000]]);           // 09/12 à 23:59:59
$add('validated', '2026-12-09 21:00:00', [[1, 2000], [2, 500]]); // 10/12 à 00:00
$add('delivered', '2026-12-10 20:59:59', [[3, 4000]]);           // 10/12 à 23:59:59
$add('draft', '2026-12-10 10:00:00', [[1, 100000]]);
$add('cancelled', '2026-12-10 10:00:00', [[1, 200000]]);
$add('validated', '2026-12-10 10:00:00', [[1, 400000]], true);   // supprimée
$add('validated', '2026-12-10 21:00:00', [[1, 8000]]);           // 11/12 à 00:00
$day = ['du' => '2026-12-10', 'au' => '2026-12-10'];
check($orders->count($day + ['statut' => 'ventes']), 2, 'Ventes du 10/12 dans la liste');
check($orders->totalAmount($day + ['statut' => 'ventes']), 15000, 'Montant des ventes du 10/12 dans la liste');
check($dashboard->revenue(...DashboardModel::dayBoundsUtc('2026-12-10')), ['revenue' => 15000, 'orders' => 2], "Chiffre d'affaires du 10/12");
check($orders->count($day + ['statut' => 'non-annulees']), 3, 'Commandes non annulées du 10/12');
check($orders->count($day), 4, 'Toutes les commandes du 10/12');
check(DashboardModel::localDay('2026-12-09 21:00:00'), '2026-12-10', 'Date affichée à minuit, heure de Madagascar');

// 2. 600 commandes au hasard (tirage fixe) : mêmes totaux partout, sur 100 périodes.
mt_srand(2026);
$statuses = array_keys(OrderModel::STATUSES);
$start = gmmktime(0, 0, 0, 9, 1, 2026);
$db->beginTransaction();
for ($i = 0; $i < 600; $i++) {
    $lines = [];
    for ($n = mt_rand(1, 3); $n > 0; $n--) $lines[] = [mt_rand(1, 5), mt_rand(1, 40) * 500];
    $add($statuses[mt_rand(0, 3)], gmdate('Y-m-d H:i:s', $start + mt_rand(0, 100 * 86400)), $lines, mt_rand(0, 9) === 0);
}
$db->commit();

for ($i = 0; $i < 100; $i++) {
    $first = mt_rand(0, 90);
    $du = gmdate('Y-m-d', $start + $first * 86400);
    $au = gmdate('Y-m-d', $start + ($first + ($i % 4 === 0 ? 0 : mt_rand(0, 90))) * 86400);
    $bounds = DashboardModel::rangeBoundsUtc($du, $au);
    $period = ['du' => $du, 'au' => $au];
    $label = "du $du au $au";

    $revenue = $dashboard->revenue(...$bounds);
    $sales = $period + ['statut' => 'ventes'];
    check($orders->count($sales), $revenue['orders'], "Nombre de ventes $label");
    check($orders->totalAmount($sales), $revenue['revenue'], "Chiffre d'affaires $label");

    // Somme des totaux affichés ligne par ligne, sur toutes les pages de la liste.
    $sum = 0;
    for ($page = 1; $rows = $orders->findPage($page, 10, $sales); $page++) $sum += array_sum(array_column($rows, 'total'));
    check((int) $sum, $revenue['revenue'], "Somme des lignes de la liste $label");

    $series = $dashboard->revenueSeries($du, $au, '2099-12-31');
    check(array_sum(array_column($series['points'], 'revenue')), $revenue['revenue'], "Somme des barres $label");

    $byStatus = $dashboard->ordersByStatus(...$bounds);
    foreach ($byStatus as $status => $n) check($orders->count($period + ['statut' => $status]), $n, "Statut $status $label");
    check($orders->count($period + ['statut' => 'non-annulees']), array_sum($byStatus) - $byStatus['cancelled'], "Commandes non annulées $label");
}
check($orders->count(['statut' => 'draft']), $dashboard->pendingCount(), 'Commandes en attente');

// 3. La page de la liste montre bien les filtres ouverts depuis le tableau de bord.
require __DIR__ . '/../app/helpers.php';
$listPage = function (array $params, int $total, array $orders): string {
    $page = $pageCount = 1;
    $totalAmount = 0;
    ob_start();
    require __DIR__ . '/../app/views/orders/list.php';
    return (string) ob_get_clean();
};
$params = ['statut' => 'ventes', 'du' => '2026-12-01', 'au' => '2026-12-31', 'tri' => 'date', 'ordre' => 'desc'];
$html = $listPage($params, 1, $orders->findPage(1, 1, $params));
check(str_contains($html, '<option value="ventes" selected>'), true, 'Filtre de statut affiché et sélectionné');
check(str_contains($html, 'name="du" type="date" value="2026-12-01"'), true, 'Date de début affichée');
check(str_contains($html, 'name="au" type="date" value="2026-12-31"'), true, 'Date de fin affichée');
check(str_contains($html, 'id="results"'), true, 'Zone de résultats de la recherche en direct');
check(str_contains($listPage($params, 0, []), 'Aucune commande trouvée'), true, 'Message quand aucun résultat ne correspond aux filtres');

echo "$checks contrôles réussis.\n";
