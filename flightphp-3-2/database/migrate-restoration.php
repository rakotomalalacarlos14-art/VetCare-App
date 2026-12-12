<?php

/** Étend le journal aux restaurations sans effacer ses événements. */
declare(strict_types=1);
try {
    $db = require __DIR__ . '/connection.php';
    $db->beginTransaction();
    $db->exec(file_get_contents(__DIR__ . '/migrations/004_restore_audit.sql'));
    $db->commit();
    echo "Journal prêt pour les restaurations. Données conservées.\n";
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR, 'Migration impossible : ' . $e->getMessage() . "\n");
    exit(1);
}
