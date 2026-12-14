<?php

/** Ajoute la table des préférences à une base existante, sans toucher aux données. */
declare(strict_types=1);
try {
    $db = require __DIR__ . '/connection.php';
    $db->beginTransaction();
    $db->exec(file_get_contents(__DIR__ . '/migrations/005_user_preferences.sql'));
    $db->commit();
    echo "Table des préférences prête. Données existantes conservées.\n";
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR, 'Migration des préférences impossible : ' . $e->getMessage() . "\n");
    exit(1);
}
