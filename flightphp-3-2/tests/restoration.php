<?php

declare(strict_types=1);
require __DIR__ . '/../app/models/DeletionModel.php';
$checks = 0;
function check(bool $ok, string $label): void { global $checks; if (!$ok) throw new RuntimeException($label); $checks++; }
function denied(callable $action, int $code): void {
    try { $action(); } catch (RuntimeException $e) { check($e->getCode() === $code, 'Refus attendu'); return; }
    throw new RuntimeException('Action interdite acceptée');
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
$model = new DeletionModel($db);
$admin = ['id'=>3,'role'=>'administrateur'];
$manager = ['id'=>2,'role'=>'gestionnaire'];
$user = ['id'=>1,'role'=>'utilisateur'];
$model->archive('commandes', 1, $manager);
$model->archive('clients', 1, $manager);
$model->archive('produits', 1, $manager);
denied(fn () => $model->restore('clients', 1, $user), 403);
denied(fn () => $model->restore('clients', 1, $manager), 403);
denied(fn () => $model->restore('users', 1, $admin), 404);
denied(fn () => $model->restore('commandes', 1, $admin), 409);
$model->restore('clients', 1, $admin);
check($model->find('clients', 1) !== null, 'Client actif');
check($model->findDeleted('commandes', 1) !== null, 'Commande non restaurée automatiquement');
denied(fn () => $model->restore('commandes', 1, $admin), 409);
$model->restore('produits', 1, $admin);
$lines = $db->query('SELECT * FROM order_lines ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$model->restore('commandes', 1, $admin);
check($model->find('commandes', 1) !== null, 'Commande active');
check($lines === $db->query('SELECT * FROM order_lines ORDER BY id')->fetchAll(PDO::FETCH_ASSOC), 'Lignes et prix conservés');
check($db->query('SELECT status FROM orders WHERE id=1')->fetchColumn() === 'draft', 'Statut conservé');
check((int) $db->query("SELECT COUNT(*) FROM audit_logs WHERE action='restore'")->fetchColumn() === 3, 'Une trace par restauration');
$row = $db->query("SELECT * FROM audit_logs WHERE action='restore' ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
check((int) $row['actor_id']===3 && $row['target_type']==='orders' && (int) $row['target_id']===1, 'Auteur et cible exacts');
denied(fn () => $model->restore('commandes', 1, $admin), 404);
denied(fn () => $model->restore('clients', 99999, $admin), 404);
check((int) $db->query("SELECT COUNT(*) FROM audit_logs WHERE action='restore'")->fetchColumn() === 3, 'Refus sans doublon');
$model->archive('produits', 1, $manager);
$db->exec('UPDATE categories SET deleted_at=CURRENT_TIMESTAMP WHERE id=1');
denied(fn () => $model->restore('produits', 1, $admin), 409);
$db->exec('UPDATE categories SET deleted_at=NULL WHERE id=1');
$db->exec("CREATE TRIGGER reject_restore BEFORE INSERT ON audit_logs WHEN NEW.action='restore' BEGIN SELECT RAISE(ABORT, 'journal indisponible'); END");
try { $model->restore('produits', 1, $admin); throw new LogicException('Restauration acceptée'); } catch (PDOException $e) {}
check($model->findDeleted('produits', 1) !== null, 'Échec du journal annule restauration');
check(!$db->inTransaction(), 'Transaction fermée');
$db->exec('DROP TRIGGER reject_restore');
$before = $db->query('SELECT * FROM audit_logs ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
$sql = file_get_contents(__DIR__ . '/../database/migrations/004_restore_audit.sql');
$db->exec($sql); $db->exec($sql);
check($before === $db->query('SELECT * FROM audit_logs ORDER BY id')->fetchAll(PDO::FETCH_ASSOC), 'Migration répétée conserve les traces');
$model->restore('produits', 1, $admin);
check((int) $db->query("SELECT COUNT(*) FROM audit_logs WHERE action='restore'")->fetchColumn() === 4, 'Restauration après migration');
check($db->query('PRAGMA foreign_key_check')->fetchAll() === [], 'Références intactes');
echo "$checks contrôles réussis.\n";
