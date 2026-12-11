# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ                                       | Valeur                                                                                                            |
| ------------------------------------------- | ----------------------------------------------------------------------------------------------------------------- |
| Membre 1 (usergit)                          | Bolton017                                                                                                         |
| ETU 1 (numéro étudiant du membre 1)       | 4172                                                                                                              |
| Membre 2 (usergit)                          | carlos010                                                                                                         |
| ETU 2 (numéro étudiant du membre 2)       | 4124                                                                                                              |
| Contexte choisi (gargote, papeterie, autre) | Clinique vétérinaire                                                                                            |
| Nom du projet                               | VetCare                                                                                                           |
| Adresse du dépôt Git                      | [github.com/rakotomalalacarlos14-art/VetCare-App.git](https://github.com/rakotomalalacarlos14-art/VetCare-App.git) |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape                                                | Statut   | Date de fin |
| - | ----------------------------------------------------- | -------- | ----------- |
| 1 | Organisation du binôme                               | Terminé | 2026-12-08  |
| 2 | Environnement installé                               | Terminé | 2026-12-08  |
| 3 | Premier « Hello » avec Flight                       | Terminé | 2026-12-08  |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé | 2026-12-08  |
| 5 | Modèle de données et base SQLite                    | Terminé | 2026-12-08  |
| 6 | Première entité de bout en bout (clients)           | Terminé | 2026-12-08  |
| 7 | Authentification et rôles                            | Terminé | 2026-12-10  |
| 8 | Maquettes et retours visuels                          | Terminé | 2026-12-11  |
| 9 | Jalon de fin de séance                               | Terminé | 2026-12-11  |

---

## Étape 1 : Organisation du binôme

- [X] Contexte et nom du projet choisis
- [X] Dépôt Git partagé créé, les deux membres y ont accès
- [X] `.gitignore` en place (au minimum `vendor/`)
- [X] Règles de travail écrites (branches, messages de commit)|

**Répartition du travail pour cette étape :** choix du contexte (clinique vétérinaire) et du nom du projet. 4124 : création du dépôt GitHub et remplissage de l'identité du binôme. 4172 : `.gitignore` et règles de travail (branches, messages de commit)

**Difficultés rencontrées :** trouver la phrase pour le commit

---

## Étape 2 : Environnement

- [X] PHP installé (version : 8.3.6)
- [X] Composer installé (version : 2.7.1)
- [X] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [X] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées : on n'a pas de difficulte pour l'environnement**

---

## Étape 3 : Premier « Hello » avec Flight

- [X] FlightPHP installé
- [X] Une première route répond dans le navigateur
- [X] Choix de départ : minimal / ~~squelette~~ (barrer la mention inutile)
- [X] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Le navigateur envoie une requête HTTP (ex. `GET /hello/Rex`) au serveur, qui la passe à `public/index.php`.

`Flight::start()` cherche la route correspondant à la méthode et à l'adresse, et récupère `@name` = « Rex ».

La fonction de la route s'exécute et son `echo` est renvoyé au navigateur (200), sinon `notFound` renvoie une 404.

---

## Étape 4 : Cahier des charges et note de recherche

- [X] Cahier des charges lu par les deux membres
- [X] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [X] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action                                                     | Visiteur | Utilisateur                         | Gestionnaire | Administrateur |
| ---------------------------------------------------------- | -------- | ----------------------------------- | ------------ | -------------- |
| Voir la page d'accueil et se connecter                     | Oui      | Oui                                 | Oui          | Oui            |
| S'inscrire (compte créé avec le rôle Utilisateur)       | Oui      | Non                                 | Non          | Non            |
| Voir la liste et le détail des clients                    | Non      | Oui                                 | Oui          | Oui            |
| Créer ou modifier un client                               | Non      | Oui                                 | Oui          | Oui            |
| Supprimer un client (suppression logique)                  | Non      | Non                                 | Oui          | Oui            |
| Gérer les animaux d'un client (ajouter, modifier)         | Non      | Oui                                 | Oui          | Oui            |
| Voir les produits et prestations                           | Non      | Oui                                 | Oui          | Oui            |
| Créer, modifier ou supprimer un produit ou une prestation | Non      | Non                                 | Oui          | Oui            |
| Créer une commande (facture)                              | Non      | Oui                                 | Oui          | Oui            |
| Modifier une commande                                      | Non      | Seulement les siennes, en brouillon | Toutes       | Toutes         |
| Annuler une commande                                       | Non      | Non                                 | Oui          | Oui            |
| Voir le tableau de bord                                    | Non      | Non                                 | Oui          | Oui            |
| Modifier son profil et son mot de passe                    | Non      | Oui                                 | Oui          | Oui            |
| Gérer les comptes et attribuer les rôles                 | Non      | Non                                 | Non          | Oui            |
| Suppression définitive                                    | Non      | Non                                 | Non          | Oui            |

**Pistes de recherche traitées :**

| Piste                                                   | Réponse en 3 à 5 lignes                                                                                                                                                                                                                                                                      | Source consultée                                                       |
| ------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------- |
| Comment stocker un mot de passe en sécurité ?         | Jamais en clair : on le hache avec un algorithme lent et irréversible. En PHP, `password_hash()` (bcrypt par défaut) à l'inscription et `password_verify()` à la connexion. Si la base est volée, les mots de passe restent illisibles.                                               | OWASP Password Storage Cheat Sheet ; php.net `password_hash`          |
| Session ou jeton : quelle différence ?                 | Session : les données restent sur le serveur, le navigateur n'a qu'un identifiant dans un cookie. Jeton (JWT) : les données sont dans le jeton signé, envoyé à chaque requête, avec une expiration. Nous utilisons les sessions PHP (pages rendues par le serveur, déconnexion simple). | OWASP Session Management Cheat Sheet ; RFC 7519                         |
| Authentification et autorisation : quelle différence ? | L'authentification vérifie qui est l'utilisateur (connexion). L'autorisation vérifie ce qu'il a le droit de faire selon son rôle. Être connecté ne donne pas tous les droits.                                                                                                             | OWASP Authorization Cheat Sheet                                         |
| Où vérifier les droits ?                              | Côté serveur, sur chaque route et à chaque requête : masquer un bouton ne protège rien. Accès refusé par défaut. On vérifie aussi la propriété des données (changer l'id dans l'adresse doit être refusé).                                                                       | OWASP Authorization Cheat Sheet ; OWASP Top 10 A01                      |
| Que désigne une route ?                                | L'association d'une méthode HTTP et d'une adresse (ex. `GET /clients/@id`) à une fonction qui produit la réponse. Chaque écran a sa propre adresse partageable.                                                                                                                          | Documentation FlightPHP, *Routing*                                    |
| Comment traiter une adresse inexistante ?               | Répondre avec le code 404 et une page claire avec un lien de retour, jamais une erreur technique. Avec Flight : `Flight::map('notFound', ...)`.                                                                                                                                             | Documentation FlightPHP, *Routing* ; MDN *404*                      |
| Pagination côté client ou côté serveur ?            | Côté serveur : SQL renvoie seulement la page demandée (`LIMIT` / `OFFSET`). Côté client, il faudrait tout charger, ce qui est impossible avec 100 000 lignes.                                                                                                                         | SQLite *SELECT* ; Use The Index, Luke *No Offset*                   |
| Comment trier et filtrer sans tout charger ?            | Dans la requête SQL (`WHERE`, `ORDER BY`, `LIMIT`), avec des index sur les colonnes triées ou filtrées. Les paramètres restent dans l'adresse.                                                                                                                                       | SQLite *Query Planning*                                               |
| En quoi consiste le problème N+1 ?                     | 1 requête pour la liste plus 1 requête par ligne pour les données liées. Solution : une seule requête avec `JOIN`.                                                                                                                                                                      | Use The Index, Luke *N+1 Problem*                                     |
| Comment réagir à un identifiant inexistant ?          | Afficher une page 404 claire (`Flight::notFound()`), pas une erreur PHP. Si la donnée appartient à un autre, refuser l'accès.                                                                                                                                                             | MDN *404* ; OWASP Top 10 A01                                          |
| Où valider les données ?                              | Côté client pour le confort (réponse immédiate), côté serveur pour la sécurité, car le client peut être contourné. Le serveur est au moins aussi strict.                                                                                                                             | OWASP Input Validation Cheat Sheet ; MDN *Validation des formulaires* |
| Comment éviter le double envoi ?                       | Désactiver le bouton après le clic, et rediriger après un POST réussi (303), pour qu'un rafraîchissement ne renvoie pas le formulaire.                                                                                                                                                    | MDN *303 See Other*                                                   |
| Suppression logique ou définitive ?                    | Logique : on remplit `deleted_at` et la ligne est cachée mais récupérable. Définitive : la ligne est effacée. VetCare utilise la logique par défaut ; la définitive est réservée à l'administrateur.                                                                               | Documentation Laravel, *Soft Deleting*                                |
| Que devient une donnée liée ?                         | La clé étrangère le décide avec `ON DELETE` : `RESTRICT`, `CASCADE` ou `SET NULL` (avec `PRAGMA foreign_keys = ON` dans SQLite). VetCare : `RESTRICT` entre client et commandes pour garder les factures.                                                                      | SQLite *Foreign Key Support*                                          |

Réponses complètes avec liens et sections à lire : `docs/note-de-recherche.md`.

---

## Étape 5 : Modèle de données et base SQLite

- [X] Attributs, types, clés et contraintes définis pour chaque entité
- [X] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [X] Fichier `schema.sql` écrit
- [X] Fichier `seed.sql` avec des données de démonstration
- [X] Base SQLite créée à partir des scripts
- [X] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Utilisateurs, clients, animaux, catégories, produits et prestations, commandes et lignes de commande. Les clés étrangères empêchent la suppression physique des données liées ; `deleted_at` permet la suppression logique des entités concernées. Les prix sont des entiers en ariary et le prix unitaire est conservé dans chaque ligne de commande. Le schéma complet est dans `flightphp-1/database/modele.md`.

Nous avons ajouté une table `animals`, car une clinique doit suivre les animaux de chaque client. Les tables sont en minuscules et au pluriel (`clients`, `orders`…) ; `orders` évite le mot réservé `ORDER` en SQL. Une prestation est un produit sans stock. Un e-mail ne peut pas être utilisé deux fois. La base se crée avec `php database/init.php`.

**Difficultés rencontrées :** définir le comportement des données liées et conserver le prix appliqué aux commandes. Les clés étrangères utilisent `RESTRICT` et le prix est copié dans chaque ligne. Les règles de validation et de droits restent à programmer dans les étapes suivantes.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction                                               | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------ | ---- | -------- | ---------------------------------------- |
| Liste                                                  | [X]  | 08/12/26 | 4172                                     |
| Pagination                                             | [X]  | 08/12/26 | 4172                                     |
| Détail                                                | [X]  | 08/12/26 | 4172                                     |
| Page 404 pour un identifiant inexistant                | [X]  | 08/12/26 | 4172                                     |
| Formulaire de création avec validation côté serveur | [X]  | 08/12/26 | 4124                                     |
| Modification                                           | [X]  | 08/12/26 | 4124                                     |
| Suppression avec confirmation                          | [X]  | 08/12/26 | 4124                                     |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Le contrôleur reçoit les requêtes et choisit la vue ; `ClientModel` regroupe les requêtes SQL préparées et la validation. Les vues affichent les données en les échappant. La liste utilise une pagination côté serveur et les clients supprimés sont exclus des résultats.

Le prénom et le nom sont obligatoires ; le format de l’e-mail et du téléphone est vérifié côté serveur s’ils sont renseignés. En cas d’erreur, le formulaire affiche un message par champ et conserve la saisie. Un client inexistant ou supprimé entraîne une page 404. Après une opération réussie, une redirection et un message confirment le résultat ; les formulaires utilisent un jeton CSRF.

La suppression demande une confirmation et renseigne `deleted_at` sans effacer les données liées. Les méthodes de lecture, de validation et d’écriture ont été vérifiées avec une base SQLite temporaire.

---

## Étape 7 : Authentification et rôles

| Fonction                              | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------- | ---- | -------- | ---------------------------------------- |
| Inscription                           | [X]  | 10/12/26 | 4172                                     |
| Connexion avec mot de passe haché    | [X]  | 10/12/26 | 4172                                     |
| Déconnexion                          | [X]  | 10/12/26 | 4172                                     |
| Protection des pages selon le rôle   | [X]  | 10/12/26 | 4172                                     |
| Contrôle des droits sur chaque route | [X]  | 10/12/26 | 4172                                     |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Connectés avec le compte Utilisateur, nous avons tapé directement l'adresse `/clients/1/supprimer`, puis envoyé la suppression avec `curl` : les deux sont refusés (page 403 « Accès refusé ») et le client reste en base. Un visiteur qui ouvre `/clients` est renvoyé vers la connexion. À l'inscription, un champ `role=administrateur` ajouté à la main est ignoré : le compte est créé avec le rôle Utilisateur.

---

## Étape 8 : Maquettes et retours visuels

- [X] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [X] Messages de succès et d'erreur présents
- [X] État « liste vide » présent
- [X] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** couleur principale vert `#1b6b5a` (santé, nature) et rouge `#b42318` réservé à la suppression ; police système (`system-ui`) ; trois niveaux de boutons (principal, danger, lien) ; messages toujours accompagnés d'une icône (✔ / ✖ / ⛔) ; bouton désactivé avec « Enregistrement… » pendant l'envoi. Contraste du texte mesuré : 6,37:1 au minimum (norme WCAG : 4,5:1). Maquettes et charte : `docs/maquettes/`.

---

## Étape 9 : Jalon de fin de séance

- [X] Dépôt Git propre, avec un historique de commits lisible
- [X] `README` expliquant comment installer et lancer le projet
- [X] Base SQLite créée par script
- [X] Liste des clients affichée depuis la base

**Adresse du dernier commit :** [https://github.com/rakotomalalacarlos14-art/VetCare-App/commit/e092c04138b467fb8b6e4d037672c00c4c454528](https://github.com/rakotomalalacarlos14-art/VetCare-App/commit/e092c04138b467fb8b6e4d037672c00c4c454528)

---

## Journal de séance

Une ligne par séance de travail.

| Date       | Durée | Réalisé                                                                                                                      | Reste à faire                        | Blocages                                                                               |
| ---------- | ------ | ------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------- | -------------------------------------------------------------------------------------- |
| 08/12/2026 | 6h     | Organisation Git, environnement, Hello Flight, note de recherche, modèle de données et base SQLite, CRUD complet des clients | Authentification et rôles, maquettes | `sqlite3` non installé (remplacé par un script PHP) ; conflits de push sur `dev` |
| 10/12/2026 | 3h     | Inscription, connexion, déconnexion, droits par rôle sur chaque route                                                        | Maquettes et retours visuels, jalon   | aucun                                                                                  |
| 11/12/2026 | 3h     | Maquettes, charte graphique, indicateur de chargement, vérification finale du dépôt                                         | Niveau 2                              | creer la maquette                                                                      |

---

## Répartition globale du travail

| Membre          | Principales contributions                                                                                                                                                                               |
| --------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Membre 1 (4172) | Organisation du dépôt et règles Git, note de recherche, tableau des droits, script de création de la base, liste paginée, fiche détail, page 404, authentification et rôles, maquettes et charte |
| Membre 2 (4124) | Initialisation du dépôt, modèle de données (`schema.sql`, `seed.sql`, connexion PDO), dessin du MCD, création avec validation, modification, suppression avec confirmation, protection CSRF    |

---

## Bilan du binôme

**Points réussis :** l'application marche de bout en bout

**Difficultés principales du projet :** maquette , et on l'a generer sur IA

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** qu'est-ce qu'une route, la différence entre GET et POST, les requêtes préparées avec PDO, pourquoi hacher un mot de passe

**Points à reprendre avec l'enseignant :** les maquettes générées par l'IA sont-elles acceptées ?
