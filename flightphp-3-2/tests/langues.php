<?php

/** php tests/langues.php — fichiers de langue complets et fonction t(), sans serveur ni base. */
declare(strict_types=1);
require __DIR__ . '/../app/helpers.php';
$checks = 0;
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++;
}

$fr = require __DIR__ . '/../app/lang/fr.php';
$en = require __DIR__ . '/../app/lang/en.php';

// Mêmes clés dans les deux langues : aucun texte oublié d'un côté.
check(array_diff_key($fr, $en) === [], 'Clés françaises absentes en anglais : ' . implode(', ', array_keys(array_diff_key($fr, $en))));
check(array_diff_key($en, $fr) === [], 'Clés anglaises absentes en français : ' . implode(', ', array_keys(array_diff_key($en, $fr))));
foreach ($fr as $key => $text) {
    check(is_string($text) && trim($text) !== '' && is_string($en[$key]) && trim($en[$key]) !== '', "Texte vide : $key");
    // Les valeurs à remplacer (:count…) sont les mêmes dans les deux langues.
    preg_match_all('/:[a-z]+/', $text, $a);
    preg_match_all('/:[a-z]+/', $en[$key], $b);
    check($a[0] === $b[0], "Valeurs à remplacer différentes : $key");
}
// Une langue proposée dans les préférences = un fichier de langue.
require __DIR__ . '/../app/models/UserPreferenceModel.php';
foreach (array_keys(UserPreferenceModel::LOCALES) as $code) {
    check(is_file(__DIR__ . "/../app/lang/$code.php"), "Fichier de langue présent : $code");
}
check(count($fr) >= 30, 'Au moins 30 libellés traduits');
foreach (['utilisateur', 'gestionnaire', 'administrateur'] as $role) {
    check(isset($fr["role.$role"], $en["role.$role"]), "Rôle traduit : $role");
}

// Fonction t() : langue forcée, valeurs remplacées, clé absente.
check(t('nav.orders', [], 'en') === 'Orders' && t('nav.orders', [], 'fr') === 'Commandes', 't() : texte de la langue demandée');
check(t('form.errors_many', ['count' => 3], 'en') === '✖ 3 fields to fix', 't() : valeur remplacée');
check(t('form.errors_many', ['count' => 3], 'fr') === '✖ 3 champs à corriger', 't() : valeur remplacée en français');
check(t('cle.inconnue', [], 'en') === 'cle.inconnue', 't() : clé absente rendue telle quelle');
// Sans compte connecté (pas de session) : français.
check(locale() === 'fr' && t('nav.home') === 'Accueil', 'Visiteur : français par défaut');

echo "$checks contrôles réussis.\n";
