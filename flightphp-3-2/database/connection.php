<?php

declare(strict_types=1);

// VETCARE_DB : base temporaire utilisée par les scripts de tests (sinon la base du projet).
$dbPath = getenv('VETCARE_DB') ?: __DIR__ . '/vetcare.sqlite';

if (!is_file($dbPath)) {
    throw new RuntimeException('La base de données VetCare est introuvable.');
}

$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');

return $pdo;
