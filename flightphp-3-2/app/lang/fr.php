<?php
/**
 * Textes de l'interface en français (langue par défaut).
 * Une clé = un texte ; « :nom » est remplacé par une valeur (voir t() dans helpers.php).
 * Chaque clé doit exister aussi dans en.php (vérifié par tests/langues.php).
 */
return [
    // Menu et en-tête
    'nav.home'           => 'Accueil',
    'nav.verify'         => 'Vérifier mon adresse',
    'nav.dashboard'      => 'Tableau de bord',
    'nav.clients'        => 'Clients',
    'nav.products'       => 'Produits',
    'nav.orders'         => 'Commandes',
    'nav.trash'          => 'Corbeille',
    'nav.journal'        => 'Journal',
    'nav.login'          => 'Connexion',
    'nav.register'       => 'Inscription',
    'nav.profile'        => 'Mon profil',
    'nav.logout'         => 'Déconnexion',
    'nav.logout_loading' => 'Déconnexion…',
    'nav.breadcrumb'     => 'Fil d’Ariane',

    // Rôles
    'role.utilisateur'    => 'Utilisateur',
    'role.gestionnaire'   => 'Gestionnaire',
    'role.administrateur' => 'Administrateur',

    // Messages et erreurs de formulaire
    'flash.success'    => '✔ Succès :',
    'flash.error'      => '✖ Erreur :',
    'form.errors_one'  => '✖ 1 champ à corriger',
    'form.errors_many' => '✖ :count champs à corriger',

    // Accueil
    'home.title'    => 'Bienvenue sur VetCare',
    'home.intro'    => 'Gestion de la clinique vétérinaire : clients, animaux, produits et commandes.',
    'home.login'    => 'Se connecter',
    'home.register' => 'Créer un compte',
    'home.clients'  => 'Voir les clients',

    // Préférences
    'prefs.link'           => 'Mes préférences (langue, notifications)',
    'prefs.title'          => 'Mes préférences',
    'prefs.intro'          => 'Vos choix sont enregistrés avec votre compte : vous les retrouvez sur n\'importe quel ordinateur ou navigateur.',
    'prefs.language'       => 'Langue de l\'application',
    'prefs.notifications'  => 'Afficher les notifications (alertes de stock bas et de commandes en retard sur le tableau de bord)',
    'prefs.security_mails' => 'Les e-mails liés à la sécurité du compte (mot de passe oublié, changement d\'adresse) sont toujours envoyés.',
    'prefs.notifications_label' => 'Notifications',
    'prefs.no_notifications' => 'Aucune notification pour votre rôle : les alertes de stock et de commandes en retard sont réservées au gestionnaire et à l\'administrateur.',
    'prefs.alerts_off'       => 'Les alertes du tableau de bord sont masquées (notifications désactivées dans vos préférences).',
    'prefs.alerts_on_link'   => 'Réactiver les notifications',
    'prefs.save'           => 'Enregistrer',
    'prefs.saving'         => 'Enregistrement…',
    'prefs.saved'          => 'Vos préférences ont été enregistrées.',
    'prefs.error_locale'   => 'Choisissez une langue dans la liste.',

    // Connexion
    'auth.logged_in' => 'Vous êtes connecté.',

    // Perte de connexion
    'net.offline' => '⚠ Vous êtes hors ligne : les pages et les envois ne fonctionneront pas tant que la connexion ne sera pas revenue.',
    'net.online'  => '✔ Connexion rétablie.',
    'net.send_failed' => '✖ L’envoi n’a pas abouti : le serveur ne répond pas, la connexion au réseau est sans doute coupée. Votre saisie est toujours là. Vérifiez la connexion, puis cliquez de nouveau sur le bouton.',
    'net.draft_restored' => '↺ Votre saisie précédente (envoi non abouti) a été remise dans le formulaire. Vérifiez-la, puis enregistrez.',
    'net.retry'          => 'Réessayer l’envoi',
    'net.retrying'       => 'Nouvel essai…',
    'net.back_online'    => '✔ La connexion est revenue : vous pouvez réessayer.',
];
