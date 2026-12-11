# Note de recherche – VetCare

Une réponse courte (3 à 5 lignes) par piste de recherche du cahier des charges, avec la source consultée.
Pour chaque source, la section à lire est indiquée entre guillemets.

> Partie 1 (sections 1 à 7) : pistes du niveau 1. Partie 2 (sections 8 et suivantes) : pistes du niveau 2 (tableau de bord, profil, retour utilisateur, design).

---

## 1. Authentification

### Comment stocker un mot de passe en sécurité ?

Un mot de passe ne doit jamais être stocké en clair ni chiffré de façon réversible : on le **hache** avec un algorithme lent et irréversible (bcrypt, Argon2id).
En PHP, `password_hash($mdp, PASSWORD_DEFAULT)` crée ce hachage (bcrypt par défaut, sel inclus) et `password_verify()` le compare à la saisie.
Si la base est volée, les mots de passe restent illisibles. La colonne doit être assez large (255 caractères), car l'algorithme par défaut peut évoluer.

**Sources :**
- OWASP, *Password Storage Cheat Sheet*, sections « Introduction » et « Hashing vs Encryption » : <https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html>
- Documentation PHP, *password_hash*, section « Description » : <https://www.php.net/manual/fr/function.password-hash.php>

### Session ou jeton : quelle différence ?

Avec une **session**, le serveur garde les informations de l'utilisateur et le navigateur ne reçoit qu'un identifiant dans un cookie (à protéger avec `HttpOnly` et `Secure`, et à régénérer après la connexion).
Avec un **jeton** (JWT), les informations sont dans le jeton lui-même, signé par le serveur, et envoyées à chaque requête. Il doit avoir une date d'expiration (`exp`).
VetCare est une application web classique avec des pages rendues par le serveur : nous utilisons donc les **sessions PHP**, plus simples, et révocables à la déconnexion.

**Sources :**
- OWASP, *Session Management Cheat Sheet*, sections « Session ID Content (or Value) », « HttpOnly Attribute » et « Renew the Session ID After Any Privilege Level Change » : <https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html>
- IETF, *RFC 7519 – JSON Web Token*, sections « 1. Introduction » et « 4.1.4 "exp" Claim » : <https://datatracker.ietf.org/doc/html/rfc7519>

---

## 2. Autorisation

### Authentification et autorisation : quelle différence ?

L'**authentification** vérifie **qui** est l'utilisateur (connexion avec e-mail et mot de passe).
L'**autorisation** vérifie **ce qu'il a le droit de faire** une fois connecté (selon son rôle : Utilisateur, Gestionnaire, Administrateur).
Être connecté ne donne donc pas tous les droits : un utilisateur connecté ne peut pas, par exemple, supprimer un client.

**Source :** OWASP, *Authorization Cheat Sheet*, section « Introduction » : <https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html>

### Où vérifier les droits ?

Toujours **côté serveur**, à **chaque requête** : masquer un bouton ne protège rien, car on peut taper l'adresse directement.
Par défaut, l'accès est refusé (« deny by default ») et n'est accordé que si le rôle le permet.
Il faut aussi vérifier la **propriété** des données : changer l'identifiant dans l'adresse (`/commandes/12` → `/commandes/13`) ne doit pas donner accès aux données d'un autre.

**Sources :**
- OWASP, *Authorization Cheat Sheet*, sections « Validate the Permissions on Every Request » et « Deny by Default » : <https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html>
- OWASP Top 10 (2021), *A01 Broken Access Control*, sections « Description » et « How to Prevent » : <https://top10.owasp.org/2021/A01_2021-Broken_Access_Control/index.html>

---

## 3. Navigation

### Que désigne une route ?

Une route associe une **méthode HTTP** (GET, POST…) et un **modèle d'adresse** (ex. `/clients/@id`) à une **fonction** qui produit la réponse.
Avec FlightPHP : `Flight::route('GET /clients/@id', function ($id) { ... });`. La partie `@id` est un paramètre récupéré dans l'adresse.
Chaque écran a ainsi sa propre adresse, que l'on peut partager ou mettre en favori.

**Source :** documentation FlightPHP, *Routing*, sections « Basic Usage », « Method-Specific Routing » et « Named Parameters » : <https://docs.flightphp.com/learn/routing>

### Comment traiter une adresse inexistante ?

Si aucune route ne correspond, le serveur doit répondre avec le code HTTP **404 Not Found**, et pas avec une page blanche ou une erreur technique.
Flight envoie une 404 par défaut. On la personnalise avec `Flight::map('notFound', ...)` pour afficher une page claire avec un lien de retour vers l'accueil.

**Sources :**
- documentation FlightPHP, *Routing*, section « 404 Not Found Handler » : <https://docs.flightphp.com/learn/routing>
- MDN, *404 Not Found* : <https://developer.mozilla.org/fr/docs/Web/HTTP/Status/404>

---

## 4. Liste

### Pagination côté client ou côté serveur ?

Côté **client**, on charge toutes les lignes puis le navigateur les découpe. C'est impossible avec 100 000 lignes (page lente, mémoire saturée).
Côté **serveur**, la requête SQL ne renvoie que la page demandée avec `LIMIT` et `OFFSET`.
Nous choisissons la pagination **côté serveur**. Pour de très grandes tables, un `OFFSET` élevé devient lent : la pagination par clé (« keyset ») est alors une alternative.

**Sources :**
- SQLite, *SELECT*, section « 5. The LIMIT clause » : <https://www.sqlite.org/lang_select.html#the_limit_clause>
- Markus Winand, *Use The Index, Luke – No Offset*, sections d'introduction et « Life Without OFFSET » : <https://use-the-index-luke.com/no-offset>

### Comment trier et filtrer sans tout charger ?

Le tri et les filtres se font **dans la requête SQL** (`WHERE`, `ORDER BY`, `LIMIT`), et pas en PHP ni en JavaScript sur une page déjà chargée. Sinon, le tri ne porterait que sur la page affichée.
On ajoute des **index** sur les colonnes souvent filtrées ou triées, pour éviter que SQLite parcoure toute la table.
Les paramètres (`?tri=nom&page=2`) restent dans l'adresse pour ne pas être perdus au rafraîchissement.

**Source :** SQLite, *Query Planning*, sections « 1.1 Tables Without Indices » et « 2.2 Sorting By Index » : <https://www.sqlite.org/queryplanner.html>

---

## 5. Détail

### En quoi consiste le problème N+1 ?

C'est le fait d'exécuter **1 requête** pour obtenir une liste, puis **1 requête par ligne** pour ses données liées : N+1 requêtes au total.
Exemple : afficher 50 commandes, puis faire une requête par commande pour trouver le nom du client, soit 51 requêtes.
La solution : une seule requête avec une **jointure** (`JOIN customer ON ...`).

**Source :** Markus Winand, *Use The Index, Luke – Nested Loops, ORMs and the N+1 Problem*, sections « Nested Loops » et « Tip » : <https://use-the-index-luke.com/sql/join/nested-loops-join-n1-problem>

### Comment réagir à un identifiant inexistant ?

Si `/clients/9999` ne correspond à aucune ligne (ou à une ligne supprimée), on renvoie une page **404** claire, et pas une erreur PHP ni une page vide.
Dans le code : si la requête ne trouve rien, on appelle `Flight::notFound()`.
Si la ligne existe mais n'appartient pas à l'utilisateur, on refuse l'accès (403), sans afficher les données.

**Sources :**
- MDN, *404 Not Found* : <https://developer.mozilla.org/fr/docs/Web/HTTP/Status/404>
- OWASP Top 10 (2021), *A01 Broken Access Control*, section « Description » : <https://top10.owasp.org/2021/A01_2021-Broken_Access_Control/index.html>

---

## 6. Formulaire

### Où valider les données ?

Aux **deux endroits**. La validation côté **client** (HTML5 `required`, `type="email"`) donne une réponse immédiate : elle est là pour le confort.
La validation côté **serveur** (PHP) est obligatoire, car celle du client peut être contournée : c'est la « dernière ligne de défense ».
Le serveur est donc au moins aussi strict que le client. Il renvoie le formulaire avec la saisie conservée et un message près du champ en erreur.

**Sources :**
- OWASP, *Input Validation Cheat Sheet*, section « Common Pitfalls » : <https://cheatsheetseries.owasp.org/cheatsheets/Input_Validation_Cheat_Sheet.html>
- MDN, *Validation des données de formulaires*, section « Les divers types de validation de formulaire » : <https://developer.mozilla.org/fr/docs/Learn/Forms/Form_validation>

### Comment éviter le double envoi ?

1. Côté navigateur, **désactiver le bouton** « Enregistrer » dès le premier clic.
2. Côté serveur, après un `POST` réussi, **rediriger** vers une page en `GET` (code 303). Si l'utilisateur rafraîchit, le navigateur refait le `GET` et non le `POST`, donc rien n'est créé deux fois.

Un jeton unique par formulaire, vérifié par le serveur, peut compléter ces deux protections.

**Source :** MDN, *303 See Other* : <https://developer.mozilla.org/en-US/docs/Web/HTTP/Status/303>

---

## 7. Suppression

### Suppression logique ou définitive ?

La suppression **logique** remplit une colonne `deleted_at` (date de suppression) au lieu d'effacer la ligne. Les listes ignorent ces lignes, et on peut les restaurer.
La suppression **définitive** (`DELETE`) efface la ligne pour toujours.
Pour VetCare, la suppression normale est logique : l'historique des factures d'un client doit rester consultable. La suppression définitive est réservée à l'administrateur.

**Source :** documentation Laravel, *Eloquent*, sections « Soft Deleting » et « Permanently Deleting Models » (le principe est le même hors Laravel) : <https://laravel.com/docs/eloquent#soft-deleting>

### Que devient une donnée liée ?

C'est la **clé étrangère** qui le décide, avec son action `ON DELETE` : `RESTRICT` (suppression bloquée), `CASCADE` (les lignes liées sont supprimées aussi) ou `SET NULL` (le lien est vidé).
Dans SQLite, il faut activer les clés étrangères avec `PRAGMA foreign_keys = ON;` à chaque connexion.
Pour VetCare : `RESTRICT` entre client et commandes (on ne perd pas de factures), et suppression logique du client pour le cacher sans casser l'historique.

**Source :** SQLite, *SQLite Foreign Key Support*, sections « 2. Enabling Foreign Key Support » et « 4.3 ON DELETE and ON UPDATE Actions » : <https://www.sqlite.org/foreignkeys.html>

---

## 8. Tableau de bord

### Quels indicateurs pour ce métier ?

Un tableau de bord est une vue sur une seule page, lisible d'un coup d'œil, qui aide à **agir vite**. Il ne remplace pas une analyse détaillée.
Pour l'accueil d'une clinique vétérinaire, nous gardons peu de chiffres, chacun lié à une action :
- les **commandes du jour par statut** ;
- le **chiffre d'affaires** de la période (commandes validées et livrées) ;
- les **commandes en attente**, les plus anciennes en premier.

Chaque chiffre est un lien vers la liste des commandes filtrée, pour passer de l'indicateur à l'action. Point laissé ouvert : aucune source consultée ne fixe un nombre maximal d'indicateurs.

**Source :** Nielsen Norman Group, *Dashboards: Making Charts and Graphs Easier to Understand*, sections « Operational Dashboards vs. Analytical Dashboards » et « Conclusion » : <https://www.nngroup.com/articles/dashboards-preattentive/>

### Quel graphique pour quelle donnée ?

Le type de graphique dépend de la question posée : des **barres** pour comparer des valeurs entre elles, une **ligne** pour montrer une tendance continue dans le temps. Les camemberts sont à éviter, car on compare mal la taille des parts.
Un graphique en barres doit **toujours partir de 0**, sinon les différences sont exagérées.
Pour VetCare, nous montrons le chiffre d'affaires **par jour** (ou par mois sur une longue période) en **barres partant de 0**. La question est « combien ce jour-là ? », et les jours sans vente restent visibles. Un tableau des mêmes valeurs est proposé sous le graphique.

**Sources :**
- Nielsen Norman Group, *Choosing Chart Types: Consider Context*, sections « Bar Charts », « Line Charts » et « Chart Types to Avoid » : <https://www.nngroup.com/articles/choosing-chart-types/>
- Financial Times, *Visual Vocabulary*, sections « Magnitude » (« Column ») et « Change over Time » (« Line ») : <https://github.com/Financial-Times/chart-doctor/tree/main/visual-vocabulary>

---

## 9. Profil et paramètres

### Quelles modifications demandent une vérification supplémentaire ?

Les modifications qui permettent de **prendre le contrôle du compte** : le **mot de passe** et l'**adresse e-mail**. Avant de les accepter, on redemande le mot de passe actuel. Ainsi, une personne qui trouve une session restée ouverte ne peut pas voler le compte.
Un changement de nom, lui, ne demande rien de plus. Le **rôle** ne peut pas être changé par l'utilisateur lui-même : seul un administrateur le peut.
Dans VetCare, le changement de mot de passe demande l'ancien mot de passe et un nouveau différent, saisi deux fois. Ensuite, l'identifiant de session est renouvelé (`session_regenerate_id`).
Point laissé ouvert : le changement d'e-mail ne redemande pas encore le mot de passe actuel, alors que la source le recommande.

**Sources :**
- OWASP, *Authentication Cheat Sheet*, sections « Require Re-authentication for Sensitive Features », « Change Password Feature » et « Changing A User's Registered Email Address » : <https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html>
- OWASP, *Session Management Cheat Sheet*, section « Renew the Session ID After Any Privilege Level Change » : <https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html>
