<?php

/** php tests/preferences.php — table des préférences, modèle et migration, sur des bases temporaires. */
declare(strict_types=1);
require __DIR__ . '/../app/models/UserPreferenceModel.php';
$checks = 0;
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++;
}
/** Refus attendu : par le modèle (InvalidArgumentException) ou par la base (PDOException). */
function refused(callable $action, string $label, string $by = PDOException::class): void
{
    try { $action(); } catch (Throwable $e) { check($e instanceof $by, $label); return; }
    throw new RuntimeException($label . ' : valeur acceptée');
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
$model = new UserPreferenceModel($db);

// Valeurs par défaut tant que rien n'est enregistré.
check((int) $db->query('SELECT COUNT(*) FROM user_preferences')->fetchColumn() === 0, 'Aucune préférence au départ');
check($model->find(1) === ['locale' => 'fr', 'notifications' => true], 'Défaut : français et notifications activées');

// Enregistrement puis modification : une seule ligne par compte.
$model->save(1, 'en', false);
check($model->find(1) === ['locale' => 'en', 'notifications' => false], 'Préférences enregistrées');
$model->save(1, 'fr', true);
check($model->find(1) === ['locale' => 'fr', 'notifications' => true], 'Préférences modifiées');
check((int) $db->query('SELECT COUNT(*) FROM user_preferences WHERE user_id = 1')->fetchColumn() === 1, 'Une seule ligne par compte');
$updated = $db->query('SELECT updated_at FROM user_preferences WHERE user_id = 1')->fetchColumn();
check(abs(time() - strtotime($updated . ' UTC')) < 5, 'Date de mise à jour en UTC');

// Les comptes sont séparés.
$model->save(2, 'en', false);
check($model->find(1)['locale'] === 'fr' && $model->find(2)['locale'] === 'en', 'Préférences propres à chaque compte');
check($model->find(3) === UserPreferenceModel::DEFAULTS, 'Un autre compte garde les valeurs par défaut');

// Valeurs refusées par le modèle puis par la base elle-même.
refused(fn () => $model->save(1, 'de', true), 'Langue inconnue refusée par le modèle', InvalidArgumentException::class);
refused(fn () => $model->save(1, '', true), 'Langue vide refusée', InvalidArgumentException::class);
check($model->find(1)['locale'] === 'fr', 'Refus sans changement');
refused(fn () => $db->exec("INSERT INTO user_preferences (user_id, locale) VALUES (3, 'xx')"), 'Langue inconnue refusée par la base');
refused(fn () => $db->exec("INSERT INTO user_preferences (user_id, notifications) VALUES (3, 2)"), 'Notifications ni 0 ni 1 refusées par la base');
refused(fn () => $db->exec("INSERT INTO user_preferences (user_id) VALUES (999)"), 'Compte inexistant refusé');

// Suppression du compte : ses préférences partent avec lui.
$db->exec("INSERT INTO users (id, name, email, password_hash) VALUES (50, 'Temp', 'temp@example.test', 'x')");
$model->save(50, 'en', true);
$db->exec('DELETE FROM users WHERE id = 50');
check((int) $db->query('SELECT COUNT(*) FROM user_preferences WHERE user_id = 50')->fetchColumn() === 0, 'Préférences supprimées avec le compte');

// Migration sur une base existante sans la table : données conservées, relance sans erreur.
$file = tempnam(sys_get_temp_dir(), 'vetcare-pref-');
$old = new PDO('sqlite:' . $file, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
// Base « d'avant » : le schéma actuel sans le bloc des préférences.
$schema = file_get_contents(__DIR__ . '/../database/schema.sql');
$from = strpos($schema, "-- Préférences d'un compte");
$to = strpos($schema, '-- Journal volontairement');
$old->exec(substr($schema, 0, $from) . substr($schema, $to));
$old->exec(file_get_contents(__DIR__ . '/../database/seed.sql'));
check($old->query("SELECT COUNT(*) FROM sqlite_master WHERE name = 'user_preferences'")->fetchColumn() == 0, 'Base ancienne sans la table');
$users = (int) $old->query('SELECT COUNT(*) FROM users')->fetchColumn();
$old = null;
foreach ([1, 2] as $run) {
    $out = shell_exec('VETCARE_DB=' . escapeshellarg($file) . ' ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/../database/migrate-preferences.php') . ' 2>&1');
    check(str_contains((string) $out, 'Table des préférences prête'), "Migration réussie (passage $run)");
}
$old = new PDO('sqlite:' . $file, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
check((int) $old->query('SELECT COUNT(*) FROM users')->fetchColumn() === $users, 'Comptes conservés par la migration');
(new UserPreferenceModel($old))->save(1, 'en', false);
check((new UserPreferenceModel($old))->find(1) === ['locale' => 'en', 'notifications' => false], 'Table utilisable après migration');
$old = null;
unlink($file);

echo "$checks contrôles réussis.\n";
