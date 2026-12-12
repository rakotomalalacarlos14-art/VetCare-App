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
| 3 | Préférences de l'utilisateur | À faire | — |
| 4 | Gestion de la perte de connexion | À faire | — |
| 5 | Contrôle qualité final | À faire | — |
| 6 | Jalon final du niveau 3 et démonstration | À faire | — |

La corbeille, la purge réservée à l’administrateur et sa journalisation existent déjà
dans le niveau 3-1. La restauration, ses règles sur les données liées et sa
journalisation sont maintenant intégrées et vérifiées dans `flightphp-3-2/`.
Les étapes 1 et 2 sont terminées ; les étapes 3 à 6 restent à faire.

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
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [ ] | … | … |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [ ] | … | … |
| Activation et désactivation des notifications | [ ] | … | … |
| Préférences enregistrées côté serveur | [ ] | … | … |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [ ] | … | … |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

…

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [ ] | … | … |
| Saisie du formulaire conservée après l'échec | [ ] | … | … |
| Bouton pour réessayer | [ ] | … | … |
| Détection de l'état en ligne ou hors ligne | [ ] | … | … |
| Aucun doublon créé lorsque l'utilisateur réessaie | [ ] | … | … |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

…

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

…

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [ ] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** …

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| … | … | … | … | … |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

…

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

…

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| … | … | … | … | … |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
