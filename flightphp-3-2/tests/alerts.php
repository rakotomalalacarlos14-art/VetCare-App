<?php

/** php tests/alerts.php — alertes SQL, seuils et bornes UTC sur base en mémoire. */
declare(strict_types=1);
require __DIR__ . '/../app/models/AlertModel.php';
$checks = 0;
function check(bool $ok, string $label): void {
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++;
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
$model = new AlertModel($db);
$db->exec('UPDATE products SET stock=100 WHERE kind=\'produit\'');
check($model->lowStockCount()===0, 'Aucun stock bas');
$insert=$db->prepare("INSERT INTO products (category_id,name,kind,price,stock,deleted_at) VALUES (1,'Test alerte',?,?,?,?)");
foreach ([0,1,5,6,100] as $stock) $insert->execute(['produit',1000,$stock,null]);
check($model->lowStockCount()===3, 'Zéro et seuil inclus, stock supérieur exclu');
$insert->execute(['produit',1000,0,'2026-12-01 00:00:00']);
check($model->lowStockCount()===3, 'Produit archivé exclu');
$insert->execute(['prestation',1000,null,null]);
check($model->lowStockCount()===3, 'Prestation exclue');
$id=(int)$db->lastInsertId();
$db->exec("UPDATE products SET deleted_at=CURRENT_TIMESTAMP WHERE name='Test alerte' AND stock=5");
check($model->lowStockCount()===2, 'Archivage retire une alerte');
$db->exec("UPDATE products SET deleted_at=NULL WHERE name='Test alerte' AND stock=5");
check($model->lowStockCount()===3, 'Restauration rétablit une alerte');
$now=new DateTimeImmutable('2026-12-12 15:00:00',new DateTimeZone('Indian/Antananarivo'));
$before=AlertModel::overdueBefore($now);
check($before==='2026-12-05 12:00:00','Sept jours en UTC depuis un instant local');
check(AlertModel::overdueBefore(new DateTimeImmutable('2026-12-12 12:00:00',new DateTimeZone('UTC')))===$before,'Même instant, même limite');
$db->exec("UPDATE orders SET status='draft'");
check($model->overdueCount($before)===0,'Aucun retard');
$insert=$db->prepare('INSERT INTO orders (client_id,user_id,status,created_at,deleted_at) VALUES (1,1,?,?,?)');
foreach (['2026-12-05 11:59:59','2026-12-05 12:00:00','2026-12-05 12:00:01','2026-12-13 12:00:00'] as $date) $insert->execute(['validated',$date,null]);
check($model->overdueCount($before)===1,'Strictement plus de sept jours, sans date future');
foreach (['draft','delivered','cancelled'] as $status) $insert->execute([$status,'2026-01-01 00:00:00',null]);
check($model->overdueCount($before)===1,'Brouillons et statuts finaux exclus');
$insert->execute(['validated','2026-01-01 00:00:00','2026-12-01 00:00:00']);
$id=(int)$db->lastInsertId();
check($model->overdueCount($before)===1,'Commande archivée exclue');
$db->exec("UPDATE orders SET deleted_at=NULL WHERE id=$id");
check($model->overdueCount($before)===2,'Commande restaurée à nouveau comptée');
$db->exec("UPDATE orders SET status='delivered' WHERE id=$id");
check($model->overdueCount($before)===1,'Livraison retire l’alerte');
check($db->query('PRAGMA foreign_key_check')->fetchAll()===[],'Références intactes');
echo "$checks contrôles réussis.\n";
