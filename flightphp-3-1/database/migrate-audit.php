<?php

/** Ajoute le journal à une base existante, sans effacer les données. */
declare(strict_types=1);

try {
    $db = require __DIR__ . '/connection.php';
    $db->beginTransaction();
    $db->exec(file_get_contents(__DIR__ . '/migrations/002_audit_logs.sql'));
    $db->commit();
    echo "Journal des actions prêt. Données existantes conservées.\n";
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR, 'Migration du journal impossible : ' . $e->getMessage() . "\n");
    exit(1);
}
