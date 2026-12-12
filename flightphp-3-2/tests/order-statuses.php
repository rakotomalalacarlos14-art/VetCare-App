<?php

/** Tests autonomes : php tests/order-statuses.php (aucune dépendance Composer). */
declare(strict_types=1);

$checks = 0;
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++;
}
function migrate(string $path): int
{
    $process = proc_open([PHP_BINARY, __DIR__ . '/../database/migrate-orders.php', $path],
        [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) throw new RuntimeException('Impossible de lancer la migration.');
    foreach ($pipes as $pipe) { stream_get_contents($pipe); fclose($pipe); }
    return proc_close($process);
}
function rejects(PDO $db, string $sql): bool
{
    try { $db->exec($sql); return false; } catch (PDOException) { return true; }
}

$path = tempnam(sys_get_temp_dir(), 'vetcare-statuses-');
try {
    $schema = file_get_contents(__DIR__ . '/../database/schema.sql');
    $seed = file_get_contents(__DIR__ . '/../database/seed.sql');
    $db = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec($schema);
    $db->exec($seed);
    check($db->query('SELECT status FROM orders WHERE id = 1')->fetchColumn() === 'draft', 'Nouvelle base et seed');
    $db->exec('INSERT INTO orders (id, client_id, user_id) VALUES (2, 1, 1)');
    check($db->query('SELECT status FROM orders WHERE id = 2')->fetchColumn() === 'draft', 'Valeur par défaut');
    check(rejects($db, "UPDATE orders SET status = 'inconnu' WHERE id = 1"), 'Statut inconnu refusé');
    check(rejects($db, "UPDATE orders SET status = 'brouillon' WHERE id = 1"), 'Ancien code refusé');
    check(migrate($path) === 0 && migrate($path) === 0, 'Migration relançable sur une base neuve');
    check((int) $db->query('SELECT SUM(quantity * unit_price) FROM order_lines WHERE order_id = 1')->fetchColumn() === 70000, 'Total seed : 70 000 Ar');
    $db = null;
    unlink($path);

    // Reconstitution de la version historique : seules les valeurs de statut ont changé.
    $legacy = str_replace(["'draft'", "'validated'", "'delivered'", "'cancelled'"],
        ["'brouillon'", "'validee'", "'livree'", "'annulee'"], $schema);
    $db = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec($legacy);
    $db->exec(str_replace("'draft'", "'brouillon'", $seed));
    $db->exec("INSERT INTO orders (id, client_id, user_id, status, created_at, deleted_at) VALUES
        (2, 2, 2, 'validee', '2026-12-01 12:00:00', NULL),
        (3, 1, 1, 'livree', '2026-12-02 12:00:00', NULL),
        (4, 2, 3, 'annulee', '2026-12-03 12:00:00', '2026-12-04 12:00:00')");
    $before = $db->query('SELECT * FROM orders ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    $lines = $db->query('SELECT * FROM order_lines ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    $db = null;
    check(migrate($path) === 0, 'Migration de la base historique');
    $db = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('PRAGMA foreign_keys = ON');
    $after = $db->query('SELECT * FROM orders ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    $mapping = ['brouillon' => 'draft', 'validee' => 'validated', 'livree' => 'delivered', 'annulee' => 'cancelled'];
    foreach ($before as &$order) $order['status'] = $mapping[$order['status']];
    unset($order);
    check($before === $after, 'Quatre statuts convertis ; identifiants, auteurs, clients et dates conservés');
    check($lines === $db->query('SELECT * FROM order_lines ORDER BY id')->fetchAll(PDO::FETCH_ASSOC), 'Lignes, quantités et prix historiques conservés');
    check($db->query('PRAGMA foreign_key_check')->fetchAll() === [], 'Références intactes');
    check($db->query('PRAGMA integrity_check')->fetchColumn() === 'ok', 'Intégrité SQLite');
    check(count($db->query("PRAGMA index_list('orders')")->fetchAll()) === 2, 'Index recréés');
    check(rejects($db, 'DELETE FROM orders WHERE id = 1'), 'Suppression liée interdite');
    check(rejects($db, 'INSERT INTO orders (client_id, user_id) VALUES (99999, 1)'), 'Client inexistant refusé');
    check(rejects($db, 'INSERT INTO orders (client_id, user_id) VALUES (1, 99999)'), 'Auteur inexistant refusé');
    check(rejects($db, 'INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (1, 1, 0, 10)'), 'Quantité nulle refusée');
    check(rejects($db, 'INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (1, 1, 1, -1)'), 'Prix négatif refusé');
    check(migrate($path) === 0 && $after === $db->query('SELECT * FROM orders ORDER BY id')->fetchAll(PDO::FETCH_ASSOC), 'Seconde migration sans changement de données');

    // Une anomalie doit annuler la reconstruction entière, pas laisser une base partielle.
    $db->exec('PRAGMA foreign_keys = OFF');
    $db->exec('UPDATE orders SET client_id = 99999 WHERE id = 2');
    $broken = $db->query('SELECT * FROM orders ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    $db = null;
    check(migrate($path) === 1, 'Migration refusée en cas de référence invalide');
    $db = new PDO('sqlite:' . $path);
    check($broken === $db->query('SELECT * FROM orders ORDER BY id')->fetchAll(PDO::FETCH_ASSOC), 'Rollback : toutes les données préservées après échec');
    check($lines === $db->query('SELECT * FROM order_lines ORDER BY id')->fetchAll(PDO::FETCH_ASSOC), 'Rollback : lignes préservées');
    check(!$db->query("SELECT name FROM sqlite_master WHERE name = 'orders_new'")->fetchColumn(), 'Aucune table temporaire après échec');
    $db = null;
    unlink($path);
    check(migrate($path) === 1 && !file_exists($path), 'Base absente : refus sans création de fichier');
    echo "$checks contrôles réussis.\n";
} finally {
    $db = null;
    if (is_file($path)) unlink($path);
}
