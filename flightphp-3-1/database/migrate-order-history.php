<?php

/** Ajoute l'historique sans recréer la base ni inventer d'anciens événements. */
declare(strict_types=1);
try {
    $db = require __DIR__ . '/connection.php';
    $db->beginTransaction();
    $db->exec(file_get_contents(__DIR__ . '/migrations/003_order_status_history.sql'));
    $db->commit();
    echo "Historique des statuts prêt. Données existantes conservées.\n";
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR, 'Migration de l’historique impossible : ' . $e->getMessage() . "\n");
    exit(1);
}
