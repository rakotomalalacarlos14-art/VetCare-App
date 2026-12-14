# VetCare – Niveau 3, partie 2 (flightphp-3-2)

Copie du niveau 3, partie 1 (sécurité du compte et traçabilité : mot de passe oublié, vérification de l'adresse e-mail, journal des actions sensibles, historique des statuts des commandes), à laquelle s'ajoutent le confort et la robustesse : restauration depuis la corbeille, alertes du tableau de bord, préférences de l'utilisateur (langue, notifications) et gestion de la perte de connexion. Un contrôle qualité final (secrets, droits de chaque route, base recréée, affichage sur téléphone) et la liste des fonctions non terminées sont décrits à la fin de ce fichier.

Technologies : FlightPHP 3 + SQLite.

> Les niveaux précédents restent disponibles, inchangés, dans les dossiers `flightphp-1/`, `flightphp-2/` et `flightphp-3-1/`.

## Prérequis

- PHP 8.1 ou plus, avec les extensions `pdo_sqlite` et `mbstring` (vérifier avec `php -m`)
- Composer 2
- Pour les deux tests dans le navigateur seulement (perte de connexion, affichage) : Node 22 ou plus et Google Chrome (ou Chromium)

## Installation et lancement

```bash
cd flightphp-3-2
composer install                      # installe FlightPHP dans vendor/
php database/init.php                 # crée la base avec les données de démonstration
php -S localhost:8000 -t public       # lance le serveur de développement
```

Ouvrir ensuite <http://localhost:8000> dans le navigateur.

## Organisation des fichiers

Le projet suit le modèle MVC : la **route** (dans `public/index.php`) appelle un **contrôleur**, qui lit ou écrit les données par un **modèle**, puis affiche une **vue**.

| Fichier / dossier | Rôle |
| --- | --- |
| `public/index.php` | Point d'entrée unique : déclare les routes, avec le rôle exigé pour chacune, et lance Flight |
| `public/css/style.css` | Style commun (couleurs de la charte, affichage sur téléphone) |
| `public/js/app.js` | Recherche en direct avec délai, bouton bloqué pendant l'envoi, focus sur les messages, retour arrière ; perte de connexion : bandeau hors ligne, envoi des formulaires en arrière-plan, message d'échec avec « Réessayer l'envoi », saisie gardée dans l'onglet |
| `public/js/orders.js` | Formulaire de commande : ajouter ou retirer une ligne |
| `app/helpers.php` | Fonctions communes : affichage (`e()`, `render()`, `flash()`, `money()`, `local_date_fr()`), sécurité (`csrf_check()`, `allow()`, `can()`, jeton contre le double envoi), listes (`list_url()`, `sort_header()`, `read_sort()`, `read_choice()`, `read_date()`), navigation (`breadcrumbs()`, `back_to_list()`), erreurs de formulaire (`error_summary()`, `form_error_redirect()`) |
| `app/controllers/` | Reçoivent la requête, appellent le modèle, choisissent la vue |
| ├ `AuthController.php` | Inscription, connexion, déconnexion, mot de passe oublié, vérification de l'adresse e-mail |
| ├ `ClientController.php` | Clients et leurs animaux |
| ├ `ProductController.php` | Produits et prestations |
| ├ `OrderController.php` | Commandes : liste (tri, filtres), détail, création, statuts |
| ├ `DashboardController.php` | Tableau de bord |
| ├ `DeletionController.php` | Suppression logique, corbeille, restauration, suppression définitive |
| ├ `AuditLogController.php` | Journal des actions sensibles (administrateur) |
| └ `ProfileController.php` | Profil et mot de passe de l'utilisateur connecté, changement d'adresse e-mail, préférences (langue, notifications) |
| `app/models/` | Toutes les requêtes SQL, une classe par sujet : `UserModel`, `ClientModel`, `ProductModel`, `OrderModel`, `DashboardModel` (calculs du tableau de bord, heure de Madagascar), `DeletionModel` (suppression, corbeille, restauration), `AlertModel` (alertes du tableau de bord), `AuditLogModel` (journal des actions sensibles), `PasswordResetModel` (liens de réinitialisation), `EmailVerificationModel` (liens de vérification d'adresse), `UserPreferenceModel` (langue et notifications de chaque compte) |
| `app/lang/` | Textes de l'interface, un fichier par langue (`fr.php`, `en.php`), lus par la fonction `t()` (voir « Préférences de l'utilisateur ») |
| `app/views/` | Pages HTML, un dossier par sujet ; `layout.php` est la mise en page commune (en-tête, menu, messages) |
| `database/` | `schema.sql` (tables), `seed.sql` (données de démonstration), `init.php` (création de la base), `connection.php` (PDO), `modele.md` (modèle de données) |
| `database/migrations/` et `database/migrate-*.php` | Mise à jour d'une base existante sans la recréer : statuts des commandes, journal, historique des statuts, restauration, préférences (chaque script lance une migration) |
| `bin/change-role.php` | Changement de rôle en ligne de commande, réservé à qui a accès au serveur (voir « Changer un rôle et conserver une trace ») |
| `storage/mails.log` | E-mails simulés (créé au premier envoi, non versionné) |
| `tests/` | Scripts de test (voir « Tests ») |
| `composer.json` | Liste des dépendances du projet (FlightPHP) |
| `composer.lock` | Versions exactes installées, pour que les deux membres aient les mêmes |
| `vendor/` | Bibliothèques installées par Composer (non versionné) |

À la racine du dépôt, `docs/` contient la note de recherche et les maquettes.

## Comptes de démonstration

Créés par `php database/init.php`. Mot de passe de chaque compte : `password` (démonstration uniquement).

| E-mail | Rôle | Peut supprimer un client ? |
| --- | --- | --- |
| `utilisateur@example.com` | Utilisateur | Non (page « Accès refusé ») |
| `gestionnaire@example.com` | Gestionnaire | Oui |
| `admin@example.com` | Administrateur | Oui |

Un compte créé par la page d'inscription a toujours le rôle Utilisateur. Il doit confirmer son adresse e-mail (lien dans `storage/mails.log`, voir « Envoi des e-mails ») avant d'accéder aux clients, produits et commandes. Les trois comptes ci-dessus sont déjà vérifiés.

## Envoi des e-mails (simulé)

L'application n'envoie aucun e-mail sur Internet. Chaque message est **ajouté à la fin du fichier `storage/mails.log`** (fonction `send_mail()` dans `app/helpers.php`). Ce fichier est ignoré par Git.

Pour lire les derniers e-mails pendant la démonstration, puis copier le lien dans le navigateur :

```bash
tail -n 20 storage/mails.log
```

| E-mail | Envoyé quand | Contenu |
| --- | --- | --- |
| Réinitialiser votre mot de passe | Demande sur « Mot de passe oublié ? » (seulement si le compte existe, 3 au plus par 15 minutes) | Lien `/reinitialiser-mot-de-passe?jeton=…`, valable 30 minutes, une seule fois |
| Confirmez votre adresse e-mail | Inscription, bouton « Renvoyer le lien », ou nouvelle adresse choisie dans le profil | Lien `/verifier-email?jeton=…`, valable 24 heures, une seule fois |
| Demande de changement d'adresse e-mail | Nouvelle adresse choisie dans le profil | Avertissement envoyé à l'**ancienne** adresse |

Les liens commencent par l'adresse de l'application, fixée dans `public/index.php` : `http://localhost:8000` par défaut. Elle n'est jamais lue dans la requête (en-tête `Host`), qu'un attaquant peut falsifier. Pour une autre adresse :

```bash
APP_URL=http://localhost:8080 php -S localhost:8080 -t public
```

Seule l'empreinte SHA-256 des jetons est enregistrée dans la base (`password_resets`, `email_verifications`) : le lien complet n'existe que dans l'e-mail.

## Démonstration

Avant de commencer, remettre la base à zéro (les données actuelles sont perdues), puis lancer le serveur :

```bash
php database/init.php --reset
php -S localhost:8000 -t public
```

Avec ces données, les montants attendus sont ceux indiqués ci-dessous. Les e-mails (vérification, mot de passe oublié) se lisent avec `tail -n 20 storage/mails.log` dans un second terminal.

| # | Compte | Faire | Résultat attendu |
| --- | --- | --- | --- |
| 1 | Nouveau compte | **Inscription** : nom, e-mail, mot de passe de 8 caractères ou plus. Ouvrir `storage/mails.log` et copier le lien `/verifier-email?jeton=…` dans le navigateur. Puis **Déconnexion** et **Connexion** avec ce compte. | « ✔ Votre compte a été créé » et la page « Vérifiez votre adresse e-mail » (clients, produits et commandes bloqués). Après le lien : « ✔ Votre adresse e-mail … est confirmée ». Puis « ✔ Vous êtes connecté » ; le nom et le rôle Utilisateur s'affichent en haut. |
| 2 | Nouveau compte | **Clients › + Nouveau client** : prénom, nom, et `abc` comme **téléphone** (erreur volontaire que le navigateur laisse passer). Enregistrer. Corriger le téléphone, puis Enregistrer. | D'abord « ✖ 1 champ à corriger » et « Veuillez saisir un numéro de téléphone valide. » sous le champ : c'est le serveur qui refuse, et le reste de la saisie est conservé. Ensuite « ✔ Le client a été créé ». (Un e-mail sans @ est refusé plus tôt, par le navigateur lui-même, avec sa bulle « Veuillez inclure "@" dans l'adresse e-mail ».) |
| 3 | Nouveau compte | **Commandes › + Nouvelle commande** : ce client, « Vermifuge (boîte de 4) » × 2, **+ Ajouter un produit**, « Consultation » × 1. Enregistrer, puis **Valider la commande**. | Total **54 000 Ar** (2 × 12 000 + 30 000), puis « ✔ La commande est maintenant « Validée » ». Dans **Historique des statuts**, sous les produits : une ligne Brouillon → Validée, avec la date (UTC) et le nom du compte. |
| 4 | Nouveau compte | **Commandes** : Statut « Validées ou livrées », puis clic sur l'en-tête **Total**. Ouvrir la commande. | Seules les commandes validées ou livrées, triées par total (▲). Le détail s'ouvre ; « Retour à la liste » garde le filtre et le tri. |
| 5 | Nouveau compte | Fiche du client, puis taper à la main l'adresse `/clients/<numéro>/supprimer`. | Page « ⛔ Accès refusé » : action réservée au rôle Gestionnaire. |
| 6 | `gestionnaire@example.com` | Fiche du même client › **Supprimer** › **Confirmer la suppression**. Puis ouvrir la commande de l'étape 3. | Une page de confirmation, puis « ✔ L'élément a été supprimé de la liste ». Le client n'est plus dans la liste, mais la commande reste lisible, avec le client marqué « (archivé) ». |
| 7 | `gestionnaire@example.com` | **Tableau de bord** (« Ce mois »), puis clic sur le chiffre d'affaires. Revenir au tableau de bord et cliquer sur **Voir les produits à stock bas**, dans « Alertes à traiter ». | **54 000 Ar** sur le tableau de bord, et « 1 commande trouvée, montant total : 54 000 Ar » dans la liste ouverte. L'alerte affiche « ⚠ Stock bas : 1 produit » ; son lien ouvre la liste des produits filtrée sur le stock bas, avec « Shampoing antiparasitaire » (stock 0). |
| 8 | Nouveau compte | **Profil** (clic sur son nom) › Changer mon mot de passe, d'abord avec un ancien mot de passe faux, puis avec le bon. Se reconnecter. | D'abord « L'ancien mot de passe est incorrect », puis « ✔ Votre mot de passe a été modifié ». La connexion marche avec le nouveau mot de passe. |
| 9 | Nouveau compte | **Profil** : nouvelle adresse e-mail **sans** remplir « Mot de passe actuel », puis avec le mot de passe. Regarder `storage/mails.log`, ouvrir le lien envoyé à la nouvelle adresse. Se déconnecter et se reconnecter avec la nouvelle adresse. | D'abord « saisissez votre mot de passe actuel ». Ensuite « Changement en attente », deux e-mails : le lien vers la nouvelle adresse et un avertissement à l'ancienne. Après le lien, « ✔ Votre adresse e-mail … est confirmée » ; la connexion marche avec la nouvelle adresse, plus avec l'ancienne. |
| 10 | Visiteur | **Connexion › Mot de passe oublié ?** : d'abord `inconnu@example.com`, puis `gestionnaire@example.com`. Ouvrir le lien de `storage/mails.log`, choisir un nouveau mot de passe, puis rouvrir le même lien. | Le même message les deux fois (« Si un compte existe… »), mais un seul e-mail, pour le gestionnaire. Puis « ✔ Votre mot de passe a été changé » ; la connexion marche avec le nouveau. Le lien rouvert affiche « Ce lien … a déjà servi ». |
| 11 | `gestionnaire@example.com` | **Profil › Mes préférences** : choisir **English**, décocher les notifications, Enregistrer. Ouvrir le **Tableau de bord**. Se déconnecter, puis se reconnecter dans **un autre navigateur** (ou une fenêtre privée). | « ✔ Your preferences have been saved. », le menu passe en anglais (Dashboard, Clients, Products, Orders, Log out). Le tableau de bord n'affiche plus les alertes mais « Dashboard alerts are hidden » avec un lien pour les réactiver. Dans l'autre navigateur : « You are logged in. » et tout est encore en anglais. Remettre ensuite Français et les notifications. |
| 12 | `gestionnaire@example.com` | **Clients › + Nouveau client** : prénom et nom. Ouvrir les outils de Chrome (**F12 › Réseau**) et choisir **Hors connexion**, puis **Enregistrer**. Recharger n'est pas possible hors ligne : remettre **Pas de limitation**, puis cliquer **Réessayer l'envoi**. | Hors connexion : bandeau « ⚠ Vous êtes hors ligne », puis « ✖ L'envoi n'a pas abouti… Votre saisie est toujours là » avec le bouton **Réessayer l'envoi** ; on reste sur le formulaire, rien n'est perdu. Réseau remis : « ✔ Connexion rétablie » et « La connexion est revenue : vous pouvez réessayer » ; rien n'est renvoyé tout seul. Après le clic : « ✔ Le client a été créé », un seul client dans la liste. |
| 13 | `admin@example.com` | **Connexion** d'abord avec un mot de passe faux, puis avec `password`. **Corbeille** › **Restaurer** sur le client supprimé à l'étape 6 › **Confirmer la restauration**. | D'abord « E-mail ou mot de passe incorrect. », puis connecté. La corbeille liste le client archivé ; après la confirmation : « ✔ L'élément a été restauré. Les autres éléments liés restent dans leur état actuel. » Le client est de nouveau dans **Clients**, et la commande de l'étape 3 n'affiche plus « (archivé) ». |
| 14 | `admin@example.com` | **Journal** (menu). Essayer ensuite le filtre **Action** : « Restauration ». | Les 4 actions précédentes, de la plus récente à la plus ancienne : « Restauration » (Administrateur Démo) ; « Connexion échouée » (acteur « Non identifié », cible « Compte n° 3 », celui de l'administrateur, étape 13) ; « Connexion échouée » (cible « Compte non identifié » : l'ancienne adresse essayée à l'étape 9 n'appartient plus à aucun compte) ; « Suppression logique » (Gestionnaire Démo) du client de l'étape 6. Le filtre ne garde que la restauration. Aucun mot de passe ni contenu de formulaire n'apparaît. |

Mot de passe des comptes de démonstration : `password`.

### Scénario de démonstration du niveau 3

Les 8 points demandés pour le jalon final, dans les étapes ci-dessus :

| Point du scénario | Étape | Compte |
| --- | --- | --- |
| Demander la réinitialisation d'un mot de passe et suivre le lien reçu | 10 | Visiteur |
| Vérifier une adresse e-mail à l'inscription | 1 | Nouveau compte |
| Changer le statut d'une commande et consulter son historique | 3 | Nouveau compte |
| Supprimer un élément, le retrouver dans la corbeille, puis le restaurer | 6 puis 13 | Gestionnaire, puis administrateur |
| Montrer une alerte de stock bas et suivre son lien vers la liste filtrée | 7 | Gestionnaire |
| Changer la langue et vérifier qu'elle est conservée après reconnexion | 11 | Gestionnaire |
| Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes | 14 | Administrateur |
| Simuler une perte de connexion pendant un envoi de formulaire | 12 | Gestionnaire |

Faire les étapes dans l'ordre, de 1 à 14 : chacune utilise ce que les précédentes ont créé.

## Routes disponibles

Le droit est vérifié côté serveur sur chaque route (`allow()` dans `public/index.php`). Un visiteur non connecté est renvoyé vers `/connexion` ; un compte dont l'adresse n'est pas confirmée est renvoyé vers `/verification-email` (sauf profil et déconnexion) ; un rôle insuffisant reçoit une page 403 « Accès refusé ».

| Méthode | Adresse | Écran | Accès |
| --- | --- | --- | --- |
| GET | `/` | Accueil | tout le monde |
| GET, POST | `/connexion` | Connexion | visiteur |
| GET, POST | `/inscription` | Inscription (rôle Utilisateur) | visiteur |
| POST | `/deconnexion` | Déconnexion | connecté |
| GET, POST | `/mot-de-passe-oublie` | Demande d'un lien de réinitialisation (même message que le compte existe ou non) | visiteur |
| GET, POST | `/reinitialiser-mot-de-passe?jeton=…` | Choix d'un nouveau mot de passe depuis le lien reçu | visiteur |
| GET | `/verifier-email?jeton=…` | Confirmation de l'adresse e-mail depuis le lien reçu | tout le monde |
| GET | `/verification-email` | « Vérifiez votre adresse e-mail », seule page ouverte (avec le profil) tant que l'adresse n'est pas confirmée | connecté |
| POST | `/verification-email/renvoyer` | Nouveau lien de vérification (3 au plus par 15 minutes) | connecté |
| GET | `/tableau-de-bord` | Tableau de bord : commandes du jour, chiffre d'affaires (commandes validées et livrées) sur une période (`?periode=mois`, `mois-dernier`, `7-jours`, `aujourdhui`, ou `?du=2026-12-01&au=2026-12-15`) avec un graphique d'évolution par jour, mois ou année, commandes en attente (brouillons) | gestionnaire et plus |
| GET, POST | `/profil` | Mon profil : modification du nom et de l'e-mail (nouvelle adresse : mot de passe actuel exigé, puis confirmation par lien ; le rôle n'est jamais modifiable ici) | connecté |
| POST | `/profil/mot-de-passe` | Changement du mot de passe (ancien mot de passe obligatoire) | connecté |
| GET, POST | `/profil/preferences` | Mes préférences : langue (français ou anglais) et, pour le gestionnaire et l'administrateur, notifications (alertes du tableau de bord) ; enregistrées dans la base | connecté |
| GET | `/clients` | Liste des clients (`?page=2`) | utilisateur et plus |
| GET | `/clients/@id` | Fiche détail d'un client et de ses animaux | utilisateur et plus |
| GET, POST | `/clients/nouveau`, `/clients` | Création d'un client | utilisateur et plus |
| GET, POST | `/clients/@id/modifier`, `/clients/@id` | Modification d'un client | utilisateur et plus |
| GET, POST | `/clients/@id/supprimer` | Confirmation puis suppression logique (`deleted_at`) | gestionnaire et plus |
| GET | `/produits` | Liste des produits et prestations avec leur catégorie (`?page=2`) | utilisateur et plus |
| GET | `/produits/@id` | Fiche détail d'un produit | utilisateur et plus |
| GET, POST | `/produits/nouveau`, `/produits` | Création d'un produit (prix, stock, catégorie) | gestionnaire et plus |
| GET, POST | `/produits/@id/modifier`, `/produits/@id` | Modification d'un produit | gestionnaire et plus |
| — | toute autre adresse, ou id inexistant | Page 404 « Page introuvable » | — |

## Tests

30 scripts PHP et 2 tests dans le navigateur, sans bibliothèque à installer. Pour tout lancer d'un coup, depuis le dossier `flightphp-3-2` :

```bash
bash tests/tout.sh   # 32 tests, environ 1 minute ; résumé « 32 tests lancés, 0 en échec »
```

Il affiche OK ou ÉCHEC pour chaque test (avec le détail en cas d'échec) et se termine par le code 1 si un test échoue. Il donne aux scripts une base de démonstration temporaire : la base du projet n'a pas besoin d'exister et n'est pas touchée. Sans Node 22 ou sans Chrome, les deux tests dans le navigateur sont signalés « IGNORÉ ».

Sans ce script, avec la base déjà créée (`php database/init.php`) :

```bash
for f in tests/*.php; do php "$f" > /dev/null && echo "OK     $f" || echo "ÉCHEC  $f"; done
```

Pour voir le détail d'un script : `php tests/nom_du_script.php`.

| Script | Ce qu'il vérifie | Base utilisée |
| --- | --- | --- |
| `order-statuses.php` | Schéma des commandes et migration des anciens statuts | bases temporaires |
| `order-write.php` | Création et modification des commandes et de leurs lignes | mémoire |
| `order-read.php` | Liste et détail des commandes, totaux calculés avec les prix enregistrés | mémoire |
| `order-transitions.php` | Changements de statut autorisés ou refusés, selon le rôle | mémoire |
| `tri_commandes.php` | Tri de la liste des commandes, chaque colonne, sur toutes les pages | mémoire |
| `dashboard_totaux.php` | Mêmes totaux dans le tableau de bord et dans la liste des commandes (heure de Madagascar) | mémoire |
| `deletions.php` | Suppression logique : l'élément disparaît des listes, ses données restent | mémoire |
| `trash.php` | Corbeille de l'administrateur | mémoire |
| `purge.php` | Suppression définitive, bloquée si des données liées doivent être gardées | mémoire |
| `navigation.php` | Fil d'Ariane et liens de retour vers la liste | aucune |
| `form-history.php` | Saisie et erreurs conservées après une erreur de formulaire | aucune |
| `formulaires_test.php` | Formulaires réels : saisie conservée, serveur aussi strict que le navigateur, double envoi | serveur de test (port 8098) |
| `profil_role_test.php` | Le rôle ne peut pas être modifié depuis la page profil, même en ajoutant `role=administrateur` à la main | serveur de test (port 8099), compte temporaire supprimé à la fin (son e-mail de vérification reste dans `storage/mails.log`) |
| `mot_de_passe_oublie.php` | Mot de passe oublié : même message pour une adresse inconnue, jeton haché, limite des demandes, jeton expiré ou déjà utilisé refusé, nouveau mot de passe actif | serveur de test (port 8099) sur une base temporaire |
| `verification_email.php` | Vérification de l'adresse : lien à l'inscription, pages bloquées avant vérification, renvoi limité, changement d'adresse avec mot de passe et confirmation | serveur de test (port 8097) sur une base temporaire |
| `perf_listes.php` | Temps des listes avec 50 000 clients et 20 000 produits (moins de 200 ms par page) | copie temporaire de la base |
| `preferences.php` | Table des préférences : valeurs par défaut, une ligne par compte, valeurs refusées, migration relancée deux fois | mémoire et base temporaire |
| `langues.php` | Fichiers de langue : mêmes clés en français et en anglais, aucun texte vide, fonction `t()` | aucune |
| `preferences-http.php` | Page des préférences, interface traduite, notifications selon le rôle, préférences retrouvées depuis un autre navigateur | serveur de test (port 8094) sur une base temporaire |
| `secrets.php` | Aucun secret dans le dépôt ni dans l'historique Git : fichiers sensibles, règles `.gitignore`, mots de passe et clés, comptes de démonstration | dépôt Git, en lecture seule |
| `droits-routes.php` | Droits de chaque route, lue dans le routeur, avec 5 profils (visiteur, non vérifié, utilisateur, gestionnaire, administrateur) | serveur de test (port 8090) sur une base temporaire |
| `base-neuve.php` | Base recréée de zéro par `init.php` : intégrité, clés étrangères, tables et index, migrations, `--reset` | copie temporaire du dossier `database/` |

Les scripts du journal, de l'historique des statuts, de la restauration et des alertes sont décrits dans leurs sections, plus bas.

Deux tests à part se lancent avec Node, car ils pilotent un vrai navigateur (Chrome sans fenêtre) :

```bash
node tests/perte-connexion.mjs   # 60 contrôles : bandeau, message, saisie gardée, Réessayer, aucun doublon
node tests/affichage.mjs         # 437 contrôles : 29 pages sur téléphone (375 px) et ordinateur (1280 px)
```

Chacun crée sa propre base temporaire et son serveur (ports 8092 et 8091) ; ils ne demandent aucune bibliothèque à installer. Avec Chromium : `CHROME=chromium node tests/affichage.mjs`.

Aucun script ne modifie la vraie base : ils travaillent en mémoire, sur une copie, ou suppriment ce qu'ils ont créé.

## Commandes

Après connexion, ouvrir **Commandes** dans le menu (`/commandes`). La liste est
paginée par 10, de la commande la plus récente à la plus ancienne, et affiche le
client, l'auteur, le statut, la date et le total. Cliquer sur le numéro pour ouvrir
le détail avec les produits, quantités, prix unitaires enregistrés et sous-totaux.
La liste se filtre par statut et par dates de création, à l'heure de Madagascar
(`?statut=ventes&du=2026-12-01&au=2026-12-31` ; `statut` : `draft`, `validated`,
`delivered`, `cancelled`, `non-annulees` ou `ventes`). Le gestionnaire et
l'administrateur voient aussi le montant total des commandes trouvées. Les chiffres
du tableau de bord ouvrent cette liste avec les filtres correspondants.
Les utilisateurs connectés peuvent consulter les commandes des autres utilisateurs,
mais leurs droits de modification restent limités selon les règles ci-dessous.

Utiliser **Nouvelle commande** dans la liste (`/commandes/nouveau`).
Choisir un client, ajouter les produits ou prestations et saisir les quantités,
puis cliquer sur **Enregistrer le brouillon**. Chaque produit ne peut apparaître
qu'une fois : augmenter sa quantité au lieu de l'ajouter une seconde fois.
Une commande contient entre 1 et 100 lignes et chaque quantité est un entier
entre 1 et 1 000.

Après l'enregistrement, le détail s'ouvre à l'adresse `/commandes/{id}` avec un
message de succès. Le bouton **Modifier le brouillon** ouvre le formulaire
`/commandes/{id}/modifier`. Il permet de changer le client et les quantités,
d'ajouter des produits ou de retirer des lignes. Les changements sont enregistrés
ensemble dans une transaction : une erreur ne laisse aucune commande partielle.
Le prix unitaire est copié depuis le catalogue lors du premier ajout ; les lignes
déjà enregistrées conservent leur prix, même si le catalogue a changé.
Le prix, l'auteur et le statut envoyés par le navigateur ne sont pas acceptés.

Le total est calculé côté serveur à chaque lecture :
`COALESCE(SUM(quantity * unit_price), 0)`. Il est donc recalculé après ajout,
modification ou retrait d'une ligne, sans valeur stockée qui pourrait devenir
périmée. La liste et le détail utilisent les mêmes prix historiques, en ariary
entiers. Les produits ou clients archivés restent présents dans l'historique ;
les commandes supprimées sont exclues de la liste et leur détail renvoie 404.

Un utilisateur peut modifier uniquement ses propres brouillons. Un gestionnaire
ou un administrateur peut aussi modifier ceux des autres utilisateurs. Les
commandes validées, livrées, annulées ou supprimées ne sont pas modifiables.
Les formulaires sont protégés par un jeton CSRF. JavaScript permet d'ajouter et de
retirer des lignes ; sans JavaScript, les lignes affichées restent enregistrables.

### Statuts et annulation

Les actions disponibles apparaissent sur le détail de la commande :

| Statut actuel | Action | Nouveau statut | Qui peut agir ? |
| --- | --- | --- | --- |
| Brouillon (`draft`) | Valider la commande | Validée (`validated`) | Auteur, gestionnaire ou administrateur |
| Validée (`validated`) | Marquer comme livrée | Livrée (`delivered`) | Auteur, gestionnaire ou administrateur |
| Brouillon ou validée | Annuler la commande | Annulée (`cancelled`) | Gestionnaire ou administrateur |

La validation exige au moins une ligne. L'annulation exige de cocher la confirmation,
vérifiée aussi côté serveur. Elle conserve la commande, ses lignes, ses prix et son
total dans l'historique. Une commande livrée ou annulée ne peut plus changer de
statut. Les sauts d'étape, retours arrière et répétitions d'une transition sont
refusés (409) ; les droits insuffisants sont refusés (403). Chaque transition est
vérifiée et enregistrée dans une transaction, puis redirige vers le détail avec
un message de succès. Les changements de statut utilisent uniquement POST avec
un jeton CSRF ; aucune action n'est déclenchée par un simple lien GET.

| Méthode | Adresse | Fonction |
| --- | --- | --- |
| GET | `/commandes` | Liste paginée avec totaux (`?page=2`), filtres par statut et par dates, tri par colonne (`?tri=total&ordre=desc`) |
| GET | `/commandes/{id}` | Détail et total d'une commande |
| GET | `/commandes/nouveau` | Formulaire de création |
| POST | `/commandes` | Enregistrement d'un brouillon |
| GET | `/commandes/{id}/modifier` | Formulaire de modification |
| POST | `/commandes/{id}` | Enregistrement des modifications |
| POST | `/commandes/{id}/statut` | Validation, livraison ou annulation selon les droits |

### Vérification complète de l'étape 2

Depuis `flightphp-3-2/`, lancer les quatre suites PHP. Elles utilisent des bases
en mémoire ou des fichiers temporaires, sans modifier `database/vetcare.sqlite` :

```bash
php tests/order-statuses.php
php tests/order-write.php
php tests/order-read.php
php tests/order-transitions.php
```

Résultat de référence : **380 contrôles réussis** (23 de migration, 43 d'écriture,
24 de lecture et 290 de transitions).

Pour une démonstration manuelle dans le navigateur, créer une commande
avec une consultation et deux croquettes (70 000 Ar), modifier les quantités,
puis la valider et la livrer. Créer un second brouillon pour montrer l'annulation
avec le compte gestionnaire. Les changements de statut ne modifient pas le stock :
la gestion des mouvements de stock ne fait pas partie de cette étape.

## Suppression logique (étape 5 — partie 1)

Le gestionnaire ou l'administrateur peut cliquer sur **Supprimer** dans la fiche
d'un client, d'un produit/prestation ou d'une commande, puis confirmer sur une
page dédiée. L'application remplit `deleted_at` sans effacer la ligne.
Les utilisateurs simples ne peuvent pas supprimer (403) ; chaque POST exige
un jeton CSRF. Ouvrir la confirmation ou cliquer sur Annuler ne supprime rien.

L'élément disparaît des listes, recherches, filtres et sélecteurs de nouvelle
commande ; son détail normal renvoie 404. Les données liées sont conservées,
sans cascade : les animaux et commandes d'un client ne sont pas supprimés,
et les lignes de commande gardent leurs prix historiques. Archiver une commande
ne change pas son statut et n'efface pas ses lignes.

| Méthode | Adresse | Accès |
| --- | --- | --- |
| GET, POST | `/clients/{id}/supprimer` | Gestionnaire ou administrateur ; confirmation puis archivage |
| GET, POST | `/produits/{id}/supprimer` | Gestionnaire ou administrateur ; confirmation puis archivage |
| GET, POST | `/commandes/{id}/supprimer` | Gestionnaire ou administrateur ; confirmation puis archivage |

Les champs `deleted_at` existent déjà : aucune migration ni réinitialisation
n'est nécessaire. Test du modèle sur SQLite en mémoire,
sans modifier la base du projet :

```bash
php tests/deletions.php
```

### Corbeille administrateur (étape 5 — partie 2)

L'administrateur dispose du lien **Corbeille** dans le menu (`/corbeille`).
La liste réunit les clients, produits/prestations et commandes archivés, avec
leur type, identifiant, nom et date de suppression. Elle affiche 10 éléments par
page (`?page=2`), du plus récemment supprimé au plus ancien, et un message si elle
est vide. Les éléments actifs ne sont pas inclus.

Un visiteur est redirigé vers la connexion ; un utilisateur ou un gestionnaire
reçoit une page 403, même en saisissant directement l'adresse. La consultation
ne modifie pas les éléments archivés ni leurs données liées. Chaque ligne permet
d'ouvrir la confirmation de suppression définitive décrite ci-dessous.

Test de lecture et de pagination, sur SQLite en mémoire :

```bash
php tests/trash.php
```

### Suppression définitive (étape 5 — partie 3)

Depuis la corbeille, l'administrateur clique sur **Supprimer définitivement**.
La confirmation affiche le nom de l'élément et exige de cocher une case. Le POST
vérifie cette confirmation et le jeton CSRF. Ouvrir la page ou revenir à la corbeille
n'efface rien. Les autres rôles sont refusés sur GET et POST (403) ; un élément
actif ou absent de la corbeille est refusé (404).

| Élément archivé | Règle d'effacement définitif |
| --- | --- |
| Client | Bloqué tant qu'un animal ou une commande le référence, même archivé |
| Produit ou prestation | Bloqué tant qu'une ligne de commande le référence, même dans une commande archivée |
| Commande | Ses lignes sont effacées, puis la commande, dans une même transaction |

Ces blocages préservent les liens historiques. La page de confirmation explique
le blocage et masque le bouton ; un POST direct est aussi refusé (409). Les clés
étrangères `ON DELETE RESTRICT` restent actives. Si l'effacement d'une commande
échoue après celui de ses lignes, la transaction restaure l'ensemble. Les comptes,
animaux et catégories n'ont pas d'écran de suppression définitive dans cette étape.

Après succès, l'administrateur revient à la corbeille avec un message de confirmation.
Les routes GET et POST sont `/corbeille/clients/{id}/supprimer`,
`/corbeille/produits/{id}/supprimer` et `/corbeille/commandes/{id}/supprimer`.
Aucune migration n'est nécessaire.

Test du modèle sur SQLite en mémoire :

```bash
php tests/purge.php
```

### Bilan et vérification complète de l'étape 5

Depuis `flightphp-3-2/`, ces trois suites vérifient la suppression logique, la
corbeille et la suppression définitive sur SQLite en mémoire, sans modifier
`database/vetcare.sqlite` :

```bash
php tests/deletions.php
php tests/trash.php
php tests/purge.php
```

Vérification finale du 11/12/26 : **110 contrôles PHP réussis** (43 de suppression
logique, 20 de corbeille et 47 de suppression définitive), **99 contrôles HTTP
réussis sur une copie temporaire**, et les **380 contrôles de l'étape 2** toujours
réussis. Les essais HTTP couvrent aussi les confirmations mal formées, la pagination,
l'échappement des noms et l'absence de modification lors d'une consultation.
Aucune erreur PHP n'a été relevée pendant le parcours HTTP. Aucun script Python
n'est nécessaire dans le projet ; la base locale n'a pas été modifiée par ces essais.

Scénario conseillé pour la démonstration manuelle, avec des données de test :

1. Avec un gestionnaire, créer un client sans animal ni commande, puis le supprimer
   après confirmation. Vérifier qu'il disparaît de la recherche.
2. Vérifier que le gestionnaire ne voit pas le lien Corbeille et que `/corbeille`
   renvoie 403. Faire le même essai avec un utilisateur simple.
3. Avec l'administrateur, retrouver le client dans la corbeille. Ouvrir la confirmation,
   revenir en arrière pour constater qu'il est conservé, puis confirmer son effacement.
4. Créer un autre client, un produit et une commande liés, puis les archiver.
   Constater que les suppressions définitives du client et du produit sont bloquées.
5. Effacer définitivement la commande ; ses lignes disparaissent aussi. Effacer
   ensuite le produit et le client, si ce dernier ne possède aucun animal ni autre commande.

La vérification automatisée des requêtes ne remplace pas l'observation visuelle
des écrans pendant cette démonstration.

## Navigation (étape 8)

Les détails, formulaires et confirmations partagent un fil d'Ariane :
Accueil, liste concernée, fiche éventuelle, puis page actuelle. La page actuelle
porte `aria-current="page"` ; les noms et adresses sont échappés avant affichage.
La connexion, l'inscription et le profil disposent aussi de ce repère.

Les liens de liste mémorisent le tri, la recherche, les filtres et la pagination
des clients et produits ; les commandes et la corbeille mémorisent leur page.
Le fil d'Ariane et les liens de retour réutilisent ce contexte. Annuler une création
revient à la liste mémorisée ; annuler une modification revient à la fiche.
Après une suppression définitive, le retour vers la corbeille conserve la page,
ajustée si nécessaire lorsqu'il n'y a plus assez de résultats.

Le contexte est stocké séparément pour chaque liste dans la session : il correspond
à la dernière liste visitée dans cette session. Un accès direct sans contexte
utilise l'adresse de liste normale. Une adresse mémorisée étrangère à la liste
est ignorée.

Test autonome, sans base de données :

```bash
php tests/navigation.php
```

### Retour arrière et rafraîchissement (étape 8 — partie 2)

Les listes clients et produits annulent les recherches en cours lorsqu'on quitte
la page. Une réponse ancienne ne peut pas remplacer une recherche plus récente.
Lors d'un retour depuis le cache du navigateur ou d'un déplacement dans l'historique,
la liste est rechargée depuis son URL GET : champs, résultats, filtres, tri et
pagination correspondent à nouveau à cette adresse.

Les erreurs de formulaire utilisent désormais une redirection POST → GET (303).
Cela concerne les clients, produits, commandes, connexion, inscription et profil.
Le formulaire GET réaffiche les valeurs déjà soumises et refusées, avec leurs erreurs,
y compris après rafraîchissement. L'URL contient seulement un identifiant opaque ;
les valeurs restent dans la session, limitées à dix états d'erreur. Un état est lié
à son formulaire et à la session. Les mots de passe ne sont ni conservés dans cet
état ni réaffichés. Après succès, les erreurs de ce formulaire sont supprimées.
La page GET d'erreur conserve le statut 422, ou 401 pour les identifiants incorrects.

La redirection après succès reste en place : rafraîchir une fiche après création
ne renvoie pas le formulaire et ne crée pas de doublon. Le bouton d'enregistrement
est réactivé lorsqu'un formulaire revient depuis le cache du navigateur.

Test autonome des états d'erreur, sans base de données :

```bash
php tests/form-history.php
```

Vérification sur une copie temporaire : 35 contrôles dans Chrome, 72 contrôles HTTP
sur les formulaires et 18 contrôles PHP des états d'erreur réussis. Les essais dans
Chrome couvrent Retour, Avancer, Rafraîchir, la recherche en direct, la pagination,
la correction d'un formulaire et l'absence de double création.

### Messages et retours visuels (étape 8 — partie 3)

Les messages après action indiquent explicitement **Succès** ou **Erreur**, avec
du texte et une icône. Le message principal reçoit le focus au chargement de la
page ; les erreurs utilisent `role="alert"` et les succès `role="status"`.
Les erreurs de formulaire gardent leurs indications près des champs concernés.

Pendant un envoi, le formulaire est marqué occupé et son bouton affiche son
texte de chargement, avec une animation. Il est désactivé pour éviter un second
envoi, puis réactivé au retour dans l'historique. Pendant une recherche en direct,
un message « Recherche en cours… » accompagne l'indicateur sur les résultats,
puis « Recherche terminée. » confirme la mise à jour.

Si la recherche échoue, un message explique comment réessayer avec **Appliquer** ;
les résultats précédents et l'adresse de la dernière recherche réussie sont
conservés. Une nouvelle recherche réussie retire l'état d'erreur. Une session
expirée ramène à la page de connexion.

Les listes vides proposent une consigne adaptée : création d'un élément,
réinitialisation des filtres, ou explication du contenu de la corbeille.
Les exceptions prises en charge par Flight affichent une page 500 simple avec
un retour à l'accueil. Le diagnostic reste dans le journal PHP ; le rendu ne
dépend pas de la base, pour fonctionner même lorsqu'elle est indisponible.

Vérification sur copies temporaires : 25 contrôles dans Chrome et 23 contrôles
HTTP réussis, avec simulation d'erreurs réseau et serveur. Les suites PHP
existantes passent toujours.

### Vérification finale de l'étape 8

Le 11/12/26, les neuf suites PHP ci-dessous totalisent **524 contrôles réussis**.
Les essais sur copies temporaires passent également : **23 contrôles HTTP** et
**33 contrôles Chrome**, couvrant les messages, le chargement, les erreurs simulées,
la reprise de recherche, Retour, Avancer et Rafraîchir. La base temporaire confirme
une seule création après l'essai de double envoi et le rafraîchissement de la fiche.
La syntaxe PHP et JavaScript est valide. Aucun correctif supplémentaire nécessaire.

Pour relancer les suites PHP depuis `flightphp-3-2/` :

```bash
for test in navigation form-history deletions trash purge order-statuses order-write order-read order-transitions; do
    php "tests/$test.php" || break
done
```

Pour une vérification manuelle dans le navigateur : se connecter, rechercher un
produit, ouvrir une autre liste, puis utiliser Retour, Avancer et Rafraîchir.
Vérifier que la recherche et ses résultats correspondent à l'adresse affichée.
Créer ensuite un client et rafraîchir sa fiche : aucun nouvel envoi de formulaire
ni doublon ne doit apparaître. Vérifier aussi une saisie invalide, sa correction,
les messages après action et une recherche sans résultat.

## Base de données SQLite

### Modèle de données (MCD)

![MCD de VetCare](modele_dessin/MCD.png)

Fichier image : [`modele_dessin/MCD.png`](modele_dessin/MCD.png). L'image montre le cœur du modèle (niveau 2 : comptes, clients, animaux, produits, commandes). Le modèle complet, avec les tables ajoutées au niveau 3 (liens de réinitialisation et de vérification, journal, historique des statuts, préférences) et le type de chaque colonne, est décrit dans [`database/modele.md`](database/modele.md).

### Création de la base

Les fichiers `schema.sql` et `seed.sql` permettent de créer une base locale de démonstration. Depuis `flightphp-3-2/` (seul PHP est nécessaire, pas la commande `sqlite3`) :

```bash
php database/init.php            # crée database/vetcare.sqlite (schema.sql puis seed.sql)
php database/init.php --reset    # supprime la base existante et la recrée
php -r '$pdo = require "database/connection.php"; echo "Clients : " . $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn() . PHP_EOL;'
```

Sans `--reset`, le script refuse d'écraser une base existante. La base `.sqlite` est ignorée par Git. Le jeu de démonstration contient un compte par rôle (voir « Comptes de démonstration »). Les prix sont exprimés en ariary entiers. La connexion PDO active les clés étrangères.

### Mise à jour d'une base existante : statuts des commandes

Les commandes utilisent les codes `draft`, `validated`, `delivered` et `cancelled`
(brouillon, validée, livrée et annulée). Pour une base créée avant cette modification,
arrêter le serveur de développement, puis exécuter depuis `flightphp-3-2/` :

```bash
php database/migrate-orders.php
```

La migration convertit `brouillon`, `validee`, `livree` et `annulee` vers ces codes.
Elle conserve les identifiants, clients, auteurs, dates, lignes, quantités et prix
historiques. Elle recrée les index des commandes et vérifie les clés étrangères
avant de valider la transaction ; une erreur annule les changements.
Elle peut être relancée sans modifier les données déjà converties.
Un chemin SQLite peut être fourni en argument pour migrer une autre base.
Ne pas utiliser `init.php --reset` pour cette mise à jour : il efface les données.
Une nouvelle installation utilise directement les nouveaux codes via `init.php`.

Tests autonomes du schéma et de la migration (sur des bases temporaires) :

```bash
php tests/order-statuses.php
```


## Journal des actions sensibles (niveau 3, étape 3 — terminée)

La première partie ajoute la table `audit_logs` et `AuditLogModel`. Seuls les codes
`login_failed`, `archive`, `purge` et `role_changed`, des identifiants et une date UTC
sont enregistrables. Le modèle ne reçoit aucun texte de formulaire, e-mail,
mot de passe ou jeton. Une cible supprimée définitivement garde sa référence dans
le journal ; l'effacement éventuel d'un acteur laisse une trace avec acteur inconnu.

Pour mettre à jour une base existante depuis `flightphp-3-2/`, sans la recréer :

```bash
php database/migrate-audit.php
```

La migration peut être relancée et conserve les données. Une base neuve reçoit
la table via `schema.sql`. Aucun événement de démonstration n'est ajouté au seed.
Test autonome sur SQLite en mémoire :

```bash
php tests/audit-log.php
```

Les 19 contrôles couvrent les actions admises, les valeurs refusées, les références,
la conservation des traces et la migration répétée.

Les connexions échouées et les suppressions sont désormais reliées au journal.
Une connexion refusée ne stocke ni l'adresse saisie ni le mot de passe : seul
l'identifiant du compte visé est conservé s'il existe, avec un acteur inconnu.
Une connexion réussie ou un POST refusé par CSRF ne crée pas d'événement
`login_failed`. Les suppressions enregistrent l'acteur authentifié et la cible.
La suppression et sa trace partagent une transaction ; si l'écriture du journal
échoue, l'élément et ses lignes éventuelles restent présents. Les actions refusées
ne sont pas enregistrées comme des suppressions réussies.

```bash
php tests/audit-actions.php
```

Ces 28 contrôles vérifient les appels de connexion et de suppression, les refus,
l'absence de secrets et l'annulation d'une suppression si le journal échoue.
Ils utilisent une base en mémoire et le contrôleur de connexion sans serveur HTTP.
Les changements de rôle et l'écran `/admin/journal` sont décrits ci-dessous.


### Changer un rôle et conserver une trace

Le profil ignore toujours les champs de rôle envoyés par le navigateur. Pour
l'administration locale, depuis `flightphp-3-2/` :

```text
php bin/change-role.php ID_ADMIN ID_COMPTE ROLE
```

Valeurs de `ROLE` : `utilisateur`, `gestionnaire` ou `administrateur`.

Exemple sur une base de démonstration :

```bash
php bin/change-role.php 3 1 gestionnaire
```

Cet outil nécessite un accès local au serveur. L'identifiant administrateur fourni
sert à vérifier les droits en base et à attribuer la trace ; il ne remplace pas une
authentification. Aucun écran ni route Web de changement de rôle n'est ajouté.
La commande utilise la base configurée par `VETCARE_DB`, sinon la base du projet.
Exécuter d'abord `php database/migrate-audit.php` sur une base existante.

Seul un administrateur peut changer un rôle. Le dernier administrateur ne peut
pas être rétrogradé. Un rôle inchangé ne produit aucune trace. Le rôle et l'événement
`role_changed` sont validés dans la même transaction : une erreur du journal annule
le changement. Les mises à jour SQL manuelles contournent cet outil et ne sont pas
journalisées ; utiliser la commande pour administrer les rôles.

```bash
php tests/audit-roles.php
```

Ces 19 contrôles couvrent les droits, les rôles invalides, l'absence de doublons,
la protection du dernier administrateur et l'annulation en cas d'échec du journal.
L'écran du journal, sa pagination et ses filtres sont décrits ci-dessous.


### Consulter le journal (administrateur)

Le menu **Journal** ouvre `/admin/journal`, protégé côté serveur par le rôle
administrateur et la vérification de l'adresse e-mail. Un visiteur est renvoyé à
la connexion ; un utilisateur ou gestionnaire vérifié reçoit un refus 403.
La page est en lecture seule et affiche 20 événements par page, du plus récent
au plus ancien (identifiant décroissant lorsque les dates sont identiques).

Les filtres GET sont combinables :

- `action` : un des quatre codes du journal ;
- `user` : identifiant de l'acteur ou du compte ciblé par l'action ;
- `date` : jour au format `AAAA-MM-JJ`, en UTC.

La date et l'heure affichées sont également en UTC. Exemple :
`/admin/journal?action=archive&user=3&date=2026-12-12`.
Les liens de pagination conservent les filtres. Une page trop grande est ramenée
à la dernière page disponible ; un filtre invalide produit une réponse 422 et
un message de correction. Un journal vide ou sans résultat affiche une consigne.
Les cibles restent désignées par leur type et identifiant, même après une purge.
Le nom affiché de l'acteur est son nom actuel en base ; il est échappé en HTML.

```bash
php tests/audit-list.php
```

Les 25 contrôles couvrent les filtres, leurs combinaisons, les limites de dates,
l'ordre, la pagination et les entrées invalides. Les essais HTTP sur une base
temporaire totalisent 22 contrôles réussis (accès, rendu, filtres, pagination,
échappement HTML). La vérification finale est détaillée ci-dessous.


### Bilan de validation de l'étape 3 (12/12/26)

L'étape est terminée. Les 13 suites autonomes ci-dessous totalisent **615 contrôles
PHP réussis**, dont **91 pour le journal**. Les deux suites de compte passent
également (31 contrôles du mot de passe oublié et 46 de vérification d'e-mail).
Tous les fichiers PHP de l'application, des scripts et des tests passent le contrôle
de syntaxe.

Depuis `flightphp-3-2/`, pour relancer les suites autonomes sans serveur :

```bash
for test in navigation form-history deletions trash purge order-statuses order-write order-read order-transitions audit-log audit-actions audit-roles audit-list; do
    php "tests/$test.php" || exit 1
done
```

Les essais HTTP sur base temporaire totalisent **34 contrôles réussis** : droits,
filtres, pagination, valeurs invalides, échappement HTML, puis enregistrement réel
d'une connexion échouée, d'un archivage et d'une purge. La commande locale de rôle
produit sa trace ; la cible reste affichable après purge. Des sentinelles envoyées
comme mot de passe, jeton et adresse e-mail de client sont absentes des lignes
stockées dans le journal et de leur affichage. Aucun correctif supplémentaire
n'a été nécessaire lors de cette validation.

Pour démontrer le journal sur une base de démonstration :

1. Effectuer une tentative de connexion avec un mauvais mot de passe.
2. Se connecter comme administrateur, puis créer un client sans animal ni commande.
3. Archiver ce client, puis le supprimer définitivement depuis la corbeille.
4. Ouvrir **Journal** et retrouver les événements avec le filtre d'action.
5. Exécuter la commande locale de changement de rôle, puis rechercher
   `role_changed` dans le journal.
6. Vérifier le refus d'accès avec un compte utilisateur ou gestionnaire.

Les changements SQL manuels restent hors de ce parcours de journalisation ;
utiliser les actions de l'application et la commande dédiée pour les rôles.


## Historique des statuts des commandes (niveau 3, étape 4 — terminée)

`order_status_history` enregistre chaque changement de statut réussi : commande,
ancien et nouveau statuts, utilisateur et date UTC. L'écriture se fait dans la même
transaction que le changement ; une erreur de l'historique annule aussi le statut.
Les refus et les doubles envois ne produisent aucun événement.

Les transitions restent contrôlées côté serveur : l'auteur, le gestionnaire ou
l'administrateur peuvent valider un brouillon puis livrer une commande validée.
Seuls le gestionnaire et l'administrateur peuvent annuler un brouillon ou une
commande validée. Une commande livrée ou annulée n'a plus de transition possible.
Une commande sans ligne ne peut pas être validée.

Pour une base existante, depuis `flightphp-3-2/` :

```bash
php database/migrate-order-history.php
```

La migration est répétable, conserve les données et n'invente aucun événement
antérieur. Les bases neuves reçoivent la table via `schema.sql` ; le seed n'ajoute
pas d'historique artificiel. L'archivage garde les événements. La purge définitive
retire l'historique avec la commande ; sa trace `purge` reste dans `audit_logs`.
Si un utilisateur est effacé, ses événements restent avec un auteur non identifié.
Les mises à jour SQL manuelles contournent cet enregistrement : utiliser les actions
de changement de statut de l'application.

```bash
php tests/order-history.php
```

Les contrôles vérifient les événements, les refus, les doublons, l'annulation
en cas d'erreur, la migration et le cycle archivage/purge. Les 615 contrôles
existants passent également. L'affichage dans la fiche est décrit ci-dessous.


### Lire l'historique dans une fiche commande

La section **Historique des statuts** de `/commandes/ID` affiche les événements
du plus ancien au plus récent, avec l'ancien statut, le nouveau statut, l'auteur
et la date et l'heure UTC. À date identique, l'identifiant d'événement fixe l'ordre.
Les codes sont affichés en français : Brouillon, Validée, Livrée et Annulée.
Les noms sont échappés en HTML ; ce sont les noms actuels des comptes.
Un auteur effacé apparaît comme **Compte supprimé**.

Une commande sans événement affiche une consigne et précise que les changements
antérieurs à l'installation de l'historique ne sont pas disponibles. Chaque fiche
charge uniquement ses propres événements. Les droits sont ceux de la fiche
commande ; une commande absente ou archivée reste inaccessible (404).

La suite `php tests/order-history.php` comporte désormais **28 contrôles**,
avec lecture, ordre stable, séparation des commandes et auteur effacé.
Les **643 contrôles PHP** exécutés et **16 contrôles HTTP** sur base temporaire
passent. Les essais HTTP vérifient deux changements réels, leur rendu, les noms
échappés, l'absence de doublon après nouvel envoi, l'historique vide et les pages
absentes ou archivées. La vérification globale ci-dessous clôt l'étape 4.


## Validation globale du niveau 3, partie 1 (12/12/26)

Les 21 scripts de `tests/` ont réussi sur une copie temporaire avec une base
recréée depuis les scripts : **2 272 contrôles**, plus **50 contrôles HTTP
supplémentaires** du journal et de l’historique. Les 76 fichiers PHP et les deux
scripts JavaScript contrôlés ont une syntaxe valide. Les tests n’ont modifié
aucun fichier ni aucune donnée du projet original.

Le test de performance a utilisé 50 000 clients et 20 000 produits : cas le plus
lent à 39,2 ms, sous l’objectif de 200 ms. Cette mesure dépend de la machine.
Les tests couvrent notamment les jetons expirés ou déjà utilisés, les limites
de demandes, les accès non administrateurs, les changements de statut interdits,
l’absence de doublon et l’annulation d’une opération lorsque sa trace échoue.

Les limites décrites plus haut restent applicables : e-mails simulés, limitation
des demandes par compte, sessions existantes conservées après réinitialisation,
adresses en attente non réservées et modifications SQL directes non journalisées.
La validation porte sur les parcours testés ; le binôme doit encore relire les
explications ensemble avant sa présentation.


## Niveau 3, partie 2 — restauration (étape 1 terminée)

Cette version reprend le niveau 3-1 validé dans un dossier distinct. La première
partie ajoute `DeletionModel::restore()` et le code `restore` du journal. Le parcours
de restauration dans la corbeille est décrit ci-dessous.

La restauration est réservée à l'administrateur, comme la consultation de la
corbeille. Elle ne restaure que l'élément demandé. Restaurer un client ne restaure
pas ses commandes ou ses animaux. Un produit exige une catégorie active ; une
commande exige un client actif, ainsi que des produits et catégories actifs dans
ses lignes. Restaurer d'abord les références signalées. Aucun statut, prix, stock
ou ligne de commande n'est modifié par la restauration.

La restauration et sa trace partagent une transaction : un échec du journal annule
la restauration. Un élément absent ou déjà restauré est refusé sans nouvel événement.
Aucune purge automatique n'est prévue : l'effacement reste une action explicite
de l'administrateur avec les protections existantes sur les références.

Pour reprendre une base du niveau 3-1 dans cette version, faire d'abord une copie
de sauvegarde, puis lancer depuis `flightphp-3-2/` :

```bash
php database/migrate-restoration.php
```

La migration reconstruit uniquement la table du journal pour accepter `restore`,
en conservant ses événements, identifiants et dates. Elle est répétable. Les bases
neuves utilisent directement le nouveau `schema.sql`. Le niveau 3-1 reste intact.

```bash
php tests/restoration.php
```

Résultat : 21 contrôles de restauration et 519 contrôles de régression réussis.
La migration a aussi été exécutée deux fois sur une base temporaire du niveau 3-1.


### Restaurer depuis la corbeille

En tant qu’administrateur, ouvrir **Corbeille**, puis **Restaurer** sur un élément.
La page rappelle les règles et propose **Confirmer la restauration** ou **Annuler**.
Le GET ne modifie rien ; seul le POST avec un jeton CSRF valide effectue l’action.
Les routes `/corbeille/TYPE/ID/restaurer` sont protégées côté serveur : visiteur
redirigé à la connexion, utilisateur et gestionnaire refusés (403).

Après succès, une redirection 303 ramène à la page de corbeille mémorisée avec
un message. La pagination est recalculée si le nombre de pages a diminué. Une
référence archivée produit un message expliquant ce qui doit être restauré d’abord
(409). Un élément absent, déjà restauré ou un type inconnu est refusé (404), sans
nouvelle trace. Le journal administrateur propose l’action **Restauration** dans
son filtre. La suppression définitive garde son parcours distinct.

Test HTTP autonome (dépendances Composer installées, port 8096 libre) :

```bash
php tests/restoration-http.php
```

Le script démarre son serveur avec une base et un journal d’e-mails temporaires,
puis les supprime. Les **31 contrôles HTTP** et les **664 contrôles PHP autonomes**
exécutés passent : accès, CSRF, confirmation, échappement HTML, contexte de retour,
références, conservation des données, trace et absence de doublon.

### Validation finale de l’étape 1 (12/12/26)

Les **23 scripts de tests** du niveau 3-2 passent sur une copie temporaire avec
une base recréée depuis `schema.sql` et `seed.sql`, soit **2 324 contrôles** au total,
dont les 31 contrôles HTTP de restauration. Les régressions des comptes, des
formulaires, du profil, des commandes, du tableau de bord, du journal et des
suppressions passent également. Le test de performance avec 50 000 clients et
20 000 produits respecte son objectif inférieur à 200 ms par page.

La syntaxe des 80 fichiers PHP et des deux scripts JavaScript contrôlés est valide.
Aucun correctif supplémentaire nécessaire ; le dossier du niveau 3-1 reste intact.
La restauration ne déclenche aucune restauration en cascade ni purge automatique.
L’étape suivante du niveau 3-2 concerne les alertes du tableau de bord.


## Alertes du tableau de bord (niveau 3-2, étape 2 — terminée)

Première partie : `AlertModel` calcule les alertes par `COUNT(*)` en SQL.
Le stock bas inclut les produits actifs de 0 à 5 unités, sans les prestations.
Le retard concerne les commandes actives encore validées, créées strictement
plus de sept jours révolus avant l’instant de référence. Les brouillons, livrées
et annulées sont exclus. Il n’existe pas de date de livraison prévue : il s’agit
d’un signal de suivi fondé sur la création. Les constantes sont
`LOW_STOCK_THRESHOLD = 5` et `OVERDUE_DAYS = 7`.

La limite de retard est un instant UTC. Le calcul ne dépend pas de la période
du chiffre d’affaires : une vieille commande doit continuer de déclencher
l’alerte. Le comptage est recalculé depuis les données actuelles, notamment
après archivage, restauration ou livraison.

```bash
php tests/alerts.php
```

Les 15 contrôles couvrent les seuils, la conversion de fuseau, les limites exactes de sept
jours, les dates futures, les statuts et l’archivage/restauration. Les 1 514
contrôles de régression exécutés passent également. L’affichage des alertes
et les liens sont décrits ci-dessous.


### Affichage et listes liées aux alertes

Le tableau de bord réservé aux gestionnaires et administrateurs affiche les deux
compteurs avec texte, icône et critère. Lorsque les deux sont nuls, un message
indique l’absence d’alertes. Les valeurs ne dépendent pas de la période choisie
pour le chiffre d’affaires.

Le stock bas renvoie à `/produits?stock=bas`. L’option **Stock bas (0 à 5)** du
filtre Stock est combinable avec la recherche, la catégorie et le type. Les
prestations restent exclues, même lorsqu’elles sont demandées par un autre filtre.

Le retard renvoie à `/commandes?retard=LIMITE_UTC`. Cette limite exacte, au format
`AAAA-MM-JJ HH:MM:SS`, est celle du calcul du compteur : le passage du temps entre
les deux pages ne décale pas les résultats à la borne de sept jours. La liste
affiche la limite et la case **Commandes en retard** ; décocher puis appliquer
retire ce filtre. Une case activée depuis une liste non filtrée utilise la limite
calculée au chargement de cette liste. Pour actualiser l’instant de référence,
revenir au tableau de bord ou réinitialiser les filtres avant de réactiver la case.

Les filtres existants restent combinables ; pagination et tri conservent le
paramètre. Une limite mal formée est ignorée. Les compteurs et les résultats
utilisent les mêmes seuils. Des modifications de données entre les deux requêtes
peuvent naturellement changer le nombre de résultats.

Vérification : 27 contrôles dédiés, 1 871 contrôles de régression et 30 contrôles
HTTP sur copie temporaire réussis, couvrant les deux pages de résultats, les
droits, les valeurs affichées, les filtres combinés, les limites invalides et
l’absence d’alertes. La validation finale est détaillée ci-dessous.


### Validation finale des alertes (12/12/26)

Les **24 scripts du niveau 3-2** passent sur une copie temporaire avec une base
recréée : **2 351 contrôles réussis**, plus **30 contrôles HTTP supplémentaires**
pour les alertes et les listes liées. Les sorties des tests ne signalent aucun
avertissement PHP. Les 82 fichiers PHP et les deux scripts JavaScript contrôlés
ont une syntaxe valide.

Les essais confirment les seuils, les bornes UTC, les exclusions, la correspondance
entre compteurs et listes, les filtres combinés, la pagination et les droits.
Les tests existants des comptes, formulaires, commandes, journaux et restaurations
passent également. Le test de performance avec 50 000 clients et 20 000 produits
mesure au maximum 35,5 ms pour un objectif de 200 ms par page sur cette machine.
Aucun correctif supplémentaire nécessaire : l’étape 2 est terminée.

Pour démontrer les alertes : préparer un produit actif de stock inférieur ou égal
à 5 et une commande validée créée depuis plus de sept jours sur une base de
démonstration ; ouvrir le tableau de bord avec un gestionnaire ou administrateur,
puis suivre chacun des deux liens. Vérifier les critères affichés et les résultats
des listes. Modifier ensuite le stock ou livrer la commande pour constater la
mise à jour des compteurs après rechargement.


## Préférences de l'utilisateur (niveau 3-2, étape 3 — terminée)

Chaque compte choisit sa **langue** (français ou anglais) et, pour le gestionnaire et
l'administrateur, s'il veut voir les **notifications** (alertes de stock bas et de
commandes en retard sur le tableau de bord). Page : **Profil › Mes préférences**
(`/profil/preferences`).

**Enregistrées côté serveur.** Les choix sont dans la table `user_preferences`
(une ligne par compte : `locale`, `notifications`, `updated_at`), pas dans un cookie.
Ils sont relus dans la base à chaque page : après une déconnexion, on les retrouve
en se connectant depuis n'importe quel navigateur. Un compte qui n'a rien enregistré
a les valeurs par défaut : français, notifications activées. Un visiteur non connecté
voit l'interface en français.

**Notifications.** Décochées, les alertes ne sont ni calculées ni affichées sur le
tableau de bord ; une phrase l'indique, avec un lien pour les réactiver. Le rôle
Utilisateur n'a pas accès au tableau de bord : la case ne lui est pas proposée, et
une valeur envoyée à la main est ignorée par le serveur. Les e-mails de sécurité
(mot de passe oublié, vérification et changement d'adresse) sont toujours envoyés.

**Textes traduits.** Un fichier par langue dans `app/lang/` (`fr.php`, `en.php`),
chacun renvoie un tableau `clé => texte`. Dans une vue : `<?= e(t('nav.orders')) ?>`
affiche « Commandes » ou « Orders ». Une valeur variable s'écrit `:nom` dans le texte :
`t('form.errors_many', ['count' => 3])`. Une clé absente affiche le texte français.
La langue est aussi déclarée dans `<html lang="…">` pour les lecteurs d'écran.
Sont traduits les libellés principaux : menu, en-tête, titres d'onglet, fil d'Ariane,
messages « Succès / Erreur », résumé des erreurs de formulaire, accueil, message de
connexion et page des préférences. Le contenu des listes et des formulaires reste
en français.

Pour ajouter une langue : copier `app/lang/en.php` sous le nouveau code (par exemple
`es.php`), traduire les textes, l'ajouter dans `UserPreferenceModel::LOCALES` et dans
la contrainte `CHECK (locale IN (…))` du schéma. `php tests/langues.php` signale
toute clé oubliée.

**Base existante.** Une base créée avant cette étape n'a pas la table : la créer sans
perdre de données avec

```bash
php database/migrate-preferences.php
```

La migration peut être relancée sans erreur. Une base neuve (`php database/init.php`)
contient déjà la table.

**Tests :**

```bash
php tests/preferences.php        # 20 contrôles : table, modèle, migration
php tests/langues.php            # 95 contrôles : fichiers de langue complets, fonction t()
php tests/preferences-http.php   # 73 contrôles HTTP : page, traduction, notifications, deux navigateurs
```

Les 27 scripts du dossier passent sur une copie neuve (14/12/26). Chaque test a aussi
été relancé après des erreurs ajoutées exprès dans le code (CSRF retiré, langue non
vérifiée, compte pris dans le formulaire, langue gardée en session ou en cookie,
alertes toujours affichées…) : ces erreurs sont toutes détectées.


## Perte de connexion (niveau 3-2, étape 4 — terminée)

**Détection.** Un bandeau en haut de chaque page indique « ⚠ Vous êtes hors ligne » dès
que le navigateur perd le réseau, puis « ✔ Connexion rétablie » quelques secondes quand
il revient (événements `offline` et `online`). Le texte est annoncé par les lecteurs
d'écran et existe en français et en anglais.

**Envoi des formulaires.** Les formulaires `POST` sont envoyés en arrière-plan (`fetch`)
par `public/js/app.js`. Si le serveur répond, tout se passe comme avant (nouvelle page,
erreurs du formulaire, page 403…). S'il ne répond pas (réseau coupé, serveur injoignable),
on reste sur la page au lieu de la page d'erreur du navigateur :

- un message « ✖ L'envoi n'a pas abouti… Votre saisie est toujours là » s'affiche au-dessus
  du formulaire, avec un bouton **Réessayer l'envoi** ;
- quand le réseau revient, le message ajoute « La connexion est revenue : vous pouvez
  réessayer ». Rien n'est renvoyé tout seul : l'utilisateur décide ;
- la saisie est aussi copiée dans l'onglet (`sessionStorage`) : si la page est rechargée,
  elle est remise dans le formulaire avec un message. La copie est effacée dès que le
  serveur a reçu le formulaire, et à la fermeture de l'onglet. Les mots de passe et le
  jeton CSRF ne sont jamais copiés.

Sans JavaScript, les formulaires sont envoyés normalement, comme avant.

Côté serveur (`public/index.php`), une redirection demandée par un envoi en arrière-plan
(en-tête `X-Background-Submit`) renvoie seulement l'adresse de la page suivante
(en-tête `X-Redirect-To`) ; le navigateur l'ouvre ensuite normalement. Sinon `fetch`
suivrait la redirection lui-même et le message « ✔ … » de la page suivante serait perdu.

**Aucun doublon.** Le cas dangereux : le serveur a reçu et enregistré le formulaire, mais
la réponse s'est perdue. L'utilisateur voit « L'envoi n'a pas abouti » et réessaie. Les
formulaires de création (client, produit et maintenant **commande**) contiennent un jeton
à usage unique `form_token` : le serveur note quel élément chaque jeton a créé. Un nouvel
envoi du même formulaire ne crée rien et renvoie vers l'élément déjà créé, avec le
message « Ce formulaire avait déjà été envoyé… ». Ce jeton est gardé dans la copie de la
saisie : même après un rechargement, le serveur reconnaît le premier envoi. Les autres
formulaires (modification, statut, suppression, profil…) ne créent rien : les refaire
donne le même résultat ou un refus clair.

**Test :** `node tests/perte-connexion.mjs` (60 contrôles dans Chrome), voir « Tests ».
Il coupe le réseau, et pour le doublon il laisse la requête arriver au serveur puis coupe
la réponse (domaine `Fetch` du protocole DevTools). Il vérifie que la base contient un seul
client et une seule commande après « Réessayer », y compris après un rechargement de la page.
Les erreurs ajoutées exprès dans le code (pas de jeton pour les commandes, jeton non gardé
après rechargement, renvoi automatique au retour du réseau, mot de passe copié…) sont
toutes détectées.

## Contrôle qualité (niveau 3-2, étape 5)

Quatre tests ajoutés pour le contrôle final (détail dans « Tests ») :

| Point contrôlé | Commande | Résultat |
| --- | --- | --- |
| Aucun secret dans le dépôt | `php tests/secrets.php` | 24 contrôles : aucun fichier sensible suivi ni présent dans l'historique, aucun mot de passe ou clé dans les lignes ajoutées, comptes de démonstration en `example.com` avec mots de passe hachés, aucune messagerie réelle configurée |
| Droits sur chaque route | `php tests/droits-routes.php` | 259 contrôles : les 50 routes (GET et POST) lues dans le routeur, essayées avec 5 profils ; une route ajoutée sans droit attendu fait échouer le test |
| Base recréée de zéro | `php tests/base-neuve.php` | 59 contrôles : `init.php` sur un dossier vide, `integrity_check` et `foreign_key_check`, 12 tables et 14 index, migrations sur une base neuve et sur une base ancienne, `--reset` |
| Téléphone et ordinateur | `node tests/affichage.mjs` | 437 contrôles : pas de défilement horizontal, aucun élément coupé, menu et boutons visibles, zones tactiles de 44 px sur téléphone, aucune erreur JavaScript |

Chaque test a été vérifié en cassant exprès l'application (garde retiré, table oubliée,
tableau trop large…) : toutes les erreurs ajoutées ont été détectées. Le test d'affichage
prend aussi des captures pour la relecture : `CAPTURES=/un/dossier node tests/affichage.mjs`.
Les tests automatiques ne remplacent pas la relecture des parcours par le binôme sur un
vrai téléphone.

### Fonctions non terminées

| Fonction | État | Ce qui manque |
| --- | --- | --- |
| Envoi des e-mails | Simulé | Les messages sont écrits dans `storage/mails.log` (voir « Envoi des e-mails ») ; aucun serveur de messagerie n'est branché. |
| Traduction en anglais | Partielle | Menu, en-tête, titres d'onglet, fil d'Ariane, messages « Succès / Erreur », accueil, message affiché après la connexion et page des préférences sont traduits. Les pages de connexion et d'inscription, les listes, fiches, formulaires et pages d'erreur restent en français. |
| Notifications | Partielle | Le réglage sert seulement à afficher ou masquer les alertes du tableau de bord (gestionnaire et administrateur). Aucune notification par e-mail. |
| Changement de rôle | En ligne de commande seulement | `php bin/change-role.php ID_ADMIN ID_COMPTE ROLE` vérifie les droits et écrit dans le journal (testé par `audit-roles.php`) ; aucune page web ne permet à l'administrateur de le faire depuis le navigateur. |
| Animaux | Lecture seule | Les animaux d'un client sont affichés sur sa fiche ; il n'y a pas de page pour en ajouter, en modifier ou en supprimer (entité volontairement minimale). |
| Perte de connexion | Limitée à l'onglet | La saisie est gardée dans l'onglet (`sessionStorage`) : elle est perdue si l'onglet est fermé. Rien n'est renvoyé automatiquement au retour du réseau (choix volontaire). |
| Sécurité des comptes | Limites connues | Les sessions déjà ouvertes restent valides après une réinitialisation du mot de passe ; la limite des demandes de lien est comptée par compte, pas par adresse réseau ; une adresse e-mail en attente de confirmation n'est pas réservée ; une modification faite directement en SQL n'est pas journalisée. |
