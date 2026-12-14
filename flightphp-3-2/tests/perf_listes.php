<?php
// Test de performance : tri, recherche et filtres avec un grand nombre de lignes.
//
// Lancement (depuis le dossier flightphp-3-2, base déjà créée) :
//   php tests/perf_listes.php            # 50 000 clients et 20 000 produits
//   php tests/perf_listes.php 100000     # nombre de clients choisi
//
// Le test travaille sur une COPIE temporaire de la base : la vraie base n'est pas modifiée.
// Il mesure les mêmes requêtes que les pages /clients et /produits (comptage + une page de 10).

declare(strict_types=1);

require __DIR__ . '/../app/helpers.php';
require __DIR__ . '/../app/models/ClientModel.php';
require __DIR__ . '/../app/models/ProductModel.php';

$clientCount = max(1000, (int) ($argv[1] ?? 50000));
$productCount = intdiv($clientCount, 5) * 2;

// --- Copie temporaire de la base (VETCARE_DB : base choisie par tests/tout.sh, sinon celle du projet) ---
$source = getenv('VETCARE_DB') ?: __DIR__ . '/../database/vetcare.sqlite';
if (!is_file($source)) {
    // Code de sortie 1 : sans base, rien n'est mesuré, le test ne doit pas passer pour réussi.
    fwrite(STDERR, "Base introuvable : lancez d'abord php database/init.php\n");
    exit(1);
}
$copy = tempnam(sys_get_temp_dir(), 'vetcare-perf-');
copy($source, $copy);
$pdo = new PDO('sqlite:' . $copy);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');

// --- Remplissage (une seule transaction : beaucoup plus rapide) ---
$firstNames = ['Marie', 'Jean', 'Hery', 'Voahangy', 'Paul', 'Lova', 'Fara', 'Tiana', 'Naina', 'Rado'];
$lastNames = ['Rabe', 'Rakoto', 'Randria', 'Rasoa', 'Razafy', 'Andriamanana', 'Ranaivo', 'Rajaona', 'Ravelo', 'Rasolo'];

$start = microtime(true);
$pdo->beginTransaction();
$insert = $pdo->prepare('INSERT INTO clients (first_name, last_name, email, phone, created_at) VALUES (?, ?, ?, ?, ?)');
for ($i = 1; $i <= $clientCount; $i++) {
    $last = $lastNames[$i % 10] . ($i % 997);
    $insert->execute([
        $firstNames[$i % 7], $last, "client$i@example.com", sprintf('034%07d', $i),
        date('Y-m-d H:i:s', strtotime('2024-01-01') + $i * 1800),
    ]);
}
$insert = $pdo->prepare("INSERT INTO products (category_id, name, kind, price, stock) VALUES (?, ?, 'produit', ?, ?)");
for ($i = 1; $i <= $productCount; $i++) {
    $insert->execute([($i % 4) + 1, "Article $i", 1000 + ($i * 37) % 90000, $i % 13]);
}
$pdo->commit();
printf("Données ajoutées : %d clients et %d produits en %.1f s\n\n", $clientCount, $productCount, microtime(true) - $start);

// --- Mesures ---
$clients = new ClientModel($pdo);
$products = new ProductModel($pdo);

/** Mesure comptage + page (meilleur de 5 essais, en millisecondes). */
function measure(object $model, array $params, int $page): float
{
    $best = INF;
    for ($run = 0; $run < 5; $run++) {
        $t = microtime(true);
        $model->count($params);
        $model->findPage($params, $page, 10);
        $best = min($best, (microtime(true) - $t) * 1000);
    }
    return $best;
}

$client = ['q' => '', 'du' => '', 'au' => '', 'tri' => 'nom', 'ordre' => 'asc'];
$product = ['q' => '', 'categorie' => '', 'type' => '', 'stock' => '', 'tri' => 'nom', 'ordre' => 'asc'];
$lastPage = (int) ceil($clientCount / 10);

$cases = [
    ['Clients : page 1, tri par nom', $clients, $client, 1],
    ['Clients : DERNIÈRE page, tri par nom', $clients, $client, $lastPage],
    ['Clients : tri par date décroissante', $clients, ['tri' => 'date', 'ordre' => 'desc'] + $client, 1],
    ['Clients : recherche « rakoto »', $clients, ['q' => 'rakoto'] + $client, 1],
    ['Clients : recherche sans résultat', $clients, ['q' => 'zzzz'] + $client, 1],
    ['Clients : filtre de date (un mois)', $clients, ['du' => '2024-06-01', 'au' => '2024-06-30'] + $client, 1],
    ['Produits : page 1, tri par prix', $products, ['tri' => 'prix'] + $product, 1],
    ['Produits : catégorie + en rupture', $products, ['categorie' => '2', 'stock' => 'rupture'] + $product, 1],
    ['Produits : recherche « article 12 »', $products, ['q' => 'article 12'] + $product, 1],
];

$worst = 0.0;
foreach ($cases as [$label, $model, $params, $page]) {
    $ms = measure($model, $params, $page);
    $worst = max($worst, $ms);
    printf("%-42s %8.1f ms\n", $label, $ms);
}
printf("\nCas le plus lent : %.1f ms (objectif : moins de 200 ms par page)\n", $worst);

unlink($copy);
exit($worst < 200 ? 0 : 1);
