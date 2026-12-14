<?php
/**
 * php tests/secrets.php — aucun secret dans le dépôt Git, ni dans les fichiers actuels ni dans l'historique.
 *
 * Cherche : fichiers sensibles suivis ou déjà commités (.env, base SQLite, mails.log, clés),
 * clés d'API, jetons, mots de passe de messagerie, clés privées, mots de passe en clair dans les données.
 * Lecture seule : le script ne modifie rien. Il demande Git.
 */
declare(strict_types=1);

$checks = 0;
function check(bool $condition, string $label): void
{
    global $checks;
    if (!$condition) throw new RuntimeException('ÉCHEC : ' . $label);
    $checks++;
}

$repo = trim((string) shell_exec('git -C ' . escapeshellarg(__DIR__) . ' rev-parse --show-toplevel 2>/dev/null'));
if ($repo === '') {
    fwrite(STDERR, "Git introuvable ou dossier hors dépôt : contrôle impossible.\n");
    exit(1);
}
$git = fn (string $args): string => (string) shell_exec('git -C ' . escapeshellarg($repo) . ' ' . $args . ' 2>/dev/null');

// 1. Fichiers sensibles : ni suivis aujourd'hui, ni commités un jour
$sensitive = '~(^|/)(\.env(\..*)?|mails\.log|id_rsa|id_ed25519)$|\.(sqlite3?|db|pem|key|p12|log)$|(^|/)vendor/~i';
$tracked = array_filter(explode("\n", $git('ls-files')));
$ever = array_unique(array_filter(explode("\n", $git('log --all --name-only --format='))));
check(count($tracked) > 100, 'le dépôt est bien lu (' . count($tracked) . ' fichiers suivis)');
check(preg_grep($sensitive, $tracked) === [], 'aucun fichier sensible suivi : ' . implode(', ', preg_grep($sensitive, $tracked)));
check(preg_grep($sensitive, $ever) === [], 'aucun fichier sensible dans l’historique : ' . implode(', ', preg_grep($sensitive, $ever)));

// 2. .gitignore protège les fichiers sensibles
$ignore = (string) file_get_contents($repo . '/.gitignore');
foreach (['.env', '*.sqlite', '*.log', 'vendor/'] as $rule) {
    check(preg_match('~^' . preg_quote($rule, '~') . '$~m', $ignore) === 1, ".gitignore contient « $rule »");
}

// 3. Motifs de secrets dans toutes les versions de tous les fichiers
$added = implode("\n", preg_grep('/^\+/', explode("\n", $git('log --all -p --no-color'))));
check(strlen($added) > 100000, 'historique complet lu');
$patterns = [
    'clé d’API ou secret nommé'  => '/(api[_-]?key|secret[_-]?key|access[_-]?token|client[_-]?secret)\s*[:=]\s*[\'"][^\'"]{8,}/i',
    'mot de passe de messagerie' => '/(smtp|mail)[_-]?(pass(word)?|pwd)\s*[:=]/i',
    'clé privée'                 => '/-----BEGIN [A-Z ]*PRIVATE KEY-----/',
    'clé AWS'                    => '/AKIA[0-9A-Z]{16}/',
    'jeton GitHub'               => '/gh[pousr]_[0-9A-Za-z]{30,}/',
    'clé de type sk-…'           => '/\bsk-[A-Za-z0-9_-]{20,}/',
    'adresse avec mot de passe'  => '~[a-z]+://[^/\s:@]+:[^/\s@]{3,}@~i',
];
foreach ($patterns as $label => $pattern) {
    check(preg_match_all($pattern, $added, $m) === 0, "aucun(e) $label dans l’historique : " . implode(', ', array_slice(array_unique($m[0] ?? []), 0, 3)));
}

// 4. Comptes de démonstration : seulement des empreintes bcrypt, adresses fictives
foreach (glob($repo . '/flightphp-*/database/seed.sql') as $seed) {
    $sql = (string) file_get_contents($seed);
    preg_match('/INSERT INTO users[^;]+;/s', $sql, $users);
    $name = basename(dirname($seed, 2));
    check(preg_match_all('/\'\$2y\$10\$[.\/A-Za-z0-9]{53}\'/', $users[0] ?? '') === 3, "$name : 3 mots de passe stockés en empreinte bcrypt");
    preg_match_all('/[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,}/i', $users[0] ?? '', $mails);
    check($mails[0] !== [] && preg_grep('/@example\.com$/', $mails[0]) === $mails[0], "$name : adresses de démonstration fictives (example.com)");
}

// 5. Envoi d'e-mails simulé : aucun identifiant de messagerie dans le code
$helpers = (string) file_get_contents(__DIR__ . '/../app/helpers.php');
check(!preg_match('/smtp|PHPMailer|(?<![\w>:])mail\s*\(/i', $helpers), 'send_mail() n’utilise ni SMTP ni identifiants : envoi simulé dans un fichier');

echo "$checks contrôles réussis : aucun secret dans le dépôt.\n";
