<?php

declare(strict_types=1);

$dbPath = __DIR__ . '/vetcare.sqlite';

if (!is_file($dbPath)) {
    throw new RuntimeException('La base de données VetCare est introuvable.');
}

$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');

return $pdo;
