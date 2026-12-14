<?php
/**
 * php tests/base-neuve.php — la base se recrée à partir de zéro, sans erreur.
 *
 * Le dossier database/ est copié dans un dossier temporaire, puis les vrais scripts sont lancés :
 *   1. php database/init.php            → base neuve depuis schema.sql + seed.sql ;
 *   2. contrôles SQLite : intégrité, clés étrangères, toutes les tables et tous les index présents ;
 *   3. relance sans --reset             → refusée, la base n'est pas écrasée ;
 *   4. les migrations relancées sur la base neuve → même structure, mêmes données ;
 *   5. php database/init.php --reset    → base remise à l'état de démonstration.
 * La vraie base (database/vetcare.sqlite) n'est jamais touchée.
 */
declare(strict_types=1);

$checks = 0;
function check(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) throw new RuntimeException('ÉCHEC : ' . $label);
    $checks++;
}

/** Lance un script PHP ; renvoie [code de sortie, sortie écrite]. */
function run(array $args, array $env = []): array
{
    $process = proc_open(array_merge([PHP_BINARY], $args), [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env + getenv());
    $out = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    return [proc_close($process), $out];
}

/** Structure de la base : colonnes, clés étrangères et index de chaque table (sans le texte SQL, qui varie selon la mise en forme). */
function structure(PDO $db): array
{
    $result = [];
    foreach ($db->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $result[$table] = [
            'colonnes' => $db->query("PRAGMA table_info('$table')")->fetchAll(PDO::FETCH_ASSOC),
            'cles'     => $db->query("PRAGMA foreign_key_list('$table')")->fetchAll(PDO::FETCH_ASSOC),
            'index'    => $db->query("SELECT name FROM sqlite_master WHERE type = 'index' AND tbl_name = '$table' AND sql IS NOT NULL ORDER BY name")->fetchAll(PDO::FETCH_COLUMN),
        ];
    }
    return $result;
}

/** Nombre de lignes de chaque table. */
function counts(PDO $db): array
{
    $result = [];
    foreach ($db->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $result[$table] = (int) $db->query("SELECT COUNT(*) FROM \"$table\"")->fetchColumn();
    }
    return $result;
}

function open(string $path): PDO
{
    $db = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('PRAGMA foreign_keys = ON');
    return $db;
}

function copyDir(string $from, string $to): void
{
    mkdir($to);
    foreach (scandir($from) as $name) {
        if ($name === '.' || $name === '..' || preg_match('/\.sqlite/', $name)) continue; // jamais la vraie base
        is_dir("$from/$name") ? copyDir("$from/$name", "$to/$name") : copy("$from/$name", "$to/$name");
    }
}

function removeDir(string $dir): void
{
    foreach (scandir($dir) as $name) {
        if ($name === '.' || $name === '..') continue;
        is_dir("$dir/$name") ? removeDir("$dir/$name") : unlink("$dir/$name");
    }
    rmdir($dir);
}

$source = dirname(__DIR__) . '/database';
$tmp = sys_get_temp_dir() . '/vetcare-base-neuve-' . bin2hex(random_bytes(4));
mkdir($tmp);
copyDir($source, "$tmp/database");
$dbPath = "$tmp/database/vetcare.sqlite";

try {
    // --- 1. Création à partir de zéro ------------------------------------------------------
    check(!is_file($dbPath), 'aucune base au départ dans le dossier copié');
    [$code, $out] = run(["$tmp/database/init.php"]);
    check($code === 0, "init.php réussit sur un dossier sans base : $out");
    check(is_file($dbPath), 'init.php a créé la base');
    check(str_contains($out, 'Base prête'), 'init.php annonce une base prête');

    // --- 2. Contrôles SQLite -----------------------------------------------------------------
    $db = open($dbPath);
    check($db->query('PRAGMA integrity_check')->fetchColumn() === 'ok', 'PRAGMA integrity_check : ok');
    check($db->query('PRAGMA foreign_key_check')->fetchAll() === [], 'PRAGMA foreign_key_check : aucune référence cassée');
    check((int) $db->query('PRAGMA foreign_keys')->fetchColumn() === 1, 'clés étrangères activées à l’ouverture');

    $expectedTables = ['animals', 'audit_logs', 'categories', 'clients', 'email_verifications', 'order_lines',
        'order_status_history', 'orders', 'password_resets', 'products', 'user_preferences', 'users'];
    $tables = array_keys(structure($db));
    check($tables === $expectedTables, 'toutes les tables attendues, et aucune autre : ' . implode(', ', $tables));

    // Chaque index écrit dans schema.sql existe dans la base créée.
    preg_match_all('/CREATE INDEX (?:IF NOT EXISTS )?(\w+)/i', file_get_contents("$source/schema.sql"), $m);
    $indexes = $db->query("SELECT name FROM sqlite_master WHERE type = 'index' AND sql IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
    check(count($m[1]) >= 14, 'index lus dans schema.sql (' . count($m[1]) . ')');
    check(array_diff($m[1], $indexes) === [], 'tous les index de schema.sql sont créés : manquants ' . implode(', ', array_diff($m[1], $indexes)));

    // Chaque clé étrangère pointe vers une table et une colonne qui existent.
    $structure = structure($db);
    foreach ($structure as $table => $info) {
        foreach ($info['cles'] as $fk) {
            $target = array_column($structure[$fk['table']]['colonnes'] ?? [], 'name');
            check(in_array($fk['to'] ?? 'id', $target, true), "$table.{$fk['from']} → {$fk['table']}.{$fk['to']} existe");
        }
    }

    // Données de démonstration : trois comptes (un par rôle), des clients, des produits et une commande.
    $roles = $db->query('SELECT role FROM users ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
    check($roles === ['utilisateur', 'gestionnaire', 'administrateur'], 'trois comptes de démonstration, un par rôle');
    $seedCounts = counts($db);
    check($seedCounts['clients'] > 0 && $seedCounts['products'] > 0 && $seedCounts['orders'] > 0, 'clients, produits et commandes de démonstration présents');
    $db = null;

    // --- 3. Relance sans --reset : refusée, la base est gardée ------------------------------
    $before = hash_file('sha256', $dbPath);
    [$code, $out] = run(["$tmp/database/init.php"]);
    check($code === 1, 'init.php sans --reset refuse d’écraser une base existante');
    check(str_contains($out, '--reset'), 'le message indique comment recréer la base');
    check(hash_file('sha256', $dbPath) === $before, 'la base existante est restée identique');

    // --- 4. Migrations relancées sur la base neuve ------------------------------------------
    $db = open($dbPath);
    $structureBefore = structure($db);
    $db = null;
    $migrations = [
        ['migrate-orders.php', [$dbPath]],
        ['migrate-audit.php', []],
        ['migrate-order-history.php', []],
        ['migrate-restoration.php', []],
        ['migrate-preferences.php', []],
    ];
    foreach ($migrations as [$script, $args]) {
        [$code, $out] = run(array_merge(["$tmp/database/$script"], $args), ['VETCARE_DB' => $dbPath]);
        check($code === 0, "$script réussit sur une base neuve : $out");
    }
    $db = open($dbPath);
    check(structure($db) === $structureBefore, 'après les migrations : mêmes tables, colonnes, clés et index que la base neuve');
    check(counts($db) === $seedCounts, 'après les migrations : aucune ligne perdue ni ajoutée');
    check($db->query('PRAGMA integrity_check')->fetchColumn() === 'ok', 'après les migrations : integrity_check ok');
    check($db->query('PRAGMA foreign_key_check')->fetchAll() === [], 'après les migrations : foreign_key_check vide');

    // --- 4 bis. Base ancienne, sans les tables ajoutées par les migrations ---------------------
    // Cas réel : une base créée avant le journal, l'historique des statuts et les préférences.
    // Les migrations doivent créer exactement ce que schema.sql crée pour une base neuve.
    $db->exec('PRAGMA foreign_keys = OFF');
    $db->exec('DROP TABLE audit_logs; DROP TABLE order_status_history; DROP TABLE user_preferences');
    check(count(structure($db)) === count($expectedTables) - 3, 'base ancienne préparée : trois tables retirées');
    $db = null;
    foreach ($migrations as [$script, $args]) {
        [$code, $out] = run(array_merge(["$tmp/database/$script"], $args), ['VETCARE_DB' => $dbPath]);
        check($code === 0, "$script réussit sur une base ancienne : $out");
    }
    $db = open($dbPath);
    $after = structure($db);
    foreach ($structureBefore as $table => $info) {
        check(($after[$table] ?? null) === $info, "base ancienne migrée : la table $table est identique à celle d’une base neuve");
    }
    check(array_keys($after) === array_keys($structureBefore), 'base ancienne migrée : aucune table en trop');
    check($db->query('PRAGMA foreign_key_check')->fetchAll() === [], 'base ancienne migrée : foreign_key_check vide');

    // --- 5. --reset : retour à l'état de démonstration --------------------------------------
    $db->exec("INSERT INTO clients (first_name, last_name) VALUES ('Ajouté', 'Avant reset')");
    $db = null;
    [$code, $out] = run(["$tmp/database/init.php", '--reset']);
    check($code === 0, "init.php --reset réussit : $out");
    $db = open($dbPath);
    check(counts($db) === $seedCounts, 'après --reset : les données de démonstration seules, le client ajouté a disparu');
    check(structure($db) === $structureBefore, 'après --reset : même structure');
    $db = null;

    echo "$checks contrôles réussis : base recréée à partir de zéro, " . count($expectedTables) . " tables, " . count($m[1]) . " index.\n";
} finally {
    removeDir($tmp);
}
