# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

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

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [x] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** aucun point bloquant : les 14 scripts de tests et la démonstration complète passent sur une base neuve. Deux points connus sont repris dans cette partie : le changement d'adresse e-mail ne demande pas de vérification (traité à l'étape 2), et les dates des fiches clients et produits restent affichées en heure UTC. Le niveau 3-1 repart d'une copie du niveau 2 dans `flightphp-3-1/`.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 12/12/26 |
| 2 | Vérification de l'adresse e-mail | Terminé | 12/12/26 |
| 3 | Journal des actions sensibles | Terminé | 12/12/26 |
| 4 | Historique des changements de statut des commandes | Terminé | 12/12/26 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 12/12/26 |
| 6 | Jalon de la partie 1 | Terminé | 12/12/26 |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 12/12/26 | 4172 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 12/12/26 | 4172 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 12/12/26 | 4172 |
| Page de saisie du nouveau mot de passe | [x] | 12/12/26 | 4172 |
| Jeton à usage unique, invalidé après emploi | [x] | 12/12/26 | 4172 |
| Message identique que le compte existe ou non | [x] | 12/12/26 | 4172 |
| Limite du nombre de demandes par adresse ou par période | [x] | 12/12/26 | 4172 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : **30 minutes**. OWASP demande seulement que le jeton expire « after an appropriate period », sans donner de durée : c'est donc notre choix, et nous le signalons comme point ouvert. 30 minutes suffisent pour ouvrir l'e-mail et choisir un mot de passe. Un lien oublié dans une boîte de réception ou retrouvé plus tard ne sert plus à rien. La durée est une constante (`PasswordResetModel::LIFETIME_MINUTES`), facile à changer.
- Jeton stocké en clair ou haché, avec la raison : **haché** (empreinte SHA-256). OWASP demande de stocker les jetons « in a secure manner », comme les mots de passe. Si la base est volée, les empreintes ne permettent pas de reconstruire les liens. Le jeton lui-même est tiré au hasard avec `random_bytes` (32 octets), il est donc impossible à deviner. C'est pour ça qu'un hachage rapide (SHA-256) suffit ici, alors qu'un mot de passe choisi par une personne demande un hachage lent (bcrypt).
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : **simulé**. Chaque e-mail est ajouté au fichier `storage/mails.log`, que l'on ouvre pendant la démonstration. L'application marche sans connexion Internet et sans mot de passe de messagerie dans le code. L'adresse du lien vient de la configuration (`APP_URL`) et non de l'en-tête `Host` de la requête, comme le recommande OWASP contre l'injection d'en-tête Host.

**Sources :** OWASP, *Forgot Password Cheat Sheet*, sections « Introduction », « Forgot Password Request », « General Security Practices » et « URL Tokens » : <https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet.html>

**Autres règles appliquées :**
- même message, que le compte existe ou non ;
- au plus 3 demandes par compte toutes les 15 minutes, avec toujours le même message ;
- après le changement, les autres liens du compte sont annulés ;
- l'utilisateur n'est pas connecté automatiquement ;
- la page du lien demande au navigateur de ne pas transmettre son adresse (`Referrer-Policy: no-referrer`).

**Points laissés ouverts :**
- la limite compte les demandes par adresse, pas par adresse IP ;
- une demande pour un compte existant prend un peu plus de temps (écriture du jeton et de l'e-mail), alors qu'OWASP recommande un temps de réponse identique ;
- les sessions déjà ouvertes sur un autre appareil restent connectées après la réinitialisation, alors qu'OWASP propose de les fermer.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le lien de réinitialisation remplace le mot de passe : celui qui l'a peut prendre le compte.
S'il expire, un lien resté dans une boîte mail, un historique ou une capture d'écran devient inutile après 30 minutes.
S'il ne sert qu'une fois, quelqu'un qui le retrouve après usage ne peut pas changer le mot de passe une seconde fois.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 12/12/26 | 4172 |
| Lien de vérification envoyé à l'inscription | [x] | 12/12/26 | 4172 |
| Renvoi possible du lien | [x] | 12/12/26 | 4172 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 12/12/26 | 4172 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 12/12/26 | 4172 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 12/12/26 | 4172 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Un compte dont l'adresse n'est pas vérifiée peut se connecter, mais il n'a accès qu'à la page « Vérifiez votre adresse e-mail » (avec le bouton « Renvoyer le lien »), à son profil et à la déconnexion. Les clients, produits, commandes, le tableau de bord et la corbeille sont bloqués.

Pourquoi : les fiches clients contiennent des données personnelles (nom, téléphone, adresse). Une personne pourrait créer un compte avec l'adresse de quelqu'un d'autre ; tant qu'elle n'a pas prouvé que l'adresse est la sienne, elle ne doit rien voir. Le profil reste ouvert pour corriger une adresse mal tapée.

Le blocage est fait côté serveur, dans la fonction `allow()` qui protège chaque route : taper l'adresse d'une page à la main ou envoyer un formulaire directement ne le contourne pas. Le menu n'affiche plus les pages bloquées.

**Autres choix :**
- lien valable **24 heures**, à usage unique, jeton haché (SHA-256) comme à l'étape 1. Il dure plus longtemps qu'un lien de réinitialisation, car il ne donne pas accès au compte et on n'ouvre pas toujours ses e-mails tout de suite ;
- renvoi limité à **3 liens par 15 minutes**, comme à l'étape 1 ;
- **changement d'adresse** : il faut retaper le mot de passe actuel. Un lien part vers la nouvelle adresse, l'ancienne reste active (connexion comprise) jusqu'au clic, et un avertissement est envoyé à l'ancienne adresse. Si la nouvelle adresse est prise par un autre compte entre-temps, la confirmation est refusée ;
- les comptes de démonstration sont déjà vérifiés dans `seed.sql`.

**Source :** OWASP, *Authentication Cheat Sheet*, sections « Require Re-authentication for Sensitive Features » et « Changing A User's Registered Email Address » : <https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html>

**Test :** `php tests/verification_email.php`, 46 contrôles sur une base temporaire. Le test a été relancé avec 6 erreurs ajoutées exprès dans le code : 5 sont détectées directement. La 6ᵉ (lien réutilisable) est bloquée par une deuxième protection dans la base ; en cassant les deux protections, le test échoue bien.

**Point laissé ouvert :** une adresse en attente de confirmation n'est pas réservée. Quelqu'un d'autre peut s'inscrire avec elle pendant ce temps ; la confirmation est alors refusée avec un message clair.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 12/12/26 | 4124 |
| Connexions échouées enregistrées | [x] | 12/12/26 | 4124 |
| Suppressions (logiques et définitives) enregistrées | [x] | 12/12/26 | 4124 |
| Changements de rôle enregistrés | [x] | 12/12/26 | 4124 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 12/12/26 | 4124 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 12/12/26 | 4124 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 12/12/26 | 4124 |

Partie 1 : table `audit_logs`, modèle `AuditLogModel` et migration pour les bases
existantes ajoutés. Le journal conserve le code d'action, l'acteur éventuel, le type
et l'identifiant de la cible, et la date UTC. Aucun champ de contenu libre.
Les références des cibles restent après leur suppression définitive.
Vérification : 19 contrôles du journal et 380 contrôles de régression réussis ;
migration exécutée deux fois sur une base temporaire sans erreur.
L'enregistrement dans les actions et l'écran administrateur sont traités dans les parties suivantes.

Partie 2 : connexions échouées et suppressions reliées au journal. Un échec de
connexion garde seulement l'identifiant du compte visé s'il existe ; l'acteur reste
inconnu. Les suppressions réussies conservent l'acteur et la cible. Suppression et
trace sont validées ensemble ; un échec du journal annule aussi la suppression.
Les refus d'autorisation et les suppressions bloquées ne créent pas de trace de succès.
Vérification : 28 contrôles des actions, 19 du modèle de journal et 400 contrôles
de régression réussis ; syntaxe des trois fichiers PHP modifiés vérifiée.
Les changements de rôle et l'écran administrateur sont décrits dans les parties suivantes.

Partie 3 : ajout d'une commande locale de changement de rôle, car le profil
ne permet pas cette opération. Le modèle relit en base le rôle de l'administrateur
indiqué et valide le nouveau rôle. Changement et trace sont enregistrés dans une
transaction commune. Un rôle identique ne crée pas de trace ; le dernier
administrateur ne peut pas perdre son rôle. La commande est réservée à
l'opérateur ayant déjà accès au serveur ; elle n'est pas une authentification Web.
Vérification : 19 contrôles des rôles, 447 contrôles précédents et 6 parcours
de la commande locale sur base temporaire réussis. L'écran du journal et sa validation
sont décrits dans les parties suivantes.

Partie 4 : écran `/admin/journal` réservé à l'administrateur, accessible depuis
le menu. Liste de 20 événements par page, triés par date puis identifiant
décroissants, avec filtres combinables par action, utilisateur et jour UTC.
Le filtre utilisateur retrouve l'acteur ou le compte ciblé. Les liens de pagination
conservent les filtres ; les valeurs invalides sont refusées avec un message.
Vérification : 25 contrôles des filtres et de la pagination, 466 contrôles
précédents et 22 contrôles HTTP sur base temporaire réussis, dont les refus 403
pour les deux rôles non administrateurs et l'échappement HTML du nom de l'acteur.
La vérification finale est détaillée ci-dessous.

Partie 5 : vérification finale du 12/12/26. Les 13 suites autonomes totalisent
615 contrôles PHP réussis, dont 91 dédiés au journal. Les tests de compte existants
passent également : 31 contrôles de réinitialisation et 46 de vérification d'e-mail.
Les 34 contrôles HTTP sur base temporaire couvrent les accès, filtres, pagination,
valeurs invalides et l'échappement HTML, puis la création réelle des traces de
connexion échouée, d'archivage et de purge. La commande locale produit la trace
du changement de rôle ; la cible purgée reste consultable dans le journal.
Des valeurs sentinelles soumises comme mot de passe, jeton et e-mail de client
sont absentes des lignes du journal et de leur affichage. La syntaxe PHP est valide.
Aucun correctif supplémentaire nécessaire ; l'étape 3 est terminée.

Limite : les modifications SQL directes contournent les modèles et ne sont pas
journalisées. Pour changer un rôle, utiliser la commande locale prévue.

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| `login_failed` | Repérer les tentatives de connexion échouées sans stocker les identifiants saisis ni les mots de passe |
| `archive` | Identifier qui a retiré un élément des listes, quelle cible et à quelle date |
| `purge` | Conserver la trace d’un effacement définitif même après disparition de la cible |
| `role_changed` | Identifier l’administrateur à l’origine d’un changement de droits et le compte concerné |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 12/12/26 | 4124 |
| Enregistrement automatique à chaque changement de statut | [x] | 12/12/26 | 4124 |
| Affichage chronologique dans le détail d'une commande | [x] | 12/12/26 | 4124 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 12/12/26 | 4124 |

Partie 1 : table `order_status_history` et migration ajoutées. Chaque transition
réussie de `OrderModel::changeStatus()` inscrit la commande, les deux statuts,
l'auteur et la date UTC dans la même transaction. Un refus ou un double envoi
ne crée aucun événement ; un échec de l'historique annule le changement de statut.
Aucun événement passé n'est inventé à la migration. L'archivage conserve l'historique ;
la purge le retire avec la commande, tout en gardant l'événement `purge` dans
le journal des actions. Les règles de transition existantes sont conservées.
Vérification : 22 nouveaux contrôles et 615 contrôles existants réussis ; syntaxe
PHP vérifiée et migration exécutée deux fois sur une base temporaire.
L'affichage chronologique et la vérification finale sont décrits ci-dessous.

Partie 2 : la fiche commande affiche les changements du plus ancien au plus
récent, avec les deux statuts en français, le nom de l'auteur, son identifiant
et la date et l'heure UTC. L'identifiant d'événement départage les dates identiques.
Un auteur supprimé est signalé sans perdre l'événement ; une commande sans
événement affiche un message qui précise l'absence de données antérieures.
Vérification : 643 contrôles PHP (dont 28 de l'historique) et 16 contrôles HTTP
sur une base temporaire réussis. Les essais HTTP couvrent la création réelle
des événements, l'ordre d'affichage, l'échappement HTML, les doubles envois,
les commandes absentes ou archivées et la séparation des historiques.
La syntaxe des trois fichiers PHP modifiés est valide.
Vérification finale du 12/12/26 réussie : les 21 scripts de tests du niveau 3-1
passent sur une copie temporaire et une base recréée. Ils totalisent 2 272 contrôles,
dont les 290 de la matrice des transitions et les 28 de l'historique. Les 50 contrôles
HTTP supplémentaires du journal et de l'historique passent également. Les 76 fichiers
PHP et les deux scripts JavaScript contrôlés ont une syntaxe valide. Aucun correctif
nécessaire ; l'étape 4 est terminée.

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| Brouillon (`draft`) | Validée (`validated`) | Utilisateur auteur, gestionnaire ou administrateur |
| Validée (`validated`) | Livrée (`delivered`) | Utilisateur auteur, gestionnaire ou administrateur |
| Brouillon ou validée | Annulée (`cancelled`) | Gestionnaire ou administrateur |
| Livrée ou annulée | Aucun | Aucun |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Réussi : page 400 « Ce lien de réinitialisation a expiré », avec un lien « Demander un nouveau lien » ; le formulaire envoyé quand même est refusé et le mot de passe ne change pas |
| Jeton de réinitialisation déjà utilisé | Refusé | Réussi : page 400 « Ce lien a déjà servi », le mot de passe reste celui choisi ; les autres liens du compte sont annulés ; 5 envois simultanés du même lien : 1 seul réussit |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Réussi : texte identique, mot pour mot, pour une adresse connue et inconnue ; aucun e-mail ni jeton créé pour l'adresse inconnue |
| Plusieurs demandes rapprochées | Limite appliquée | Réussi : 3 e-mails au plus en 15 minutes ; la 4ᵉ demande (et la même adresse en majuscules) n'envoie rien et affiche le même message ; 16 minutes plus tard, une demande est de nouveau acceptée |
| Accès au journal avec un compte non administrateur | Refus (403) | Réussi : accès direct à `/admin/journal` refusé avec 403 pour les comptes utilisateur et gestionnaire ; accès administrateur accepté (HTTP sur base temporaire) |
| Changement de statut non autorisé par un utilisateur | Refus | Réussi : modification de la commande d’un autre auteur et annulation par un simple utilisateur refusées (403) ; transitions impossibles refusées (409), sans changement de statut ni nouvel événement ; matrice de 290 contrôles et suite d’historique réussies |

**Autres tests réalisés :**

Validation globale du 12/12/26 : 21 scripts réussis, soit 2 272 contrôles (2 213
contrôles chiffrés et 59 vérifications de formulaires et de profil), plus 50 contrôles
HTTP supplémentaires. La base a été recréée depuis `schema.sql` et `seed.sql` dans
une copie temporaire. Le test de performance utilise 50 000 clients et 20 000
produits : cas le plus lent mesuré à 39,2 ms pour un objectif inférieur à 200 ms.
Les empreintes des 205 fichiers du projet sont identiques avant et après cette
vérification : aucun fichier du projet ni sa base n’a été modifié par les tests.

Les quatre premiers tests du tableau sont automatisés dans `php tests/mot_de_passe_oublie.php` (31 contrôles). Le script crée une base temporaire et lance son propre serveur : la base du projet n'est pas touchée.

En plus :
- **Mot de passe oublié** :
  - le jeton est stocké haché (SHA-256), jamais en clair ;
  - un jeton inventé, trop court ou envoyé sous forme de tableau est refusé ;
  - un envoi sans jeton CSRF est refusé (403) ;
  - après le changement, l'ancien mot de passe ne marche plus ;
  - la page du lien n'envoie pas son adresse aux autres sites (`Referrer-Policy: no-referrer`).
- **Vérification de l'e-mail** (`php tests/verification_email.php`, 46 contrôles) :
  - 8 pages protégées bloquées avant vérification, ainsi qu'une création de client envoyée directement ;
  - renvoi du lien limité à 3 par 15 minutes ;
  - liens expirés, déjà utilisés ou inventés refusés ;
  - changement d'adresse refusé sans le mot de passe actuel ;
  - ancienne adresse gardée jusqu'au clic, avec un avertissement envoyé à l'ancienne adresse ;
  - adresse prise par un autre compte entre-temps refusée.
- **Fiabilité des tests** : chaque script a été relancé avec des erreurs ajoutées exprès dans le code (5 pour le mot de passe oublié, 6 pour la vérification de l'e-mail) pour vérifier qu'il les repère.

---

## Étape 6 : Jalon de la partie 1

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit :** [ec6014c — docs: finalise le suivi du niveau 3 partie 1](https://github.com/rakotomalalacarlos14-art/VetCare-App/commit/ec6014ccfbda5c2ecf61ca0fd3c452b77cf10089)

C'est le dernier commit qui modifie `flightphp-3-1/` (README à jour). Le dernier
changement de code est le commit [1d5d089](https://github.com/rakotomalalacarlos14-art/VetCare-App/commit/1d5d0895b39a9332e4959d8778ba31888db43b41).
Le tout a été fusionné dans `dev` avec la pull request n° 12. Les fonctions
sont démontrables avec les comptes et l’envoi simulé décrits dans le README ; les
parcours ont été validés par les tests, sans prétendre à une nouvelle démonstration
collective du binôme.

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 | Claude (Claude Code) | Écrire le mot de passe oublié : demande de lien, jeton haché qui expire, e-mail simulé, page du nouveau mot de passe, limite des demandes, script de test | Script `tests/mot_de_passe_oublie.php` (31 contrôles sur une base temporaire) ; 5 envois simultanés du même lien = 1 seul succès ; 5 erreurs ajoutées exprès dans le code, toutes détectées par le test ; messages comparés pour une adresse connue et inconnue | Durée de 30 minutes gardée comme choix du binôme car OWASP ne fixe pas de durée ; adresse du lien prise dans la configuration et non dans la requête ; points ouverts notés (limite par adresse, temps de réponse, sessions déjà ouvertes) |
| 2 | Claude (Claude Code) | Écrire la vérification de l'adresse e-mail : lien à l'inscription, accès limité avant vérification, renvoi du lien, changement d'adresse confirmé par lien, script de test | Script `tests/verification_email.php` (46 contrôles sur une base temporaire) ; 6 erreurs ajoutées exprès, toutes repérées (une seule grâce à la deuxième protection) ; essais par HTTP de chaque page bloquée, même par un envoi direct | Mot de passe actuel exigé pour changer d'adresse (point ouvert de la note de recherche du niveau 2) ; le test du rôle du niveau 2 (`profil_role_test.php`) adapté, car un compte neuf doit maintenant confirmer son adresse ; guide de démonstration du README complété |
| 3 | ChatGPT Codex | Écrire le journal des actions sensibles : table et migration, traces des connexions échouées, des suppressions et des changements de rôle, page `/admin/journal` paginée avec filtres, scripts de test | Scripts `tests/audit-log.php` (19 contrôles), `audit-actions.php` (28), `audit-roles.php` (19) et `audit-list.php` (25) ; 34 contrôles HTTP sur une base temporaire (refus 403 pour l'utilisateur et le gestionnaire, filtres, pagination, échappement HTML) ; valeurs « pièges » envoyées comme mot de passe, jeton et e-mail, puis recherchées dans le journal : absentes | Fil d'Ariane de la page du journal corrigé après une erreur 500 (voir l'exemple ci-dessous) ; changement de rôle fait par une commande locale (`bin/change-role.php`) car le profil ne permet pas de changer de rôle ; le dernier administrateur ne peut pas perdre son rôle ; aucun texte libre gardé dans le journal |
| 4 | ChatGPT Codex | Écrire l'historique des changements de statut : table et migration, enregistrement à chaque changement, affichage dans le détail d'une commande, tests | Script `tests/order-history.php` (28 contrôles) ; matrice `tests/order-transitions.php` (290 contrôles) toujours réussie ; 16 contrôles HTTP (ordre d'affichage, doubles envois, commandes archivées) ; migration lancée deux fois sur une base temporaire | Règles de transition du niveau 2 gardées telles quelles ; changement de statut et historique dans la même transaction ; aucun historique inventé pour les commandes déjà existantes lors de la migration |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Une première version de la page du journal passait au fil d’Ariane un tableau
associatif (`label`), alors que le helper attend un tableau positionnel. Le test
HTTP administrateur a renvoyé 500 et le journal PHP indiquait une clé `0` absente.
Le format a été corrigé, puis les 22 contrôles HTTP de la page ont réussi.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 12/12/2026 | 2 h 30 | 4172 : copie du niveau 2 dans `flightphp-3-1` ; mot de passe oublié (étape 1) ; vérification de l'adresse e-mail et changement d'adresse confirmé par lien (étape 2) ; scripts de test (31 et 46 contrôles) ; tests de sécurité de l'étape 1 (étape 5) ; README (envoi des e-mails, routes, démonstration rejouée dans Chrome) | Journal des actions et historique des statuts (étapes 3 et 4, 4124) ; jalon de la partie 1 et bilan | aucun |
| 12/12/2026 | Environ 4 h 30 | 4124 : journal des actions, commande locale de rôle, historique des statuts, affichage, migrations, tests et documentation ; validation globale des 21 scripts et 50 contrôles HTTP supplémentaires | Préparation du niveau 3-2 | Aucun blocage fonctionnel détecté dans les parcours testés |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | 4172 : copie du niveau 2, mot de passe oublié, vérification et changement d’adresse e-mail, tests associés et documentation des e-mails simulés |
| Membre 2 (ETU 2) | 4124 : journal des actions, changements de rôle par commande locale, historique des statuts, migrations, tests associés et finalisation documentaire, avec assistance IA |

---

## Bilan de la partie 1

**Points réussis :** les quatre fonctions prévues sont en place ; les contrôles de droits sont côté serveur ; les jetons expirent et ne servent qu’une fois ; les changements sensibles et leurs traces sont enregistrés dans une même transaction ; tous les tests exécutés passent.

**Difficultés principales :** conserver l’ancienne adresse jusqu’à confirmation, éviter les doubles usages de jetons, ne pas enregistrer de secrets dans le journal, annuler une opération si sa trace échoue, et migrer les bases sans inventer d’historique passé.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** un bouton caché ne protège pas une action : le serveur doit vérifier les droits à chaque requête. Une trace doit décrire une action réellement validée sans contenir de mot de passe ou de jeton. La transaction garantit que le changement et sa trace sont conservés ensemble. Texte à relire ensemble avant la présentation.

**Points à reprendre avec l'enseignant :** faut-il limiter aussi les demandes par IP, uniformiser le temps de réponse et fermer les sessions déjà ouvertes après une réinitialisation ? Quelle durée de conservation retenir pour les journaux et l’historique supprimé avec une commande ?
