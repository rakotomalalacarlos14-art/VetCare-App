<?php

/**
 * Crée la base SQLite de VetCare à partir de schema.sql puis seed.sql.
 *
 * Utilisation (depuis le dossier flightphp-1/) :
 *   php database/init.php          crée la base si elle n'existe pas encore
 *   php database/init.php --reset  supprime la base existante puis la recrée
 */

declare(strict_types=1);

$dbPath = __DIR__ . '/vetcare.sqlite';
$reset = in_array('--reset', $argv, true);

if (is_file($dbPath)) {
    if (!$reset) {
        fwrite(STDERR, "La base existe déjà : $dbPath\n");
        fwrite(STDERR, "Pour la recréer (les données actuelles seront perdues) : php database/init.php --reset\n");
        exit(1);
    }
    unlink($dbPath);
    echo "Ancienne base supprimée.\n";
}

try {
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // exec() accepte un fichier contenant plusieurs requêtes séparées par « ; ».
    $pdo->exec(file_get_contents(__DIR__ . '/schema.sql'));
    echo "Tables créées (schema.sql).\n";

    $pdo->exec(file_get_contents(__DIR__ . '/seed.sql'));
    echo "Données de démonstration insérées (seed.sql).\n";

    $clients = $pdo->query('SELECT COUNT(*) FROM clients')->fetchColumn();
    echo "Base prête : $dbPath ($clients clients).\n";
} catch (PDOException $e) {
    // En cas d'erreur, on supprime la base incomplète pour pouvoir relancer proprement.
    $pdo = null;
    if (is_file($dbPath)) {
        unlink($dbPath);
    }
    fwrite(STDERR, 'Erreur lors de la création de la base : ' . $e->getMessage() . "\n");
    exit(1);
}
