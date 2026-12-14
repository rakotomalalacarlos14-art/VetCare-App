# Note de recherche – VetCare

Une réponse courte (3 à 5 lignes) par piste de recherche du cahier des charges, avec la source consultée.
Pour chaque source, la section à lire est indiquée entre guillemets.

> Partie 1 (sections 1 à 7) : pistes du niveau 1. Partie 2 (sections 8 à 11) : pistes du niveau 2 (tableau de bord, profil, retour utilisateur, design). Partie 3 (sections 12 à 16) : pistes du niveau 3 (sécurité du compte, journal, restauration, langues, perte de connexion).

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
Au niveau 2, le changement d'e-mail ne redemandait pas le mot de passe actuel. C'est corrigé au niveau 3-1 (`flightphp-3-1`) : il faut retaper son mot de passe, et la nouvelle adresse n'est enregistrée qu'après un clic sur le lien qui lui est envoyé.

**Sources :**
- OWASP, *Authentication Cheat Sheet*, sections « Require Re-authentication for Sensitive Features », « Change Password Feature » et « Changing A User's Registered Email Address » : <https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html>
- OWASP, *Session Management Cheat Sheet*, section « Renew the Session ID After Any Privilege Level Change » : <https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html>

---

## 10. Retour utilisateur

### Quels états prévoir pour chaque écran ?

L'utilisateur doit toujours savoir ce que fait l'application. Pour chaque écran, on prévoit au moins cinq états :
- **normal** ;
- **chargement**, si l'action prend du temps ;
- **vide** ;
- **succès** après une action ;
- **erreur**.

Un état vide ne doit pas être une page blanche : il dit pourquoi c'est vide et propose l'action suivante.
Dans VetCare, les cinq états sont prévus :
- les boutons affichent « Enregistrement… » pendant l'envoi, et la liste devient plus pâle pendant la recherche ;
- une liste vide distingue « Aucun client pour le moment » (avec le bouton « Nouveau client ») et « Aucun client trouvé » quand des filtres sont actifs ;
- un message vert confirme le succès, et le formulaire en erreur montre un résumé des erreurs.

**Sources :**
- Nielsen Norman Group, *Visibility of System Status*, sections « Appropriate Feedback » et « Communication Creates Trust » : <https://www.nngroup.com/articles/visibility-system-status/>
- Nielsen Norman Group, *Designing Empty States in Complex Applications: 3 Guidelines*, sections « Use Empty States to Communicate System Status » et « Use Empty States to Provide Direct Pathways for Key Tasks » : <https://www.nngroup.com/articles/empty-state-interface-design/>

### Comment présenter une erreur sans détail technique ?

Le message dit **ce qui s'est passé** et **comment s'en sortir**, avec des mots simples, près de l'endroit concerné. On évite les codes d'erreur, et une phrase vague comme « Une erreur est survenue » ne suffit pas seule.
Le détail technique (message PHP, requête SQL) est **écrit dans le journal du serveur**, jamais affiché : il aiderait un attaquant et n'aide pas l'utilisateur.
Dans VetCare, le mode débogage est coupé (`display_errors` à 0, `flight.debug` à false). Toute panne est enregistrée avec `error_log()` et l'utilisateur voit une page 500 simple : « L'action n'a pas pu être terminée. Réessayez dans quelques instants. » Les erreurs de saisie s'affichent sous le champ concerné.

**Sources :**
- Nielsen Norman Group, *Error-Message Guidelines*, sections « Visibility Guidelines » et « Communication Guidelines » : <https://www.nngroup.com/articles/error-message-guidelines/>
- OWASP, *Error Handling Cheat Sheet*, sections « Context » et « Objective » : <https://cheatsheetseries.owasp.org/cheatsheets/Error_Handling_Cheat_Sheet.html>

---

## 11. Design d'interface

### Que désigne un persona ? Que désigne un parcours utilisateur ?

Un **persona** est la description d'un utilisateur type. Il est fictif mais réaliste : nom, métier, objectifs, difficultés. Il sert à se demander « est-ce que ça lui convient ? ». Il doit reposer sur une vraie recherche auprès des utilisateurs.
Un **parcours utilisateur** (*journey map*) décrit les étapes que suit une personne pour atteindre un but, avec ce qu'elle fait et ressent à chaque étape.
Pour VetCare, notre utilisateur type est l'**employé d'accueil**, qui enregistre les ventes entre deux clients. Son parcours principal est « prendre une commande » : choisir le client, ajouter les lignes, enregistrer, puis valider.
Point laissé ouvert : ce persona est une **hypothèse**. Nous ne l'avons pas construit à partir d'entretiens avec une vraie clinique.

**Sources :**
- Nielsen Norman Group, *Personas Make Users Memorable*, sections « Definition of a Persona » et « Creating Personas » : <https://www.nngroup.com/articles/persona/>
- Nielsen Norman Group, *Journey Mapping 101*, sections « Definition: Journey Map » et « Key Components of a Journey Map » : <https://www.nngroup.com/articles/journey-mapping-101/>

### Comment organiser un menu ? Que montre un tri par cartes ?

Un bon menu est **toujours visible**, à l'endroit attendu (en haut), avec peu d'entrées et des **mots familiers** pour l'utilisateur. On évite les menus à plusieurs niveaux, et on montre où l'on se trouve.
Le **tri par cartes** consiste à donner aux utilisateurs des cartes (une par page ou fonction) et à leur demander de les regrouper et de nommer les groupes. Il montre **comment ils classent naturellement** l'information.
VetCare a un menu à un seul niveau, avec les mots du métier : Clients, Produits, Commandes. Il n'affiche que les entrées permises par le rôle (Tableau de bord pour le gestionnaire, Corbeille pour l'administrateur). Le fil d'Ariane indique où l'on se trouve.
Points laissés ouverts : nous n'avons pas fait de tri par cartes, et le menu ne met pas en évidence la page en cours.

**Sources :**
- Nielsen Norman Group, *Menu-Design Checklist: 17 UX Guidelines*, sections « Make Navigation Visible » et « Communicate the Current Location » : <https://www.nngroup.com/articles/menu-design/>
- Nielsen Norman Group, *Card Sorting: Uncover Users' Mental Models*, section « Definition of Card Sorting » : <https://www.nngroup.com/articles/card-sorting-definition/>

### Que contient une charte graphique ?

Une charte graphique fixe les règles de l'identité visuelle, pour que tous les écrans se ressemblent. Elle contient :
- le **logo** et ses règles d'usage ;
- les **couleurs**, avec leurs codes ;
- les **polices** ;
- les éléments graphiques (icônes, images).

Pour une application, on y ajoute souvent les composants et le ton des messages.
La charte de VetCare tient sur une page (`docs/charte.md`). Elle contient :
- le logo (une patte avec une croix) ;
- la couleur principale verte `#1b6b5a` et la couleur d'accent rouge `#b42318`, réservée aux actions de suppression ;
- la police du système ;
- trois niveaux de boutons ;
- le ton des messages, avec des exemples « À écrire / À éviter ».

**Source :** Wikipédia, *Charte graphique*, sections « But et intérêts de la charte graphique » et « Exemple de contenu d'une charte graphique papier » : <https://fr.wikipedia.org/wiki/Charte_graphique>

### Grille, échelle d'espacement, hiérarchie typographique : quelles pratiques courantes ?

**Espacement :** on utilise une petite série de valeurs, toutes multiples d'une unité de base (souvent 8 px, avec 4 px pour les petits écarts), au lieu de valeurs choisies au hasard.
**Hiérarchie :** on la crée par la taille, le contraste et le regroupement, avec **peu de tailles** de texte (environ trois). Le texte courant fait de 14 à 16 px.
**Grille :** une largeur de contenu limitée, et une seule colonne sur téléphone.
VetCare utilise :
- un contenu de 960 px au maximum, sur une seule colonne en dessous de 600 px ;
- un texte courant de 16 px, avec une hauteur de ligne de 1,5 ;
- des espacements presque tous multiples de 4 px (0,25 rem).

Point laissé ouvert : nous utilisons plus de trois tailles de texte (de 0,8 à 2,25 rem) et quelques espacements hors échelle (0,4 et 0,6 rem). Les réduire rendrait l'ensemble plus régulier.

**Sources :**
- U.S. Web Design System, *Spacing units*, section « Spacing unit tokens » : <https://designsystem.digital.gov/design-tokens/spacing-units/>
- Nielsen Norman Group, *Visual Hierarchy in UX: Definition*, sections « Scale » et « Grouping: Proximity and Common Regions » : <https://www.nngroup.com/articles/visual-hierarchy-ux-definition/>

### Quel contraste minimal recommandé ? Quelle taille pour une zone tactile ?

**Contraste du texte :** au moins **4,5:1**, et 3:1 pour le grand texte (18 points, ou 14 points en gras). Les éléments qui ne sont pas du texte (bordure d'un champ, contour de focus, barres d'un graphique) doivent atteindre **3:1**.
**Zone tactile :** au moins **24 × 24 px** au niveau AA de la norme WCAG 2.2, et **44 × 44 px** au niveau AAA, le plus confortable pour le doigt.
VetCare vise le niveau le plus exigeant pour les cibles : boutons et champs de 44 px de haut au minimum. Le contraste a été mesuré avec axe-core sur 28 pages ou états. La valeur la plus basse est 6,03:1 pour le texte, et 4,66:1 pour les éléments sans texte (`docs/maquettes/README.md`).

**Sources :**
- W3C, *Understanding Success Criterion 1.4.3: Contrast (Minimum)*, section « Intent » : <https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html>
- W3C, *Understanding Success Criterion 1.4.11: Non-text Contrast*, section « Intent » : <https://www.w3.org/WAI/WCAG22/Understanding/non-text-contrast.html>
- W3C, *Understanding Success Criterion 2.5.8: Target Size (Minimum)* : <https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum.html>
- W3C, *Understanding Success Criterion 2.5.5: Target Size (Enhanced)* : <https://www.w3.org/WAI/WCAG22/Understanding/target-size-enhanced.html>

### Que désigne un design system ?

Un design system est un **ensemble vivant de règles et de pièces réutilisables** pour garder le même design partout. Il contient :
- les **fondations** : couleurs, typographie, espacements, icônes ;
- les **composants** prêts à l'emploi : boutons, champs, tableaux ;
- les **règles d'usage** : quand utiliser quoi.

La charte en est une partie : le design system y ajoute les composants et la façon de les utiliser.
Pour VetCare, c'est une version très simple :
- la charte d'une page ;
- une seule feuille de style (`public/css/style.css`) avec des classes partagées par toutes les pages (`.btn`, `.btn-danger`, `.table`, `.form-field`, `.flash`) ;
- des fonctions PHP communes pour les éléments répétés (`sort_header()`, `error_summary()`, `breadcrumbs()`).

**Source :** Nielsen Norman Group, *Design Systems 101*, sections « What Is a Design System? » et « Foundations: Styles, Tokens, and Guidelines » : <https://www.nngroup.com/articles/design-systems-101/>

### Quels états faut-il dessiner pour un composant ?

Pour un bouton, les états courants sont :
- **actif** (on peut cliquer) ;
- **désactivé** ;
- **survolé** ;
- **sélectionné au clavier** (focus) ;
- **appuyé**.

On y ajoute souvent **chargement** et **sélectionné**. Pour un champ de formulaire, il faut aussi l'état **en erreur**.
Chaque état doit se voir. On ne compte pas sur la couleur seule.
Dans VetCare :
- le survol fonce le bouton ;
- le focus clavier affiche un contour vert de 3 px ;
- pendant l'envoi, le bouton est désactivé, avec un texte « … » et une petite animation (coupée si l'utilisateur réduit les animations) ;
- un champ en erreur a un message sous le champ ;
- « ← Précédent » et « Suivant → » désactivés ne sont plus des liens, et restent lisibles (contraste 6,11:1).

**Source :** Nielsen Norman Group, *Button States: Communicate Interaction*, sections « Button States Explained » et « Other States: Loading and Selected » : <https://www.nngroup.com/articles/button-states-communicate-interaction/>

---

# Partie 3 : niveau 3

## 12. Mot de passe oublié et vérification de l'adresse

### Pourquoi le même message, que le compte existe ou non ?

Si la page répond « adresse inconnue » pour un compte qui n'existe pas, un attaquant peut tester des adresses une à une et savoir lesquelles ont un compte : c'est l'**énumération des comptes**.
L'OWASP demande donc un message identique dans les deux cas, par exemple « Si cette adresse est enregistrée, un lien vous a été envoyé ». Le code HTTP et le temps de réponse doivent aussi être les mêmes.
Dans VetCare, la page « Mot de passe oublié » affiche le même message et le même code dans les deux cas. Le temps de réponse n'est pas égalisé : c'est noté dans les limites du README.

**Sources :**
- OWASP, *Forgot Password Cheat Sheet*, sections « Introduction » et « Forgot Password Request » : <https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html>
- OWASP, *Authentication Cheat Sheet*, sections « Authentication Responses » et « Incorrect and correct response examples » : <https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html>

### Comment protéger le lien envoyé par e-mail ?

Le lien contient un **jeton** qui doit être à usage unique, expirer après un temps court et être stocké de façon sûre. Il faut aussi limiter les demandes, pour empêcher d'envoyer des milliers de liens ou de deviner un jeton.
L'OWASP ne fixe pas de durée. Dans VetCare : 30 minutes pour la réinitialisation, 24 heures pour la vérification d'adresse, 3 demandes au plus par compte en 15 minutes. La base ne garde que l'**empreinte SHA-256** du jeton : quelqu'un qui volerait la base ne pourrait pas s'en servir.
Pour changer d'adresse e-mail, l'OWASP demande le mot de passe actuel, un lien de confirmation envoyé à la nouvelle adresse et un message envoyé à l'ancienne : c'est ce que fait la page profil.

**Sources :**
- OWASP, *Forgot Password Cheat Sheet*, sections « Introduction », « General Security Practices » et « URL Tokens » : <https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html>
- OWASP, *Authentication Cheat Sheet*, section « Changing A User's Registered Email Address » : <https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html>

---

## 13. Journal des actions sensibles

### Que faut-il noter, et que ne faut-il jamais noter ?

À noter : les échecs de connexion, les refus d'accès, les actions d'administration (changement de rôle) et les suppressions. Chaque ligne doit dire **quand, où, qui et quoi**.
À ne jamais noter tel quel : les mots de passe, les jetons d'accès, les identifiants de session, les données personnelles sensibles.
Dans VetCare, le journal ne garde que des codes et des identifiants (`login_failed`, `archive`, `purge`, `restore`, `role_changed`, l'auteur, la cible, la date en UTC), jamais le contenu d'un formulaire. Les refus d'accès ne sont pas journalisés : ils renvoient une page 403.

**Source :** OWASP, *Logging Cheat Sheet*, sections « Which events to log », « Event attributes » et « Data to exclude » : <https://cheatsheetseries.owasp.org/cheatsheets/Logging_Cheat_Sheet.html>

---

## 14. Corbeille et restauration

### Que veut dire restaurer, et que vérifier avant ?

Avec une suppression logique, **restaurer** consiste simplement à vider la colonne `deleted_at` : la ligne revient dans les listes, avec toutes ses données.
La source ne dit pas ce que deviennent les éléments liés. C'est donc un choix du projet : dans VetCare, la restauration se fait élément par élément. Restaurer un client ne restaure pas ses commandes. Une commande ne peut être restaurée que si son client et ses produits sont actifs, et un produit que si sa catégorie l'est. Sinon, l'élément restauré pointerait vers des éléments invisibles.
La restauration et sa trace dans le journal sont faites dans la même transaction : l'une ne va pas sans l'autre.

**Source :** documentation Laravel, *Eloquent*, section « Restoring Soft Deleted Models » (le principe est le même hors Laravel) : <https://laravel.com/docs/eloquent#soft-deleting>

---

## 15. Langues

### Pourquoi déclarer la langue dans `<html lang>` ?

L'attribut `lang` sur la balise `<html>` donne la langue de toute la page : tous les éléments en héritent. Il permet aux navigateurs et aux outils de traiter le texte selon sa langue.
Il faut le mettre sur `<html>` plutôt que sur `<body>`, avec un code standard (`fr`, `en`). Une balise `<meta http-equiv="Content-Language">` n'est pas recommandée.
Dans VetCare, `<html lang>` prend la langue choisie dans les préférences du compte (`fr` ou `en`). Les textes sont rangés dans un fichier par langue (`app/lang/fr.php`, `app/lang/en.php`) et lus par la fonction `t()`.

**Source :** W3C Internationalization, *Declaring language in HTML*, sections « Quick answer » et « Choosing the right attribute » : <https://www.w3.org/International/questions/qa-html-language-declarations>

---

## 16. Perte de connexion

### Comment savoir qu'on est hors ligne ?

Le navigateur donne `navigator.onLine` et déclenche les événements `online` et `offline` sur `window` quand l'état change.
Ce n'est pas fiable à 100 % : être connecté à un réseau local compte comme « en ligne », même sans accès à Internet. MDN conseille donc de ne pas bloquer de fonctions selon cet état, seulement d'**avertir** l'utilisateur.
C'est ce que fait VetCare : le bandeau « Vous êtes hors ligne » prévient, mais c'est l'échec réel de l'envoi qui affiche le message et le bouton « Réessayer l'envoi ».

**Source :** MDN, *Navigator: onLine property*, introduction et section « Listening for changes in network status » : <https://developer.mozilla.org/en-US/docs/Web/API/Navigator/onLine>

### Pourquoi un nouvel essai peut-il créer un doublon ?

Une méthode est **idempotente** si l'envoyer plusieurs fois a le même effet que l'envoyer une fois : c'est le cas de `GET`, `PUT` et `DELETE`, pas de `POST`.
Si la connexion coupe avant la réponse, on ne sait pas si le serveur a enregistré. Une requête idempotente peut être refaite sans risque. HTTP dit qu'un client ne doit pas refaire automatiquement une requête non idempotente, comme un `POST` de création.
Dans VetCare, rien n'est renvoyé tout seul : l'utilisateur clique sur « Réessayer ». Les formulaires de création (client, produit, commande) portent un jeton à usage unique, qui rend le nouvel essai sans danger : le serveur reconnaît le jeton et ne crée pas une deuxième fois.

**Source :** IETF, *RFC 9110 : HTTP Semantics*, section « 9.2.2. Idempotent Methods » : <https://www.rfc-editor.org/rfc/rfc9110.html#name-idempotent-methods>
