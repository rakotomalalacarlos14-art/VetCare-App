<?php

/** Usage : php database/migrate-orders.php [chemin/vers/base.sqlite] */
declare(strict_types=1);

$dbPath = $argv[1] ?? __DIR__ . '/vetcare.sqlite';
if (!is_file($dbPath)) {
    fwrite(STDERR, "Base introuvable. Pour une nouvelle installation : php database/init.php\n");
    exit(1);
}

$pdo = null;
try {
    $pdo = new PDO('sqlite:' . $dbPath, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    // Obligatoirement avant beginTransaction() : SQLite ignore ce PRAGMA dans une transaction.
    $pdo->exec('PRAGMA foreign_keys = OFF');
    $pdo->beginTransaction();
    $sql = file_get_contents(__DIR__ . '/migrations/001_order_statuses.sql');
    if ($sql === false) throw new RuntimeException('Fichier de migration introuvable.');
    $pdo->exec($sql);
    if ($pdo->query('PRAGMA foreign_key_check')->fetchAll() !== []) {
        throw new RuntimeException('Des références invalides ont été détectées ; migration annulée.');
    }
    $pdo->commit();
    $pdo->exec('PRAGMA foreign_keys = ON');
    echo "Statuts migrés : draft, validated, delivered, cancelled. Commandes et lignes conservées.\n";
} catch (Throwable $e) {
    if ($pdo !== null) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    fwrite(STDERR, 'Erreur : ' . $e->getMessage() . "\n");
    exit(1);
}
