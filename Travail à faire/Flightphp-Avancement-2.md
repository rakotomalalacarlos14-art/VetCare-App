# Suivi d'avancement du binôme : niveau 2

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ                                       | Valeur                                                                                                            |
| ------------------------------------------- | ----------------------------------------------------------------------------------------------------------------- |
| Membre 1 (user git)                         | Bolton017                                                                                                         |
| ETU 1 (numéro étudiant du membre 1)       | 4172                                                                                                              |
| Membre 2 (user git)                         | carlos010                                                                                                         |
| ETU 2 (numéro étudiant du membre 2)       | 4124                                                                                                              |
| Contexte choisi (gargote, papeterie, autre) | Clinique vétérinaire                                                                                            |
| Nom du projet                               | VetCare                                                                                                           |
| Adresse du dépôt Git                      | [github.com/rakotomalalacarlos14-art/VetCare-App.git](https://github.com/rakotomalalacarlos14-art/VetCare-App.git) |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [X] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [X] Les rôles et la protection des routes fonctionnent
- [X] Les clients : liste, détail, création, modification et suppression avec confirmation
- [X] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [X] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** aucun point bloquant, tout a été retesté avant de commencer (droits par rôle, CSRF, 404, base recréée depuis les scripts). Le niveau 2 repart d'une copie du niveau 1 dans `flightphp-2/`, où seuls les statuts de commande ont été corrigés (ajout de « livrée »).

---

## Vue d'ensemble

| #  | Étape                                         | Statut   | Date de fin |
| -- | ---------------------------------------------- | -------- | ----------- |
| 1  | Produits et catégories                        | Terminé | 11/12/26    |
| 2  | Commandes et lignes de commande                | Terminé | 11/12/26    |
| 3  | Tri, recherche et filtres                      | Terminé | 11/12/26    |
| 4  | Formulaires complets                           | Terminé | 11/12/26    |
| 5  | Suppression logique et suppression définitive | Terminé | 11/12/26    |
| 6  | Tableau de bord                                | Terminé | 11/12/26    |
| 7  | Profil et paramètres                          | Terminé | 11/12/26    |
| 8  | Navigation et retours à l'utilisateur         | Terminé | 11/12/26    |
| 9  | Design finalisé                               | Terminé | 12/12/26    |
| 10 | Jalon final et démonstration                  | Terminé | 12/12/26    |

---

## Étape 1 : Produits et catégories

| Fonction                                                            | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Tables `Category` et `Product` ajoutées au schéma             | [x]  | 08/12/26 | 4124                                     |
| Liste des produits avec leur catégorie                             | [x]  | 11/12/26 | 4172                                     |
| Détail d'un produit                                                | [x]  | 11/12/26 | 4172                                     |
| Création et modification d'un produit (prix, stock, catégorie)    | [x]  | 11/12/26 | 4172                                     |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x]  | 11/12/26 | 4172                                     |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

Chaque produit appartient à une catégorie : `category_id` est une clé étrangère vers `categories` avec `ON DELETE RESTRICT`, donc on ne peut pas effacer une catégorie qui contient encore des produits. Le prix est un nombre entier en ariary avec `CHECK (price >= 0)`, ce qui évite les erreurs d'arrondi des nombres à virgule. Le stock est `>= 0`, et une contrainte impose qu'un produit ait un stock et qu'une prestation (consultation, vaccin) n'en ait pas. Ces règles sont vérifiées deux fois : dans le formulaire (message clair sous le champ) et dans la base (dernière protection).

---

## Étape 2 : Commandes et lignes de commande

| Fonction                                                                  | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ------------------------------------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Tables `Order` et `OrderLine` ajoutées au schéma                    | [x]  | 11/12/26 | 4124                                     |
| Création d'une commande avec plusieurs lignes                            | [x]  | 11/12/26 | 4124                                     |
| Prix unitaire copié dans la ligne (`unit_price`)                       | [x]  | 11/12/26 | 4124                                     |
| Total de la commande recalculé à chaque modification des lignes         | [x]  | 11/12/26 | 4124                                     |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x]  | 11/12/26 | 4124                                     |
| Liste et détail d'une commande avec le client et les lignes              | [x]  | 11/12/26 | 4124                                     |
| Un utilisateur ne modifie que ses propres commandes                       | [x]  | 11/12/26 | 4124                                     |
| Annulation d'une commande par le gestionnaire                             | [x]  | 11/12/26 | 4124                                     |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le sous-total d'une ligne est sa quantité multipliée par son prix unitaire enregistré, en ariary entiers.
Le total est la somme de ces sous-totaux, calculée en SQL à chaque lecture : toute modification des lignes apparaît dans la liste et le détail.
Le prix unitaire est copié depuis le catalogue lors de l'ajout et conservé ensuite, pour qu'une variation du catalogue ne change pas une commande existante.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Sur une copie temporaire, un second compte utilisateur tente d'ouvrir le formulaire
de modification d'une commande créée par le premier, puis envoie directement un POST
avec un jeton CSRF valide : les deux requêtes reçoivent 403. Le modèle refuse aussi
la modification par cet autre utilisateur. Un gestionnaire peut modifier le brouillon
sans en changer l'auteur. Une commande validée, livrée ou annulée est verrouillée.
Les transitions ont aussi été testées : un utilisateur ne peut pas changer le
statut d'une commande d'un autre ni annuler sa propre commande (403). Le gestionnaire
peut annuler un brouillon ou une commande validée, après confirmation ; les lignes,
prix et totaux sont conservés. Les sauts de statut, doubles validations et retours
arrière sont refusés (409). Une commande livrée ou annulée reste verrouillée.

Vérification finale du 11/12/26 : 380 contrôles PHP réussis (schéma et migration,
écriture, lecture et transitions) et 98 contrôles HTTP réussis sur une copie
temporaire, sans modifier la base du projet. Les commandes pour relancer les tests
PHP sont dans le README.
La syntaxe des 32 fichiers PHP applicatifs et des scripts de base a été vérifiée,
ainsi que celle du JavaScript des lignes de commande. La vérification visuelle
dans le navigateur reste à réaliser par le binôme avant la démonstration.

---

## Étape 3 : Tri, recherche et filtres

| Fonction                                                                | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| ----------------------------------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Tri par colonne sur l'ensemble des données (côté serveur)            | [x]  | 11/12/26 | 4172                                     |
| Recherche textuelle avec délai de déclenchement                       | [x]  | 11/12/26 | 4172                                     |
| Filtres (statut, date, catégorie)                                      | [x]  | 11/12/26 | 4172                                     |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x]  | 11/12/26 | 4172                                     |
| Message clair quand aucun résultat ne correspond                       | [x]  | 11/12/26 | 4172                                     |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Quand on choisit une catégorie, le formulaire (méthode GET) met le choix dans l'adresse : `/produits?categorie=2`.
Le contrôleur lit ce paramètre et le garde seulement s'il fait partie des valeurs autorisées (liste blanche), sinon il l'ignore.
Le modèle ajoute alors `AND p.category_id = :categorie` à la requête préparée, et la valeur est liée séparément, jamais collée dans le SQL.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** 50 000 clients et 20 000 produits, avec le script `php tests/perf_listes.php` (sur une copie de la base). Le cas le plus lent est une recherche sans résultat, environ 100 ms, car la recherche « contient » (`LIKE '%texte%'`) doit lire toutes les lignes. La première page triée par nom prend 6 ms et le filtre de date 1 ms. Après l'ajout des index `clients(last_name, first_name)` et `clients(created_at)`, le tri par date est passé de 41 à 6 ms et la dernière page de 92 à 44 ms.

---

## Étape 4 : Formulaires complets

- [X] Message d'erreur affiché près du champ concerné
- [X] Saisie conservée après une erreur
- [X] Protection contre le double envoi (bouton désactivé ou jeton)
- [X] Validation côté serveur au moins aussi stricte que côté client
- [X] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire                  | Règles de validation                                                                                                                                                                                                                                                             | Message d'erreur affiché                                                                                                                                                                                                                                                                                                                                         |
| --------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Client (nouveau, modifier)  | Prénom et nom obligatoires, 100 caractères max ; e-mail facultatif, format valide, 254 max ; téléphone facultatif, chiffres, espaces, `+ ( ) -` avec au moins un chiffre, 30 max ; adresse facultative, 255 max                                                             | « Le prénom est obligatoire. » ; « Le nom est obligatoire. » ; « Veuillez saisir une adresse e-mail valide. » ; « Veuillez saisir un numéro de téléphone valide. » ; « Ce champ ne doit pas dépasser N caractères. »                                                                                                                              |
| Produit (nouveau, modifier) | Nom obligatoire, 100 max ; catégorie obligatoire et existante ; type « Produit » ou « Prestation » ; prix obligatoire, entier ≥ 0 en ariary (espaces acceptés : « 8 500 ») ; stock obligatoire pour un produit, entier ≥ 0 ; une prestation est enregistrée sans stock | « Le nom est obligatoire. » ; « Veuillez choisir une catégorie. » ; « Veuillez choisir « Produit » ou « Prestation ». » ; « Le prix est obligatoire. » ; « Le prix doit être un nombre entier positif (en ariary, sans virgule). » ; « Le stock est obligatoire pour un produit. » ; « Le stock doit être un nombre entier positif ou nul. » |
| Inscription                 | Nom obligatoire, 100 max ; e-mail obligatoire, valide, 254 max, pas déjà utilisé ; mot de passe de 8 à 72 caractères ; confirmation identique ; le rôle n'est jamais lu (toujours « Utilisateur »)                                                                        | « Le nom est obligatoire. » ; « L'adresse e-mail est obligatoire. » ; « Cette adresse e-mail est déjà utilisée. » ; « Le mot de passe doit contenir au moins 8 caractères. » ; « Le mot de passe ne doit pas dépasser 72 caractères. » ; « Les deux mots de passe ne sont pas identiques. »                                                     |
| Connexion                   | E-mail et mot de passe obligatoires ; vérification avec `password_verify`                                                                                                                                                                                                      | Un seul message neutre : « E-mail ou mot de passe incorrect. » (on ne dit pas lequel est faux, pour ne pas révéler qu'un compte existe)                                                                                                                                                                                                                       |
| Profil (nom, e-mail)        | Nom obligatoire, 100 max ; e-mail obligatoire, valide, 254 max, pas utilisé par un autre compte ; seuls `name` et `email` sont lus (rôle et id ignorés)                                                                                                                    | « Le nom est obligatoire. » ; « Veuillez saisir une adresse e-mail valide. » ; « Cette adresse e-mail est déjà utilisée. »                                                                                                                                                                                                                               |
| Changement de mot de passe  | Ancien mot de passe correct ; nouveau de 8 à 72 caractères et différent de l'ancien ; confirmation identique                                                                                                                                                                   | « L'ancien mot de passe est incorrect. » ; « Le nouveau mot de passe doit être différent de l'ancien. » ; « Les deux mots de passe ne sont pas identiques. »                                                                                                                                                                                              |
| Tous les formulaires        | Jeton CSRF valide ; formulaires de création : jeton à usage unique (double envoi)                                                                                                                                                                                               | Page 403 « Le formulaire a expiré ou est invalide… » ; « Ce formulaire avait déjà été envoyé : le client n'a pas été créé une deuxième fois. » ; « Ce formulaire a expiré. Vérifiez les informations, puis cliquez à nouveau sur « Enregistrer ». »                                                                                        |

Chaque erreur s'affiche sous le champ concerné, et un résumé en haut du formulaire (« ✖ N champs à corriger ») donne un lien vers chaque champ. Les mêmes limites sont appliquées par le navigateur (`required`, `maxlength`, `minlength`) et par le serveur, car elles viennent des mêmes constantes. Le script `php tests/formulaires_test.php` vérifie tout cela, en envoyant aussi des données qui contournent le navigateur.

---

## Étape 5 : Suppression logique et suppression définitive

- [X] Champ `deleted_at` présent sur les entités concernées
- [X] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [X] Les listes et les recherches ignorent les lignes supprimées
- [X] Suppression définitive réservée à l'administrateur
- [X] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

Partie 1 réalisée : la suppression logique des clients, produits/prestations et
commandes remplit `deleted_at`. Le gestionnaire et l'administrateur peuvent archiver
après confirmation ; l'utilisateur simple est refusé. Les données liées ne sont
pas supprimées en cascade : animaux, commandes, lignes et prix historiques restent
conservés. Archiver une commande ne change pas son statut.

Partie 2 réalisée : la corbeille (`/corbeille`) est réservée à l'administrateur.
Elle rassemble les clients, produits et commandes archivés, avec leur type, nom,
identifiant et date, par pages de 10. Les autres rôles reçoivent 403 ; un visiteur
est redirigé vers la connexion. La consultation ne modifie aucune donnée.
Les 20 contrôles du modèle de corbeille et 33 contrôles HTTP sur copie temporaire
passent ; les tests de suppression logique et des commandes passent toujours.

Partie 3 réalisée : seul l'administrateur peut supprimer définitivement un élément
déjà archivé, avec confirmation et jeton CSRF vérifiés côté serveur. Un client
possédant des animaux ou des commandes reste bloqué, même si ces références sont
archivées ; un produit utilisé dans une ligne de commande reste également bloqué.
Le blocage affiche un message clair et un POST direct reçoit 409. Pour une commande,
ses lignes sont effacées puis la commande, dans une transaction : un échec restaure
l'ensemble. Les clés étrangères `ON DELETE RESTRICT` restent actives.

Partie 4 réalisée : vérification finale du 11/12/26 avec 110 contrôles PHP de
suppression réussis (43 de suppression logique, 20 de corbeille et 47 de suppression
définitive), 99 contrôles HTTP sur copie temporaire et 380 contrôles de régression
sur les commandes. Les confirmations mal formées sont refusées ; la pagination
et les consultations ne modifient pas les données. Aucune erreur PHP n'a été
relevée pendant le parcours HTTP. Les README contiennent les commandes des tests
et le scénario de démonstration manuelle. La base du projet est restée intacte ;
aucune migration ni réinitialisation n'est nécessaire.

---

## Étape 6 : Tableau de bord

| Fonction                                     | Fait | Date     | Réalisé par (ETU 1, ETU 2 ou les deux) |
| -------------------------------------------- | ---- | -------- | ---------------------------------------- |
| Commandes du jour                            | [x]  | 11/12/26 | 4172                                     |
| Chiffre d'affaires                           | [x]  | 11/12/26 | 4172                                     |
| Commandes en attente                         | [x]  | 11/12/26 | 4172                                     |
| Choix de la période                         | [x]  | 11/12/26 | 4172                                     |
| Graphique d'évolution adapté à la donnée | [x]  | 11/12/26 | 4172                                     |
| Totaux identiques à ceux des listes         | [x]  | 11/12/26 | 4172                                     |

**Type de graphique choisi et justification :** un graphique en barres. Le chiffre d'affaires est un total par jour : chaque barre est une quantité séparée, et on compare facilement les hauteurs car l'axe commence à 0. Une courbe ferait croire qu'il existe des valeurs entre deux jours, et un camembert ne montre pas l'évolution dans le temps. Il y a une barre par jour jusqu'à 62 jours, puis par mois (jusqu'à environ 3 ans), puis par année, pour rester lisible. Un jour sans vente reste visible avec la valeur 0. Les mêmes chiffres sont disponibles en tableau sous le graphique.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
-- Chiffre d'affaires et nombre de ventes sur une période
SELECT COALESCE(SUM(l.quantity * l.unit_price), 0) AS revenue,
       COUNT(DISTINCT o.id) AS orders
FROM orders o
JOIN order_lines l ON l.order_id = o.id
WHERE o.deleted_at IS NULL
  AND o.status IN ('validated', 'delivered')
  AND o.created_at >= :from AND o.created_at < :to;
```

On compte les commandes validées et livrées : un brouillon n'est pas encore une vente, une commande annulée n'en est plus une. Le prix utilisé est celui enregistré dans la ligne au moment de la commande. La base garde les dates en UTC : `:from` et `:to` sont les minuits de Madagascar (UTC+3) convertis en UTC, sinon une commande passée à 01:00 serait comptée la veille.

**Vérification des totaux :** chaque chiffre du tableau de bord ouvre la liste des commandes avec les mêmes filtres, et la liste affiche le même total. Le script `php tests/dashboard_totaux.php` compare les deux sur 100 périodes tirées au hasard (907 contrôles réussis).

---

## Étape 7 : Profil et paramètres

- [X] Modification du nom et de l'e-mail
- [X] Changement de mot de passe avec saisie de l'ancien
- [X] Aucun champ « rôle » accepté dans une requête de profil
- [X] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** réussi. Le script `php tests/profil_role_test.php` crée un compte « utilisateur », puis envoie la requête de profil en ajoutant à la main `role=administrateur` et `id=3`. Le nom est bien modifié, mais le rôle reste « utilisateur » dans la base, le compte administrateur n'est pas touché, et la page réservée au gestionnaire répond toujours 403. Le contrôleur ne lit que `name` et `email`, l'id vient de la session, et la requête SQL ne touche jamais à la colonne `role`. Pour vérifier que le test est fiable, nous avons ajouté exprès une faille (rôle lu dans le formulaire) : le test a bien échoué, puis la faille a été retirée.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [X] Fil d'Ariane sur les écrans de détail et de formulaire
- [X] Retour arrière et rafraîchissement sans perte de contexte
- [X] Message de succès et d'erreur après chaque action
- [X] Indicateur de chargement ou retour visuel après une action
- [X] État « liste vide » avec consigne
- [X] Aucune trace technique affichée à l'utilisateur
- [X] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :** listes clients et produits (recherche, tri et pagination), fiches client et produit, formulaire client après erreur puis enregistrement. Essais réalisés dans Chrome sur une copie temporaire ; Retour, Avancer et Rafraîchir conservent le contexte, et le rafraîchissement après création n'ajoute aucun doublon.

Partie 1 réalisée : fil d'Ariane commun sur les fiches et formulaires clients,
produits, commandes, suppressions, profil, connexion et inscription. Les liens
conservent les filtres et la pagination des listes ; la page courante est identifiée
par `aria-current`. Les liens Annuler et le retour après suppression définitive
réutilisent le contexte de la liste. Le contexte correspond à la dernière liste
visitée dans la session, avec une mémorisation distincte par liste.

Vérification : 16 contrôles PHP et 58 contrôles HTTP sur copie temporaire réussis,
dont le rechargement d'une fiche et le retour après une erreur de formulaire.
Ces premiers essais portent sur les réponses HTTP et les liens ; les vérifications
réelles du navigateur sont réalisées dans la partie 2 ci-dessous.

Partie 2 réalisée : les recherches en direct sont annulées en quittant une liste,
et leurs réponses périmées sont ignorées. Au retour depuis l'historique, la liste
se synchronise avec son URL. Après une erreur de formulaire, une redirection vers
GET permet de conserver la saisie déjà soumise et les erreurs sans renvoi de POST.
Les états d'erreur restent liés à la session et au formulaire, sont limités à dix
et sont nettoyés après succès. Les mots de passe en sont exclus.

Vérification : 35 contrôles dans Chrome, 72 contrôles HTTP et 18 contrôles PHP
des états d'erreur réussis. La base temporaire confirme une seule création après
rafraîchissement. Les tests de navigation, des commandes, des suppressions et des
droits du profil passent toujours. Restent les messages et autres retours visuels.

Partie 3 réalisée : messages de succès et d'erreur identifiés par texte et icône,
avec focus sur le retour principal ; chargement et occupation du formulaire
signalés pendant l'envoi. La recherche annonce son chargement et sa fin ; un échec
affiche une consigne de reprise et conserve les résultats précédents. Les listes
vides et la corbeille donnent une consigne. Les erreurs prises en charge par Flight
affichent une page simple sans diagnostic technique, même si la base est indisponible ;
les détails sont conservés dans le journal PHP.

Vérification : 25 contrôles Chrome et 23 contrôles HTTP sur copies temporaires
réussis, dont le double envoi, la reprise après erreur réseau, la session expirée,
les listes vides et les erreurs serveur simulées. Les suites PHP existantes
passent toujours.

Partie 4 réalisée : vérification finale du 11/12/26, avec 524 contrôles PHP,
23 contrôles HTTP et 33 contrôles dans Chrome réussis sur copies temporaires.
Les essais confirment les retours visuels, la reprise après erreur, le retour
arrière, l'avance dans l'historique et le rafraîchissement d'une recherche.
Le rafraîchissement après création ne renvoie pas de POST ; la base temporaire
confirme une seule création malgré l'essai de double envoi. La syntaxe des fichiers
PHP et des scripts JavaScript de l'application a été vérifiée. Aucun correctif
fonctionnel supplémentaire n'a été nécessaire. L'étape 8 est terminée.

---

## Étape 9 : Design finalisé

- [X] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [X] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [X] Contraste du texte vérifié avec un outil (valeur mesurée : 6,03:1 au minimum, avec axe-core 4.10.2 sur 28 pages ou états ; norme : 4,5:1)
- [X] Affichage correct sur téléphone
- [X] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :**

Test réalisé le 12/12/26 avec une personne extérieure au binôme. Elle était connectée avec le compte « Utilisateur » (employé d'accueil), et on ne l'a pas aidée. Consigne : « Marie Rabe achète 2 boîtes de vermifuge et une consultation. Enregistre sa commande, puis valide-la. »

- **Résultat** : réussi. La commande est juste (2 × 12 000 + 30 000 = 54 000 Ar) et validée.
- **Le plus facile** : trouver qu'il fallait aller dans « Commandes ».
- **La difficulté** : elle a hésité sur la façon d'ajouter deux produits dans la même commande. Le formulaire ne montrait qu'une ligne, le bouton s'appelait « Ajouter une ligne » et rien n'expliquait qu'il faut une ligne par produit.
- **Suggestion de la personne** : aucune.

**Correction apportée :**

- une phrase d'aide : « Une ligne par produit ou prestation : choisissez-le, indiquez la quantité, puis cliquez sur « + Ajouter un produit » pour le suivant » ;
- le bouton s'appelle maintenant « + Ajouter un produit » ;
- les blocs sont numérotés « Produit 1 », « Produit 2 »…, et la numérotation se refait quand on retire un produit.

Correction vérifiée dans Chrome : ajout, retrait, commande à 54 000 Ar, page de modification, affichage sur téléphone. Le test a aussi été relancé avec une erreur ajoutée exprès, et il l'a bien détectée.

**Travail réalisé sur le design :**

- **Charte** : `docs/charte.md`. Elle décrit le logo (une patte avec une croix, `public/img/logo.svg`), le vert `#1b6b5a` comme couleur principale, le rouge `#b42318` comme accent réservé aux suppressions, et le ton des messages avec des exemples « À écrire / À éviter ».
- **Composants** : trois niveaux de boutons (vert, rouge, simple lien). Les liens et les champs sont homogènes sur toutes les pages, avec un contour vert de 3 px au clavier. Les boutons et les champs font 44 px de haut au minimum.
- **Contraste** : mesuré avec axe-core dans Chrome. Un seul défaut a été trouvé : « Précédent / Suivant » désactivés étaient à 2,36:1. Ils ont été corrigés à 6,11:1. Les éléments sans texte (bordures, contour, barres du graphique) dépassent tous 3:1. Le détail est dans `docs/maquettes/README.md`.
- **Téléphone** : 20 pages vérifiées à 320, 375 et 768 px de large, sans débordement. Le menu passe à la ligne, et les tableaux glissent avec une ombre qui indique la suite. Le prix des produits, qui était caché sur téléphone, est maintenant visible.

---

## Étape 10 : Jalon final et démonstration

- [X] Dépôt Git propre, avec un historique de commits lisible
- [X] `README` à jour (installation, lancement, comptes de démonstration)
- [X] `schema.sql` et `seed.sql` à jour
- [X] Maquettes et charte ajoutées au dépôt
- [X] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [X] S'inscrire, puis se connecter
- [X] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [X] Créer une commande de deux lignes pour ce client
- [X] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [X] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [X] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [X] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [X] Changer son mot de passe en saisissant l'ancien

Le scénario suit le guide « Démonstration » du `README` de `flightphp-2`, sur une base recréée avec `php database/init.php --reset`. Nous l'avons joué en entier, puis rejoué automatiquement dans Chrome : 14 contrôles sur 14 réussis. Par exemple, la commande de 54 000 Ar apparaît avec le même montant dans le tableau de bord et dans la liste filtrée.

**Adresse du dernier commit :** [https://github.com/rakotomalalacarlos14-art/VetCare-App/commit/a34bcde](https://github.com/rakotomalalacarlos14-art/VetCare-App/commit/a34bcde)

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape                      | Outil utilisé       | Demande faite (résumée)                                                                                                                                                                         | Vérification effectuée                                                                                                                                                                                                                                                                           | Modifications apportées au résultat                                                                                                                                                                                                                                                                                                                                                    |
| --------------------------- | -------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 8 — partie 2               | ChatGPT Codex        | Aide à la gestion de l'historique et du rafraîchissement après recherche ou erreur de formulaire                                                                                               | Contexte des listes conservé, absence de double création et mots de passe exclus des états d'erreur                                                                                                                                                                                             | Redirection des erreurs vers GET et annulation des recherches périmées                                                                                                                                                                                                                                                                                                                 |
| 8 — partie 1               | ChatGPT Codex        | Aide à l'ajout d'un fil d'Ariane commun et de liens de retour conservant le contexte des listes                                                                                                  | Repères sur les détails et formulaires, filtres et pagination conservés dans les liens, noms échappés                                                                                                                                                                                         | Partie limitée aux repères et liens ; bouton Retour et autres retours à l'utilisateur à poursuivre                                                                                                                                                                                                                                                                                   |
| 5 — partie 2               | ChatGPT Codex        | Aide à la création de la corbeille administrateur avec liste paginée                                                                                                                           | Accès administrateur autorisé ; accès utilisateur et gestionnaire refusés (403) ; liste vide, pagination et conservation des données vérifiées                                                                                                                                              | Consultation des éléments archivés uniquement ; suppression définitive à poursuivre                                                                                                                                                                                                                                                                                                 |
| 5 — partie 1               | ChatGPT Codex        | Aide au développement de la suppression logique avec confirmation                                                                                                                                | 43 contrôles PHP de suppression logique réussis ; utilisateur simple refusé ; animaux, commandes, lignes et prix historiques conservés                                                                                                                                                         | Périmètre limité à la suppression logique ; corbeille et suppression définitive à poursuivre                                                                                                                                                                                                                                                                                       |
| 2 — statuts et annulation  | ChatGPT Codex        | Aide au développement de la validation, de la livraison et de l'annulation des commandes, avec génération du code et des tests                                                                 | Tests automatisés réussis : transitions autorisées, refus selon le rôle et protection CSRF                                                                                                                                                                                                     | Ajout d'une confirmation d'annulation et du verrouillage des commandes livrées ou annulées                                                                                                                                                                                                                                                                                             |
| 8 — parties 3 et 4         | ChatGPT Codex        | Aide aux messages de succès et d'erreur, à l'indicateur de chargement, aux listes vides et à la page d'erreur sans détail technique, puis vérification finale de l'étape                    | 25 contrôles Chrome et 23 contrôles HTTP (double envoi, erreur réseau, session expirée, listes vides, erreurs serveur simulées) ; vérification finale : 524 contrôles PHP, 23 HTTP et 33 dans Chrome                                                                                        | Messages précisés : « ✔ Succès : » ou « ✖ Erreur : » écrit en plus de la couleur, erreurs annoncées tout de suite aux lecteurs d'écran (`role="alert"`), listes vides annoncées aussi. Aucune correction de fonctionnement n'a été nécessaire à la vérification finale                                                                                               |
| 5 — partie 3               | ChatGPT Codex        | Aide à la suppression définitive réservée à l'administrateur, avec protection des données liées                                                                                            | 47 contrôles PHP de suppression définitive ; client ayant des animaux ou des commandes bloqué (409 sur un POST direct) ; lignes et commande effacées dans une transaction, restaurées en cas d'échec                                                                                         | Blocage choisi plutôt qu'un effacement en cascade : les contraintes `ON DELETE RESTRICT` restent actives. Texte de la corbeille corrigé (il disait que les éléments restaient seulement consultables), colonne « Action » ajoutée, règle documentée dans `database/modele.md`                                                                                               |
| 2 — création et affichage | ChatGPT Codex        | Aide à la création et à la modification des commandes avec plusieurs lignes, puis à la liste et au détail avec le calcul des totaux                                                          | Un second utilisateur reçoit 403 sur la commande d'un autre, même par un POST direct ; 380 contrôles PHP et 98 contrôles HTTP sur une copie temporaire                                                                                                                                         | Liens corrigés dans un second temps : le menu menait à « Nouvelle commande » et la page d'erreur renvoyait vers les clients ; ils mènent maintenant à la liste des commandes. Fil d'Ariane et lien « Annuler » ajoutés au formulaire. La vérification dans le navigateur, laissée à faire, a été réalisée ensuite (démonstration et test avec une personne extérieure) |
| 2 — schéma                | ChatGPT Codex        | Aide à l'adaptation du schéma des commandes, avec génération de la migration et de ses tests                                                                                                  | Tests automatisés réussis sur des bases temporaires : conversion des statuts, conservation des données et seconde exécution                                                                                                                                                                    | Migration des anciens statuts français vers les codes demandés sans réinitialiser la base                                                                                                                                                                                                                                                                                             |
| 1                           | Claude (Claude Code) | Écrire la liste, le détail, la création et la modification des produits, avec les droits par rôle                                                                                             | Tests HTTP : utilisateur refusé (403) sur création et modification, même par curl ; prix « 12,5 » et « -5 » refusés ; envoi sans jeton CSRF refusé ; `<script>` affiché comme du texte ; valeurs vérifiées dans la base                                                              | Une règle CSS cassée par l'IA a été repérée et corrigée ; une prestation est toujours enregistrée sans stock                                                                                                                                                                                                                                                                     |
| 7                           | Claude (Claude Code) | Écrire la page profil (nom, e-mail, mot de passe avec l'ancien) et un script de test du rôle                                                                                                    | Tests HTTP : ancien mot de passe faux refusé, nouveau trop court refusé, e-mail d'un autre compte refusé, sans jeton CSRF refusé, connexion possible avec le nouveau mot de passe ; script de test relancé avec une faille ajoutée exprès pour voir qu'il échoue                           | Ajout de la règle « nouveau mot de passe différent de l'ancien » et du changement d'identifiant de session après le changement de mot de passe                                                                                                                                                                                                                                      |
| 3                           | Claude (Claude Code) | Écrire le tri, la recherche avec délai, les filtres, la conservation dans l'adresse, le message « aucun résultat » et un script de test avec beaucoup de lignes                              | Tests HTTP (tri sur toutes les pages, valeurs piégées ignorées, `%` et `_` cherchés tels quels, injection SQL et XSS sans effet) ; test dans Chrome : 4 lettres tapées vite = 1 seule requête envoyée ; mesures avec et sans index                                                      | Ajout de deux index après la mesure ; message « aucun résultat » simplifié ; filtre de statut et tri de la liste des commandes ajoutés ensuite (voir les lignes 6 et « 3 — tri des commandes »)                                                                                                                                                                                 |
| 4                           | Claude (Claude Code) | Vérifier et compléter les formulaires : résumé des erreurs avec liens, saisie conservée, jeton à usage unique contre le double envoi, limites identiques navigateur/serveur, script de test | Tests dans Chrome (focus sur le résumé, liens vers les champs) ; 5 envois simultanés = 1 seul enregistrement ; envois qui contournent le navigateur (nom de 10 000 caractères, mot de passe de 90 caractères) ; chaque test relancé avec une faille ajoutée exprès pour voir qu'il échoue | Faille trouvée et corrigée : bcrypt ignore la fin d'un mot de passe au-delà de 72 octets, donc refus au-delà de 72 caractères ; une erreur dans le test lui-même (`location()` lisait une variable vide) repérée et corrigée                                                                                                                                                  |
| 6                           | Claude (Claude Code) | Écrire le tableau de bord (commandes du jour, chiffre d'affaires, commandes en attente, choix de la période, graphique), les filtres de la liste des commandes et un script de test des totaux  | Commandes placées juste avant et après minuit, heure de Madagascar ; dates inversées ou impossibles refusées ; chaque chiffre comparé à la liste dans Chrome avec 3 000 commandes ; 5 erreurs ajoutées exprès dans le code, toutes détectées par le test                                 | Droits corrigés : l'IA avait ouvert la page à tous les utilisateurs connectés, alors que notre tableau des droits la réserve au gestionnaire et à l'administrateur ; montant total de la liste caché à l'utilisateur pour la même raison                                                                                                                                         |
| 3 — tri des commandes      | Claude (Claude Code) | Ajouter le tri par colonne à la liste des commandes (numéro, client, auteur, statut, date, total), en gardant les filtres                                                                       | 581 contrôles dans `tests/tri_commandes.php`, sur 47 commandes avec des égalités volontaires : chaque colonne dans les deux sens, ordre respecté d'une page à l'autre, aucune commande en double ou oubliée, tri et filtre de statut ensemble                                              | Statut trié dans l'ordre du métier (brouillon, validée, livrée, annulée) et non par ordre alphabétique ; tri par défaut : date, la plus récente d'abord                                                                                                                                                                                                                          |
| Réparations après fusion  | Claude (Claude Code) | Trouver pourquoi des fonctions ne marchaient plus après la fusion de la branche de l'étape 8, puis les réparer                                                                                 | Tous les scripts de tests relancés après la fusion : deux pannes trouvées (filtres de la liste des commandes effacés, création de clients et de produits impossible car le jeton du formulaire manquait) ; contrôle ajouté pour que la perte des filtres soit détectée à l'avenir        | Réparations limitées aux lignes perdues, sans toucher au travail de l'étape 8 ; tests relancés en entier avant la fusion dans `dev`                                                                                                                                                                                                                                                |
| 9                           | Claude (Claude Code) | Adapter l'affichage au téléphone, homogénéiser les boutons, liens et champs, mesurer le contraste, dessiner le logo et écrire la charte                                                      | 20 pages vérifiées dans Chrome à 320, 375 et 768 px (aucun débordement, cibles de 44 px) ; contraste mesuré avec axe-core sur 28 pages ou états                                                                                                                                              | Défaut trouvé et corrigé : « Précédent / Suivant » désactivés à 2,36:1 ; une règle CSS existante cachait le prix des produits sur téléphone, elle a été remplacée par des tableaux qui glissent                                                                                                                                                                          |
| 10                          | Claude (Claude Code) | Mettre à jour le README (tests, organisation des fichiers, guide de démonstration) et compléter la note de recherche (tableau de bord, profil, retour utilisateur, design)                     | Guide de démonstration rejoué dans Chrome sur une base neuve (14/14) ; chaque source de la note ouverte pour vérifier qu'elle existe et dit bien ce qui est écrit ; chaque phrase sur VetCare comparée au code                                                                                | Deux phrases de la note corrigées car elles ne correspondaient pas au code ; points faibles signalés comme « laissés ouverts » (changement d'e-mail sans mot de passe, persona non vérifié, pas de tri par cartes)                                                                                                                                                                |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

À l'étape 6, l'IA a ouvert le tableau de bord à **tous les utilisateurs connectés**. Or notre tableau des droits du niveau 1 le réserve au gestionnaire et à l'administrateur : un simple employé n'a pas à voir le chiffre d'affaires. Nous l'avons repéré en relisant la route et en la comparant à ce tableau des droits. Correction : la route est protégée côté serveur (403 pour l'utilisateur), le lien du menu est caché, et le montant total de la liste des commandes est caché à l'utilisateur pour la même raison. Leçon : l'IA écrit du code qui marche, mais elle ne connaît pas nos règles de droits si on ne les vérifie pas nous-mêmes.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

**L'heure enregistrée et l'heure affichée.** La base SQLite enregistre les dates en heure universelle (UTC), alors qu'à Madagascar il est 3 heures de plus. Une commande passée à 1 h du matin chez nous est donc enregistrée la veille à 22 h. Si on compte « les commandes du jour » directement avec les dates de la base, cette commande tombe le mauvais jour. Il faut donc calculer le début et la fin de la journée à l'heure de Madagascar, les convertir en UTC, puis chercher entre ces deux bornes. À l'affichage, on fait l'inverse : on ajoute 3 heures. Nous l'avons vérifié avec des commandes placées juste avant et juste après minuit.

---

## Journal de séance

Une ligne par séance de travail.

| Date       | Durée                                                  | Réalisé                                                                                                                                                                                                                                                                                     | Reste à faire                                                        | Blocages                                                                                                                                                                                          |
| ---------- | ------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 11/12/2026 | Toute la journée, de 7 h 50 à 22 h 40 avec des pauses | 4172 : produits, profil, tri, recherche et filtres, formulaires complets, tableau de bord, design (téléphone, composants, contraste, logo et charte), README. 4124 : commandes et lignes, statuts, suppression logique, corbeille et suppression définitive, fil d'Ariane, retours visuels | Note de recherche, test avec une personne extérieure, démonstration | Après la fusion de l'étape 8, les filtres de la liste des commandes avaient disparu et la création de clients et de produits était bloquée ; repéré en relançant les tests, puis corrigé |
| 12/12/2026 | Environ 1 h 30                                          | Note de recherche complétée ; test « prendre une commande » avec une personne extérieure, puis formulaire de commande corrigé ; démonstration répétée ; avancement rempli                                                                                                           | Fini                                                                  | Trouver une personne extérieure pour le test                                                                                                                                                     |

---

## Répartition globale du travail

| Membre          | Principales contributions                                                                                                                                                                                                                                                                                                               |
| --------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Membre 1 (4172) | Produits et catégories ; tri, recherche et filtres ; formulaires complets (résumé des erreurs, jeton contre le double envoi) ; tableau de bord et graphique ; profil ; design (téléphone, composants, contraste, logo, charte) ; README ; note de recherche ; réparations après la fusion ; correction après le test extérieur |
| Membre 2 (4124) | Commandes et lignes de commande (schéma, migration, création, statuts, annulation) ; suppression logique, corbeille et suppression définitive ; navigation (fil d'Ariane, retour arrière, rafraîchissement) et retours à l'utilisateur (messages, chargement, listes vides, page d'erreur)                                        |

---

## Bilan du binôme

**Points réussis :** toutes les étapes du niveau 2 fonctionnent, et 14 scripts de tests automatiques passent. Les chiffres du tableau de bord sont identiques à ceux de la liste des commandes. La personne extérieure a réussi à prendre une commande sans aide.

**Difficultés principales du projet :** travailler à deux en même temps sur les mêmes fichiers : une fusion a effacé du travail sans conflit visible, et seuls les tests l'ont montré. Le décalage entre l'heure UTC de la base et l'heure de Madagascar. Trouver une personne extérieure pour le test.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** une route peut être protégée selon le rôle, et cacher un lien ne suffit pas. Après un POST, on redirige vers un GET pour éviter le double envoi au rafraîchissement. Les filtres et le tri se gardent dans l'adresse (`?statut=…&tri=…`). Le tri et la pagination se font en SQL, avec une liste blanche de colonnes. La suppression logique utilise `deleted_at`, et les clés étrangères protègent les données liées.

**Points à reprendre avec l'enseignant :** faut-il redemander le mot de passe pour changer l'adresse e-mail (point laissé ouvert dans la note de recherche) ? Notre persona est une hypothèse, sans entretien avec une vraie clinique : est-ce suffisant ? Les dates des fiches clients et produits sont encore affichées en heure UTC.
