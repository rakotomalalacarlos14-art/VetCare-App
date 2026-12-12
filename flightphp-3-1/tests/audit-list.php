<?php

/** php tests/audit-list.php — filtres et pagination sur SQLite en mémoire. */
declare(strict_types=1);
require __DIR__ . '/../app/models/AuditLogModel.php';
$checks = 0;
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++;
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
$model = new AuditLogModel($db);
check($model->count([]) === 0 && $model->page([], 1) === [], 'Journal vide');
for ($i = 0; $i < 25; $i++) $model->record('archive', 3, 'clients', 1);
$model->record('login_failed', null, 'users', 1);
$model->record('login_failed', null, 'users', null);
$db->exec("UPDATE audit_logs SET created_at = '2026-12-11 23:59:59' WHERE id <= 10");
$db->exec("UPDATE audit_logs SET created_at = '2026-12-12 00:00:00' WHERE id > 10");
check($model->count([]) === 27, 'Total complet');
$first = $model->page([], 1); $second = $model->page([], 2);
check(count($first) === 20 && count($second) === 7, 'Pages de vingt lignes');
check(array_column($first, 'id') === range(27, 8), 'Tri date puis identifiant décroissants');
check(array_intersect(array_column($first, 'id'), array_column($second, 'id')) === [], 'Pas de doublon entre pages');
check($model->page([], 3) === [], 'Page hors résultats vide');
check($model->count(['action' => 'login_failed']) === 2, 'Filtre action');
check($model->count(['user' => '3']) === 25, 'Filtre acteur');
check($model->count(['user' => '1']) === 1, 'Filtre compte ciblé lors d’un échec');
check($model->count(['user' => '9999']) === 0, 'Utilisateur absent');
check($model->count(['date' => '2026-12-11']) === 10, 'Jour précédent inclus');
check($model->count(['date' => '2026-12-12']) === 17, 'Minuit dans le bon jour UTC');
check($model->count(['action' => 'archive', 'user' => '3', 'date' => '2026-12-12']) === 15, 'Filtres combinés');
check($first[2]['actor_name'] === 'Administrateur Démo', 'Nom de l’acteur joint');
foreach ([['action' => "' OR 1=1 --"], ['user' => '-1'], ['user' => '1 OR 1=1'], ['date' => '2026-02-30'], ['date' => '12/12/2026'], ['action' => []], ['date' => []], ['user' => []]] as $filters) {
    try { $model->count($filters); throw new LogicException('Filtre accepté'); }
    catch (RuntimeException $e) { check($e->getCode() === 422, 'Filtre invalide refusé'); }
}
foreach ([[0, 20], [1, 0], [1, 101]] as [$page, $size]) {
    try { $model->page([], $page, $size); throw new LogicException('Pagination acceptée'); }
    catch (InvalidArgumentException $e) { check(true, 'Pagination invalide refusée'); }
}
echo "$checks contrôles réussis.\n";
