<?php

/** Outil local réservé à l'opérateur ayant accès au serveur ; aucune route Web. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}
require __DIR__ . '/../app/models/UserModel.php';
if ($argc !== 4 || !ctype_digit($argv[1]) || !ctype_digit($argv[2]) || (int) $argv[1] < 1 || (int) $argv[2] < 1) {
    fwrite(STDERR, "Usage : php bin/change-role.php ID_ADMIN ID_COMPTE utilisateur|gestionnaire|administrateur\n");
    exit(1);
}
try {
    $db = require __DIR__ . '/../database/connection.php';
    $changed = (new UserModel($db))->changeRole((int) $argv[2], $argv[3], (int) $argv[1]);
    echo $changed ? "Rôle modifié et action journalisée.\n" : "Ce compte possède déjà ce rôle. Aucune modification.\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
