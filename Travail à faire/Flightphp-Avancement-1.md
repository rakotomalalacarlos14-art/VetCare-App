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
| Contexte choisi (gargote, papeterie, autre) | Clinique Veterinnaire                                                                                             |
| Nom du projet                               | VetCare                                                                                                           |
| Adresse du dépôt Git                      | [github.com/rakotomalalacarlos14-art/VetCare-App.git](https://github.com/rakotomalalacarlos14-art/VetCare-App.git) |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape                                                | Statut   | Date de fin |
| - | ----------------------------------------------------- | -------- | ----------- |
| 1 | Organisation du binôme                               | À faire | …          |
| 2 | Environnement installé                               | À faire | …          |
| 3 | Premier « Hello » avec Flight                       | À faire | …          |
| 4 | Cahier des charges lu et note de recherche commencée | À faire | …          |
| 5 | Modèle de données et base SQLite                    | À faire | …          |
| 6 | Première entité de bout en bout (clients)           | À faire | …          |
| 7 | Authentification et rôles                            | À faire | …          |
| 8 | Maquettes et retours visuels                          | À faire | …          |
| 9 | Jalon de fin de séance                               | À faire | …          |

---

## Étape 1 : Organisation du binôme

- [X] Contexte et nom du projet choisis
- [X] Dépôt Git partagé créé, les deux membres y ont accès
- [X] `.gitignore` en place (au minimum `vendor/`)
- [X] Règles de travail écrites (branches, messages de commit)|

**Répartition du travail pour cette étape :** …

**Difficultés rencontrées : trouver la phrase  pour le commit**

---

## Étape 2 : Environnement

- [X] PHP installé (version : …)
- [X] Composer installé (version : …)
- [X] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [X] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées : on n'a pas de difficulte pour l'environnement**

---

## Étape 3 : Premier « Hello » avec Flight

- [X] FlightPHP installé
- [X] Une première route répond dans le navigateur
- [X] Choix de départ : minimal / squelette (barrer la mention inutile)
- [X] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :  Le navigateur envoie une requête HTTP (ex. GET /hello/Rex) au serveur, qui la passe à public/index.php.
Flight::start() cherche la route correspondant à la méthode et à l'adresse, et récupère @name = « Rex ».
La fonction de la route s'exécute et son echo est renvoyé au navigateur (200), sinon notFound renvoie une 404.
**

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

| Piste | Réponse en 3 à 5 lignes | Source consultée |
| ----- | ------------------------- | ----------------- |
| …    | …                        | …                |

---

## Étape 5 : Modèle de données et base SQLite

- [ ] Attributs, types, clés et contraintes définis pour chaque entité
- [ ] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [ ] Fichier `schema.sql` écrit
- [ ] Fichier `seed.sql` avec des données de démonstration
- [ ] Base SQLite créée à partir des scripts
- [ ] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

…

**Difficultés rencontrées :** …

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction                                               | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------ | ---- | ---- | ---------------------------------------- |
| Liste                                                  | [ ]  | …   | …                                       |
| Pagination                                             | [ ]  | …   | …                                       |
| Détail                                                | [ ]  | …   | …                                       |
| Page 404 pour un identifiant inexistant                | [ ]  | …   | …                                       |
| Formulaire de création avec validation côté serveur | [ ]  | …   | …                                       |
| Modification                                           | [ ]  | …   | …                                       |
| Suppression avec confirmation                          | [ ]  | …   | …                                       |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

…

---

## Étape 7 : Authentification et rôles

| Fonction                              | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------- | ---- | ---- | ---------------------------------------- |
| Inscription                           | [ ]  | …   | …                                       |
| Connexion avec mot de passe haché    | [ ]  | …   | …                                       |
| Déconnexion                          | [ ]  | …   | …                                       |
| Protection des pages selon le rôle   | [ ]  | …   | …                                       |
| Contrôle des droits sur chaque route | [ ]  | …   | …                                       |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

…

---

## Étape 8 : Maquettes et retours visuels

- [ ] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [ ] Messages de succès et d'erreur présents
- [ ] État « liste vide » présent
- [ ] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** …

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` expliquant comment installer et lancer le projet
- [ ] Base SQLite créée par script
- [ ] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
| ---- | ------ | --------- | -------------- | -------- |
| …   | …     | …        | …             | …       |

---

## Répartition globale du travail

| Membre   | Principales contributions |
| -------- | ------------------------- |
| Membre 1 | …                        |
| Membre 2 | …                        |

---

## Bilan du binôme

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
