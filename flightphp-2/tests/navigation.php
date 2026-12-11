<?php

/** php tests/navigation.php — fil d'Ariane et adresses de retour, sans base. */
declare(strict_types=1);
require __DIR__ . '/../app/helpers.php';
$checks = 0;
function check(bool $ok, string $label): void
{
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++;
}
$_SESSION = [];
check(back_to_list('/clients') === '/clients', 'Adresse de retour par défaut');
$url = list_url('/clients', ['q' => 'Nom & Prénom', 'tri' => 'nom', 'ordre' => 'desc'], ['page' => 2]);
remember_list('/clients', $url);
check(back_to_list('/clients') === '/clients?q=Nom+%26+Pr%C3%A9nom&tri=nom&ordre=desc&page=2', 'Contexte encodé conservé');
remember_list('/commandes', '/commandes?page=2');
remember_list('/corbeille', '/corbeille?page=3');
check(back_to_list('/commandes') === '/commandes?page=2', 'Page des commandes conservée');
check(back_to_list('/corbeille') === '/corbeille?page=3', 'Page de corbeille conservée');
check(back_to_list('/clients') === $url, 'Contexte indépendant par liste');
foreach (['https://example.com', '//example.com', '/clients-autre', '/clients/1', ['page' => 2]] as $invalid) {
    $_SESSION['last_list']['/clients'] = $invalid;
    check(back_to_list('/clients') === '/clients', 'Retour invalide ignoré');
}
remember_list('/clients', $url);
$html = breadcrumbs([['Clients', back_to_list('/clients')], ['<script>nom</script>']]);
check(str_contains($html, '<a href="/">Accueil</a>'), 'Accueil accessible');
check(str_contains($html, e($url)), 'Adresse et paramètres échappés');
check(!str_contains($html, '<script>') && str_contains($html, '&lt;script&gt;nom&lt;/script&gt;'), 'Nom échappé');
check(substr_count($html, 'aria-current="page"') === 1, 'Une seule page courante');
check(str_contains($html, '<span aria-current="page">&lt;script&gt;nom&lt;/script&gt;</span>'), 'Page courante sans lien');
check(str_contains($html, 'aria-label="Fil d’Ariane"'), 'Navigation nommée');
echo "$checks contrôles réussis.\n";
