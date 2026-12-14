# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Bolton017 |
| ETU 1 (numéro étudiant du membre 1) | 4172 |
| Membre 2 (user git) | carlos010 |
| ETU 2 (numéro étudiant du membre 2) | 4124 |
| Contexte choisi (gargote, papeterie, autre) | Clinique vétérinaire |
| Nom du projet | VetCare |
| Adresse du dépôt Git | [github.com/rakotomalalacarlos14-art/VetCare-App.git](https://github.com/rakotomalalacarlos14-art/VetCare-App.git) |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** aucun blocage détecté dans les parcours testés : validation du 12/12/26 sur une copie temporaire et une base recréée, avec 21 scripts réussis (2 272 contrôles) et 50 contrôles HTTP supplémentaires. Les limites connues restent documentées : e-mails simulés, demandes limitées par compte et non par IP, temps de réponse des demandes non uniformisé, sessions déjà ouvertes conservées après réinitialisation, adresses en attente non réservées et modifications SQL directes non journalisées. L’historique est conservé lors de l’archivage et retiré lors de la purge de la commande ; la trace de purge reste dans le journal. Le niveau 3-2 reprend les fonctions existantes du niveau 3-1 ; ses compléments restent à réaliser.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 12/12/26 |
| 2 | Alertes du tableau de bord | Terminé | 12/12/26 |
| 3 | Préférences de l'utilisateur | Terminé | 14/12/26 |
| 4 | Gestion de la perte de connexion | Terminé | 14/12/26 |
| 5 | Contrôle qualité final | Terminé | 14/12/26 |
| 6 | Jalon final du niveau 3 et démonstration | Terminé | 14/12/26 |

La corbeille, la purge réservée à l’administrateur et sa journalisation existent déjà
dans le niveau 3-1. La restauration, ses règles sur les données liées et sa
journalisation sont maintenant intégrées et vérifiées dans `flightphp-3-2/`.
Les six étapes sont terminées et la démonstration a été réalisée le 14/12/26.

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 12/12/26 | 4124 |
| Restauration d'un élément | [x] | 12/12/26 | 4124 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 12/12/26 | 4124 |
| Restauration et suppression définitive écrites dans le journal | [x] | 12/12/26 | 4124 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 12/12/26 | 4124 |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Restauration élément par élément, réservée à l’administrateur : restaurer un client
ne restaure pas ses commandes ou animaux. Un produit exige une catégorie active ;
une commande exige un client actif et des produits et catégories actifs pour ses
lignes. Les références doivent être restaurées avant l’élément dépendant, sans
modifier son statut, ses lignes, ses prix ou son stock. Cette règle évite de
réactiver implicitement des éléments archivés volontairement.

Partie 1 : copie du niveau 3-1 dans `flightphp-3-2/`, ajout de la restauration
dans le modèle, du code `restore` dans le journal et d’une migration qui préserve
les événements existants. Restauration et trace utilisent la même transaction.
Vérification : 21 contrôles de restauration et 519 contrôles de régression réussis ;
migration relancée deux fois sur une base temporaire du niveau 3-1.
Le bouton de restauration et les essais HTTP sont réalisés dans la partie suivante.

Partie 2 : lien Restaurer dans la corbeille, page de confirmation et routes GET/POST
réservées à l’administrateur. Le POST exige un jeton CSRF et redirige en 303 vers
la page de corbeille mémorisée. Les erreurs de références sont expliquées ;
les noms sont échappés et une restauration réussie affiche un message de succès.
Le journal permet de filtrer les restaurations.
Vérification : 664 contrôles PHP autonomes et 31 contrôles HTTP sur copie et base
temporaires réussis, dont les accès directs non autorisés, le CSRF, l’absence de
mutation en GET, les références archivées, la conservation du statut et du total,
et l’absence de doublon après nouvel envoi.
Partie 3 : validation finale du 12/12/26 réussie sur une copie temporaire et une
base recréée depuis `schema.sql` et `seed.sql`. Les 23 scripts passent, soit
2 324 contrôles, dont 31 contrôles HTTP du parcours de restauration. Les régressions
des comptes, formulaires, commandes, suppressions, journal et historique passent
aussi. Le test de performance sur 50 000 clients et 20 000 produits respecte son
objectif. Les 80 fichiers PHP et les deux scripts JavaScript ont une syntaxe valide.
Aucun correctif supplémentaire nécessaire. Le niveau 3-1 est resté inchangé.
L’étape 1 est terminée.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Choix retenu : pas de vidage automatique. L’administrateur décide explicitement
quand purger un élément ; les données liées et les historiques demandent de vérifier
les références avant un effacement irréversible. Une politique de durée pourra être
étudiée avec l’enseignant si le projet en a besoin.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 12/12/26 | 4124 |
| Alerte de commandes en retard | [x] | 12/12/26 | 4124 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 12/12/26 | 4124 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 12/12/26 | 4124 |
| Calcul des alertes réalisé côté base de données | [x] | 12/12/26 | 4124 |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : seuil fixe de 5 unités, inclus ; les ruptures (0) sont comprises. Seuls les produits non archivés sont comptés, sans les prestations. Constante `AlertModel::LOW_STOCK_THRESHOLD`.
- Critère d'une commande en retard : commande non archivée, encore validée, créée strictement plus de 7 jours révolus avant l’instant de référence. Les brouillons, livrées et annulées sont exclus. Les bornes sont calculées en UTC, sans dépendre de la période du chiffre d’affaires. Constante `AlertModel::OVERDUE_DAYS`. Le schéma n’a pas de date de livraison prévue : ce critère est une alerte de suivi depuis la création, pas un engagement de livraison dépassé.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT COUNT(*) FROM products
WHERE deleted_at IS NULL
  AND kind = 'produit'
  AND stock <= :threshold;
```

Le paramètre `:threshold` est lié comme entier à la valeur 5.

Partie 1 : modèle `AlertModel` ajouté, avec les comptages SQL des stocks bas et
des commandes en retard et un instant de référence testable.
Vérification : 15 contrôles dédiés réussis, notamment les seuils exacts, les dates
futures, les changements de statut et les effets de l’archivage/restauration ;
1 514 contrôles de régression du tableau de bord, des filtres de commandes et de
la restauration réussis. La syntaxe PHP du modèle est valide.
L’affichage et les liens sont réalisés dans la partie suivante.

Partie 2 : alertes affichées sur le tableau de bord avec texte, icône et seuils,
indépendamment de la période du chiffre d’affaires. Le lien stock bas ouvre
`/produits?stock=bas`. Le lien des retards conserve la limite UTC calculée sur
le tableau de bord dans le paramètre `retard` de `/commandes`. La liste des
commandes affiche cette limite et permet de retirer le filtre en décochant la case.
Les autres filtres, le tri et la pagination conservent ce contexte.
Vérification : 27 contrôles dédiés et 1 871 contrôles de régression réussis, plus
30 contrôles HTTP sur copie temporaire : droits, valeurs affichées, liens,
pagination, filtres combinés, limites invalides et absence d’alertes.
Partie 3 : vérification finale du 12/12/26 réussie sur copie et bases temporaires.
Les 24 scripts du niveau 3-2 passent, soit 2 351 contrôles, auxquels s’ajoutent
30 contrôles HTTP des alertes et de leurs listes. Aucun avertissement PHP relevé
dans les sorties des tests. La syntaxe des 82 fichiers PHP et des deux scripts
JavaScript contrôlés est valide. Les régressions des comptes, commandes,
restaurations, formulaires et journaux passent également. Le cas le plus lent
du test de performance mesure 35,5 ms, sous l’objectif de 200 ms.
Aucun correctif supplémentaire nécessaire ; l’étape 2 est terminée.

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 14/12/26 | 4172 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 14/12/26 | 4172 |
| Activation et désactivation des notifications | [x] | 14/12/26 | 4172 |
| Préférences enregistrées côté serveur | [x] | 14/12/26 | 4172 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 14/12/26 | 4172 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

**Un fichier de langue par langue**, dans `app/lang/` : `fr.php` et `en.php`. Chaque fichier renvoie un tableau PHP `clé => texte`, par exemple `'nav.orders' => 'Commandes'` et `'nav.orders' => 'Orders'`. Les vues n'écrivent plus le texte mais la clé, avec la fonction `t()` : `<?= e(t('nav.orders')) ?>`. Une valeur variable s'écrit `:nom` dans le texte (`'✖ :count champs à corriger'`).

Pourquoi :
- les textes sont séparés du code : traduire ne demande pas de toucher aux vues, et ajouter une langue revient à copier un fichier et le traduire ;
- un tableau PHP ne demande aucune bibliothèque ni extension en plus (gettext demande des fichiers compilés et une extension du serveur) ;
- les deux fichiers peuvent être comparés automatiquement : `tests/langues.php` vérifie que chaque clé existe dans les deux langues, qu'aucun texte n'est vide et que les valeurs `:nom` sont les mêmes ;
- une clé oubliée n'affiche pas une page cassée : on retombe sur le texte français.

**Autres choix :**
- **table `user_preferences`** : une ligne par compte (langue, notifications, date de mise à jour), supprimée avec le compte. La base refuse une langue autre que `fr` ou `en`, et une valeur de notification autre que 0 ou 1. Sans ligne, le compte a les valeurs par défaut : français et notifications activées. Une migration (`php database/migrate-preferences.php`) ajoute la table aux bases déjà créées ;
- **enregistrées côté serveur, pas dans un cookie** : la page « Mes préférences » (`/profil/preferences`, lien depuis le profil) enregistre les choix dans la base, et chaque page les relit. C'est ce qui permet de les retrouver depuis un autre navigateur. Le compte modifié est toujours celui de la session ;
- **libellés traduits** : menu, en-tête, titres d'onglet, fil d'Ariane, messages « Succès / Erreur », résumé des erreurs de formulaire, accueil, message de connexion et page des préférences. La langue est aussi déclarée dans `<html lang="…">` pour les lecteurs d'écran. Le contenu des listes et des formulaires reste en français. Un visiteur non connecté voit le français ;
- **notifications** = les alertes du tableau de bord (stock bas, commandes en retard). Décochées, elles ne sont ni calculées ni affichées, et une phrase avec un lien permet de les réactiver. Le tableau de bord est réservé au gestionnaire et à l'administrateur : le rôle Utilisateur ne voit pas la case, et une valeur envoyée à la main est ignorée. Les e-mails de sécurité (mot de passe oublié, vérification et changement d'adresse) sont toujours envoyés.

**Tests :** `tests/preferences.php` (20 contrôles : table, modèle, migration), `tests/langues.php` (95 contrôles : fichiers de langue) et `tests/preferences-http.php` (73 contrôles HTTP sur une base temporaire). Ce dernier suit le scénario du cahier : un navigateur choisit l'anglais sans notifications puis se déconnecte, un deuxième navigateur sans aucun cookie se connecte au même compte et retrouve tout ; dans l'autre sens aussi. Il vérifie aussi qu'aucun cookie de préférence n'est envoyé. Des erreurs ajoutées exprès dans le code ont été relancées (CSRF retiré, langue non vérifiée, compte pris dans le formulaire, langue gardée en session ou en cookie, alertes toujours affichées, case montrée à tous les rôles…) : toutes ont été détectées, sauf une protection en double (message de confirmation forcé dans la nouvelle langue, déjà garanti par la relecture en base). Les 27 scripts du dossier passent sur une copie neuve. Le test `audit-actions.php` a reçu 3 lignes (une fausse fonction `t()`), car la connexion traduit maintenant son message.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 14/12/26 | 4172 |
| Saisie du formulaire conservée après l'échec | [x] | 14/12/26 | 4172 |
| Bouton pour réessayer | [x] | 14/12/26 | 4172 |
| Détection de l'état en ligne ou hors ligne | [x] | 14/12/26 | 4172 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 14/12/26 | 4172 |

**Ce qui a été fait :**
- **détection** : bandeau « ⚠ Vous êtes hors ligne » dès que le navigateur perd le réseau (événement `offline`), puis « ✔ Connexion rétablie » quelques secondes au retour (`online`). Texte et icône, annoncé par les lecteurs d'écran (`role="status"`), en français et en anglais ;
- **message clair** : les formulaires `POST` sont envoyés en arrière-plan (`fetch`). Sans réponse, on reste sur la page au lieu de la page d'erreur du navigateur, et le message « ✖ L'envoi n'a pas abouti : le serveur ne répond pas… Votre saisie est toujours là » s'affiche au-dessus du formulaire (`role="alert"`, focus placé dessus). Si le serveur répond, tout se passe comme avant. Pour ne pas perdre le message « ✔ … » de la page suivante, le serveur renvoie l'adresse de cette page au lieu de faire la redirection lui-même (en-tête `X-Redirect-To`) ;
- **saisie conservée** : la page n'est pas quittée ; la saisie est aussi copiée dans l'onglet (`sessionStorage`) et remise si la page est rechargée, lignes de commande comprises. La copie est effacée dès que le serveur a reçu le formulaire et à la fermeture de l'onglet. Les mots de passe et le jeton CSRF ne sont jamais copiés ;
- **réessayer** : bouton « Réessayer l'envoi » dans le message. Il affiche « Nouvel essai… » et ne peut pas être recliqué pendant l'essai. Quand le réseau revient, le message ajoute « La connexion est revenue : vous pouvez réessayer » ; rien n'est renvoyé tout seul, l'utilisateur décide ;
- **aucun doublon** : la création de commande a reçu le jeton à usage unique `form_token` déjà utilisé pour les clients et les produits (niveau 2). Ce jeton est gardé dans la copie de la saisie, pour que le serveur reconnaisse encore le premier envoi après un rechargement. Les autres formulaires (modification, statut, suppression, profil, inscription) ne peuvent pas créer de doublon : les refaire donne le même résultat ou un refus clair.

Sans JavaScript, les formulaires sont envoyés normalement, comme avant.

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Test automatique dans un vrai navigateur : `node tests/perte-connexion.mjs`. Le script crée une base temporaire, lance son propre serveur et un Chrome sans fenêtre, qu'il pilote par le protocole des outils de développement (DevTools) :
- **coupure du réseau** (`Network.emulateNetworkConditions`, l'équivalent de « Hors connexion » dans l'onglet Réseau) : bandeau affiché puis « Connexion rétablie » ; clic sur « Enregistrer » sans réseau → on reste sur le formulaire, message clair, bouton de nouveau cliquable, aucun client créé dans la base ; page rechargée → saisie remise (client, profil sans les mots de passe, commande à deux lignes) ; « Réessayer » sans réseau → message de nouveau, rien créé ; réseau revenu → rien n'est renvoyé tout seul ; clic sur « Réessayer » → un seul client créé ;
- **réponse perdue** (`Fetch.failRequest`) : la requête arrive au serveur, qui enregistre, puis la réponse est coupée avant d'arriver au navigateur. Pour un client (« Réessayer ») et pour une commande (page rechargée puis « Enregistrer »), la base contient **un seul** exemplaire, et l'on arrive sur l'élément déjà créé avec le message « Ce formulaire avait déjà été envoyé… ».

Résultat : **60 contrôles réussis**. Des erreurs ont été ajoutées exprès dans le code puis le test relancé (envoi normal au lieu de l'arrière-plan, bouton laissé bloqué, messages empilés, renvoi automatique au retour du réseau, mot de passe copié, pas de jeton pour les commandes, jeton non gardé après rechargement…) : toutes ont été détectées. Les 27 scripts PHP passent toujours. Le même essai peut être fait à la main dans Chrome (F12 › Réseau › Hors connexion) : c'est l'étape 12 de la démonstration du README.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Quand la connexion coupe, le navigateur ne sait pas si le serveur a reçu le formulaire : il a pu l'enregistrer, et seule la réponse s'est perdue.
Réessayer renvoie alors le même formulaire, et le serveur crée un deuxième exemplaire.
Pour l'éviter, chaque formulaire de création porte un jeton à usage unique : le serveur note ce qu'il a créé avec ce jeton, et un deuxième envoi renvoie vers l'élément existant au lieu d'en créer un autre.

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [x] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [x] (Optionnel) Tests automatisés sur les parcours critiques

**Ce qui a été vérifié (14/12/26, 4172) :**
- **secrets** : `php tests/secrets.php` (24 contrôles). Aucun fichier sensible (`.env`, base SQLite, `mails.log`, clés) n'est suivi par Git ni présent dans l'historique ; aucune ligne ajoutée dans l'historique ne contient de mot de passe, de clé ou d'identifiant de messagerie ; les comptes de démonstration ont des adresses `example.com` et des mots de passe hachés ; aucune messagerie réelle n'est configurée ;
- **droits** : `php tests/droits-routes.php` (259 contrôles). Les 50 routes sont lues directement dans le routeur, puis essayées avec 5 profils : visiteur, compte non vérifié, utilisateur, gestionnaire, administrateur. Les envois `POST` portent un vrai jeton CSRF, pour qu'un refus vienne bien des droits. Une route ajoutée sans droit attendu fait échouer le test ;
- **base recréée** : `php tests/base-neuve.php` (59 contrôles). `init.php` sur un dossier vide, `integrity_check` et `foreign_key_check` sans erreur, 12 tables et 14 index présents ; les migrations relancées sur une base neuve et sur une base ancienne (sans le journal, l'historique et les préférences) donnent exactement la même structure ; `--reset` remet les données de démonstration ;
- **téléphone et ordinateur** : `node tests/affichage.mjs` (437 contrôles) ouvre 29 pages dans Chrome, à 375 px et 1280 px, avec chaque rôle : pas de défilement horizontal, aucun élément coupé, menu et boutons visibles, zones tactiles de 44 px sur téléphone. Ce test ne remplace pas la relecture par le binôme, faite ensuite (voir ci-dessous). Des captures peuvent être prises avec `CAPTURES=/un/dossier node tests/affichage.mjs` ;
- **relecture par le binôme** (14/12/26, 4172 et 4124) : les parcours principaux refaits sur téléphone et sur ordinateur (inscription et vérification de l'adresse, mot de passe oublié, client puis commande et changement de statut, suppression, corbeille, restauration et journal, tableau de bord et alerte, langue anglaise après reconnexion, réseau coupé puis « Réessayer »). Tout fonctionne. Remarques : sur téléphone, les tableaux larges (lignes de commande, historique, journal) doivent être glissés pour voir les dernières colonnes, et les dates de ces tableaux se coupent sur trois lignes ; en anglais, la page des clients reste en partie en français ;
- **liste des fonctions non terminées** : section « Contrôle qualité » du `README` ;
- **tests automatisés** : `bash tests/tout.sh` lance les 32 tests (30 scripts PHP et 2 dans Chrome) sur une base temporaire : 32 réussis, 0 échec. Chaque nouveau test a été vérifié en cassant exprès l'application : toutes les erreurs ajoutées ont été détectées. En chemin, `perf_listes.php` se terminait comme réussi alors qu'il ne trouvait pas de base : corrigé.

**Faiblesses connues du projet, expliquées honnêtement :**
- les e-mails ne partent pas vraiment : ils sont écrits dans `storage/mails.log` ;
- la traduction anglaise ne couvre que les libellés principaux (menu, accueil, messages, préférences) : les listes, fiches, formulaires, pages de connexion et pages d'erreur restent en français ;
- les notifications servent seulement à masquer les alertes du tableau de bord ;
- le changement de rôle se fait seulement en ligne de commande (`php bin/change-role.php`, avec sa trace dans le journal) : aucune page web ne le permet ;
- les animaux sont seulement affichés sur la fiche du client : pas de page pour les ajouter ou les modifier ;
- après une perte de connexion, la saisie gardée est perdue si l'onglet est fermé ;
- les sessions déjà ouvertes restent valides après une réinitialisation du mot de passe, et la limite des demandes de lien est comptée par compte, pas par adresse réseau ;
- les tests automatiques vérifient l'affichage à deux largeurs dans Chrome seulement, pas sur d'autres navigateurs ni sur un vrai téléphone.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Note de recherche complète, sources incluses

**Ce qui a été vérifié (14/12/26, 4172) :**
- **dépôt** : aucun fichier sensible ou temporaire suivi par Git (base SQLite, `mails.log`, `vendor/`, fichiers de configuration locale) ; le travail a été fait sur des branches puis fusionné dans `dev` (pull requests pour 4124, fusions sans commit de fusion pour 4172 ; seul le commit qui coche la relecture de l'étape 5 a été fait directement sur `dev`) ; `main` n'a pas été touché. Les messages de commit suivent deux styles lisibles (`feat:` / `test:` / `docs:` pour 4172, phrases à l'infinitif pour 4124) ; l'historique n'a pas été réécrit. `bash tests/tout.sh` : 32 tests réussis ;
- **README** : suivi à la lettre sur une copie neuve du dépôt (`composer install`, `php database/init.php`, `php -S localhost:8000 -t public`, connexion avec les trois comptes de démonstration, `php bin/change-role.php`) : tout fonctionne. Complété avec les fichiers du niveau 3 qui manquaient dans « Organisation des fichiers » ; le guide de démonstration couvre maintenant les 8 points du scénario ci-dessous (étapes 1 à 14) ; l'étape 2, qui ne pouvait pas montrer l'erreur du serveur (le navigateur bloquait l'e-mail sans @ avant), a été corrigée ;
- **`schema.sql` et `seed.sql`** : chaque table et chaque colonne est utilisée par le code, et `tests/base-neuve.php` recrée la base sans erreur. Les données de démonstration suffisent pour le scénario (commande en brouillon, produit en rupture). La description du modèle `database/modele.md` a été complétée avec les 5 tables du niveau 3 ; l'image `modele_dessin/MCD.png` montre seulement le cœur du modèle (niveau 2) ;
- **note de recherche** : `docs/note-de-recherche.md`, partie 3 (sections 12 à 16) : sécurité du mot de passe oublié et de la vérification d'adresse, journal, restauration, langues, perte de connexion et doublons. Chaque source a été ouverte pour vérifier la section citée (OWASP, Laravel, W3C, MDN, RFC 9110).

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [x] Simuler une perte de connexion pendant un envoi de formulaire

Démonstration faite le 14/12/26 par 4172 et 4124, avec le guide du `README` (section « Démonstration », étapes 1 à 14, base remise à zéro), sans erreur. Le guide a ensuite été rejoué en entier dans Chrome, dans l'ordre (291 contrôles réussis) : seul le texte attendu de l'étape 14 a été précisé (le journal montre 4 actions, car l'essai avec l'ancienne adresse à l'étape 9 ajoute une connexion échouée).

**Adresse du dernier commit :** [6efd0dd — test: contrôle qualité, une commande pour lancer tous les tests](https://github.com/rakotomalalacarlos14-art/VetCare-App/commit/6efd0dd9d8b36bc8fc07e4f26eb4af0faf5fa47a)

C'est le dernier commit qui modifie le code du niveau 3-2 (application, base, tests). Les
commits suivants ne changent que la documentation (README, modèle de données, note de
recherche, ce fichier). Le lien fonctionne une fois `dev` poussé sur GitHub ; il sera à
remplacer par le dernier commit de `dev` après la démonstration, si le binôme modifie encore le code.

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | ChatGPT Codex | Écrire la restauration depuis la corbeille : copie du niveau 3-1 dans `flightphp-3-2`, restauration dans le modèle, code `restore` dans le journal avec sa migration, lien « Restaurer » et page de confirmation, scripts de test | Scripts `tests/restoration.php` (21 contrôles) et `tests/restoration-http.php` (31 contrôles HTTP : accès directs non autorisés, CSRF, aucune modification en GET, références archivées, statut et total conservés, pas de doublon après un nouvel envoi) ; migration relancée deux fois sur une base temporaire du niveau 3-1 ; 23 scripts réussis sur une copie neuve | Restauration élément par élément, réservée à l'administrateur : restaurer un client ne restaure pas ses commandes ; les éléments liés (client, catégorie, produits) doivent être actifs avant ; restauration et trace dans la même transaction ; pas de vidage automatique de la corbeille |
| 2 | ChatGPT Codex | Écrire les alertes du tableau de bord : comptage SQL du stock bas et des commandes en retard, affichage avec texte et icône, liens vers les listes filtrées, scripts de test | Script `tests/alerts.php` (27 contrôles : seuils exacts, dates futures, changements de statut, archivage et restauration) ; 30 contrôles HTTP sur une copie temporaire (droits, liens, pagination, filtres combinés, limites invalides, absence d'alertes) ; 24 scripts réussis sur une copie neuve | Seuil fixe de 5 unités, ruptures comprises, prestations exclues ; retard = commande encore validée plus de 7 jours après sa création, car le schéma n'a pas de date de livraison prévue ; le lien des retards garde la limite UTC calculée sur le tableau de bord, pour que la liste montre les mêmes commandes |
| 3 | Claude (Claude Code) | Écrire les préférences de l'utilisateur : table et migration, page « Mes préférences », fichiers de langue et fonction `t()`, notifications du tableau de bord, scripts de test | Scripts `tests/preferences.php`, `tests/langues.php` et `tests/preferences-http.php` (scénario des deux navigateurs) ; erreurs ajoutées exprès dans le code, toutes détectées sauf une protection en double ; page regardée dans Chrome en français et en anglais | Notifications réservées au gestionnaire et à l'administrateur, car le rôle Utilisateur n'a pas de tableau de bord ; boutons de la page corrigés après capture d'écran (classe `inline` existante) ; message de connexion traduit après avoir vu qu'il restait en français ; test `audit-actions.php` de 4124 adapté ; restes du niveau 3-1 corrigés dans le README |
| 4 | Claude (Claude Code) | Écrire la gestion de la perte de connexion : bandeau en ligne / hors ligne, envoi des formulaires en arrière-plan avec message d'échec, saisie gardée, bouton « Réessayer l'envoi », protection contre les doublons, test dans Chrome | Script `tests/perte-connexion.mjs` (60 contrôles dans Chrome : réseau coupé, puis réponse perdue après l'enregistrement) ; erreurs ajoutées exprès, toutes détectées ; captures d'écran du bandeau et des messages | Messages « ✔ … » perdus avec `fetch` repérés : le serveur renvoie l'adresse au lieu de rediriger ; ancien message retiré trop tôt pendant le nouvel essai, corrigé ; pas de renvoi automatique au retour du réseau (l'utilisateur décide) ; création de commande sans protection contre le doublon trouvée et corrigée ; un contrôle du test visait le mauvais jeton CSRF (celui du bouton Déconnexion), vérifié avec `curl` puis corrigé ; un essai d'erreur volontaire qui ne s'était pas appliqué, refait |
| 5 | Claude (Claude Code) | Écrire les tests du contrôle qualité : secrets dans le dépôt et l'historique, droits de chaque route avec 5 profils, base recréée de zéro, affichage sur téléphone et ordinateur, commande qui lance tous les tests ; liste des fonctions non terminées dans le README | Chaque test vérifié en cassant exprès l'application (garde retiré, journal ouvert au gestionnaire, table ou index oublié, colonne ajoutée par une migration, tableau trop large, boutons trop petits…) après avoir vérifié que la cassure était bien appliquée : toutes détectées ; 32 tests réussis avec `tests/tout.sh` ; captures sur téléphone regardées | Redirections normales (connexion ratée, déconnexion, suppression d'un client) d'abord prises pour des refus : le test reconnaît maintenant le message du garde ; une migration qui ne fait rien sur une base à jour laissait passer une erreur : cas « base ancienne » ajouté ; `perf_listes.php` réussissait sans base, corrigé ; dans la liste des fonctions non terminées, l'anti-doublon retiré (il existait déjà) et le changement de rôle sans page ajouté, après relecture du code |
| 6 | Claude (Claude Code) | Préparer le jalon final : vérifier le README sur une copie neuve, compléter la description du modèle de données, écrire la partie 3 de la note de recherche, compléter le guide de démonstration avec les 8 points du scénario | README suivi à la lettre sur un clone neuf ; modèle comparé colonne par colonne à la vraie base (12 tables identiques) ; chaque source de la note ouverte et sa section vérifiée ; chaque affirmation sur VetCare vérifiée dans le code ; étapes du guide rejouées dans Chrome (115 contrôles) ; 32 tests réussis | Erreur de l'étape 5 corrigée : le changement de rôle existe en ligne de commande (`bin/change-role.php`) ; la note n'attribue aux sources que ce qu'elles disent (l'OWASP ne parle pas de hachage des jetons ni de durée, le W3C ne cite pas les lecteurs d'écran) ; étape 2 du guide corrigée après avoir vu que le navigateur bloquait l'erreur prévue ; deux messages attendus faux dans le guide corrigés après l'essai ; pas de commande en retard ajoutée aux données, pour ne pas casser 27 tests |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Lors du contrôle qualité, la liste proposée indiquait que la protection contre les doublons manquait. La relecture du code a montré qu'elle existait déjà : nous avons retiré ce point de la liste et vérifié le comportement avec les tests de perte de connexion.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Une transaction regroupe plusieurs opérations en base : pour une restauration, la modification de l'élément et son inscription dans le journal doivent réussir ensemble. Si une opération échoue, on annule l'ensemble pour éviter une restauration sans trace correspondante.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 12/12/2026 | Environ 3 h | 4124 : prérequis du niveau 3-2 ; copie du niveau 3-1 dans `flightphp-3-2` ; restauration depuis la corbeille (étape 1) ; alertes du tableau de bord (étape 2) ; migrations, tests et README | Préférences (étape 3), perte de connexion (étape 4), contrôle qualité (étape 5), jalon final (étape 6) | aucun |
| 14/12/2026 | 3 h 30 | 4172 : vérification des étapes 3 et 4 du niveau 3-1 (tests sur copie neuve, compléments du suivi) ; préférences de l'utilisateur (étape 3) : table, page, langues française et anglaise, notifications, tests ; perte de connexion (étape 4) : bandeau, message, saisie gardée, Réessayer, aucun doublon, test dans Chrome ; README du niveau 3-2 | Contrôle qualité (étape 5), jalon final (étape 6) | aucun |
| 14/12/2026 | 2 h | 4172 : contrôle qualité (étape 5) : tests des secrets, des droits de chaque route, de la base recréée de zéro et de l'affichage sur téléphone et ordinateur ; commande `tests/tout.sh` ; liste des fonctions non terminées et section contrôle qualité du README | Jalon final (étape 6) | aucun |
| 14/12/2026 | Environ 45 min | 4172 : jalon final (étape 6) : README vérifié sur une copie neuve et complété, modèle de données complété, note de recherche partie 3 avec sources vérifiées, guide de démonstration des 8 points du scénario | Démonstration du scénario par le binôme ; sections de fin (exemple d'IA fausse, notion comprise, répartition, bilan) | aucun |
| 14/12/2026 | 1 h | 4172 et 4124 : démonstration du scénario du niveau 3 avec le guide du README (étapes 1 à 14, les 8 points du scénario), sans erreur | Sections de fin (exemple d'IA fausse, notion comprise, répartition, bilan) | aucun |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1 — 4172) | Préférences et langues, gestion de la perte de connexion, contrôle qualité, documentation et préparation de la démonstration |
| Membre 2 (ETU 2 — 4124) | Prérequis, restauration et corbeille, alertes du tableau de bord, migrations, tests et documentation associés |

---

## Bilan final du projet

**Points réussis :** restauration et alertes, préférences, gestion des interruptions de connexion et contrôle des accès ; démonstration du scénario réalisée par le binôme et suite de 32 tests réussie.

**Difficultés principales du projet :** gérer les références entre éléments restaurés, éviter les doublons après une réponse perdue, vérifier les droits et maintenir une base et des tests cohérents avec les migrations.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** les routes relient une requête à un traitement ; les données des formulaires doivent être validées et protégées par un jeton CSRF ; les accès à la base doivent respecter les droits, les références et les transactions.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** au niveau 3, les demandes sont accompagnées de règles précises et les propositions sont relues, testées et corrigées ; les usages et les vérifications sont documentés dans le tableau ci-dessus.

**Points à reprendre avec l'enseignant :** discuter d'une éventuelle durée de conservation dans la corbeille et des limites connues de la gestion des comptes, notamment les e-mails simulés et la limitation des demandes par compte plutôt que par adresse IP.
