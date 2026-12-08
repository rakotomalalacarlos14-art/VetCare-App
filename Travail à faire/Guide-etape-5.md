# Étape 5 — Modèle de données et base SQLite

## But de ce document

Ce guide présente la proposition initiale pour **VetCare**. La réalisation effective comprend aussi les catégories, produits, commandes et lignes de commande exigés par le cahier des charges principal. Consulter les fichiers `flightphp-1/database/schema.sql` et `flightphp-1/database/modele.md` pour le modèle complet et actuel ; les exemples simplifiés ci-dessous ne sont plus le schéma complet.

L’étape 5 consiste à définir les données et leurs relations, dessiner le modèle, écrire les scripts SQL, créer la base et tester une connexion PDO. Les formulaires, les droits sur les routes et les écrans seront réalisés aux étapes suivantes.

## 1. Analyse du projet et du cahier des charges

Actuellement, `flightphp-1/public/index.php` contient les routes de démonstration. Il n’existe pas encore de schéma SQL ni de connexion PDO dans le code du projet. Le README place les comptes et les clients au niveau 1, puis les produits et commandes au niveau 2. Le tableau des droits mentionne aussi les animaux.

Le PDF est un support général : il indique des éléments à prévoir et des pièges à éviter, mais ne fournit pas une liste exacte de tables ni des formats obligatoires pour les champs. Voici comment ses règles influencent la proposition :

| Besoin du PDF | Conséquence pour VetCare |
| --- | --- |
| Authentification | Stocker un hachage du mot de passe, jamais le mot de passe en clair. |
| Autorisation | Enregistrer un rôle pour chaque compte ; vérifier les droits côté serveur à chaque action. |
| Liste et détail | Prévoir des identifiants, des relations et des index utiles ; ne jamais afficher le hachage du mot de passe. |
| Formulaire | Définir les champs obligatoires et valider les données côté serveur avant l’enregistrement. |
| Suppression | Prévoir une suppression logique et décider du sort des données liées. |
| Profil | Le rôle ne doit pas être modifiable par le formulaire de profil ; vérifier l’ancien mot de passe pour le changer et confirmer les changements d’email. |

La validation, les droits, la confirmation de suppression et les écrans sont des comportements à programmer plus tard : le schéma seul ne les réalise pas.

## 2. Entités proposées pour le niveau 1

| Table | Attributs principaux | Utilité |
| --- | --- | --- |
| `users` | identifiant, nom, email, hachage du mot de passe, rôle, date de création | Comptes des personnes qui utilisent l’application |
| `clients` | identifiant, prénom, nom, email, téléphone, adresse, dates | Propriétaires des animaux |
| `animals` | identifiant, client, nom, espèce, race, date de naissance, dates | Animaux d’un client |

Un visiteur n’a pas de compte : ce n’est donc pas un rôle stocké en base. Les rôles retenus par votre tableau sont `utilisateur`, `gestionnaire` et `administrateur`. À l’inscription, le serveur attribuera toujours `utilisateur` ; il ne devra pas accepter le rôle envoyé par le navigateur.

Les produits, prestations, catégories, commandes et lignes de commande sont prévus pour le niveau 2 selon le README. Cette proposition se limite au niveau 1 ; si l’enseignant demande un modèle complet dès maintenant, il faudra également modéliser ces entités. Pour les futures commandes, votre note prévoit notamment de conserver l’historique des factures et de bloquer la suppression physique d’un client qui possède des commandes.

## 3. Schéma des relations

Vous pouvez enregistrer ce diagramme dans `flightphp-1/database/modele.md` :

```mermaid
erDiagram
    CLIENTS ||--o{ ANIMALS : possede

    USERS {
        INTEGER id PK
        TEXT name
        TEXT email
        TEXT password_hash
        TEXT role
        TEXT created_at
    }
    CLIENTS {
        INTEGER id PK
        TEXT first_name
        TEXT last_name
        TEXT email
        TEXT phone
        TEXT address
        TEXT created_at
        TEXT deleted_at
    }
    ANIMALS {
        INTEGER id PK
        INTEGER client_id FK
        TEXT name
        TEXT species
        TEXT breed
        TEXT birth_date
        TEXT created_at
        TEXT deleted_at
    }
```

Un client peut avoir zéro, un ou plusieurs animaux. Chaque animal appartient à un seul client. Un compte utilisateur représente une personne utilisant l’application ; il est distinct d’un client de la clinique.

## 4. Définir les attributs et contraintes

| Table | Champ | Type SQLite | Contraintes et explication |
| --- | --- | --- | --- |
| `users` | `id` | `INTEGER` | Clé primaire : identifie le compte. |
| `users` | `name` | `TEXT` | Obligatoire. |
| `users` | `email` | `TEXT` | Obligatoire et unique. Son format est aussi vérifié en PHP. |
| `users` | `password_hash` | `TEXT` | Obligatoire : hachage produit par PHP, jamais mot de passe en clair. |
| `users` | `role` | `TEXT` | Obligatoire ; limité aux trois rôles, avec `utilisateur` par défaut. |
| `users` | `created_at` | `TEXT` | Date de création renseignée automatiquement. |
| `clients` | `id` | `INTEGER` | Clé primaire. |
| `clients` | `first_name`, `last_name` | `TEXT` | Obligatoires. |
| `clients` | `email`, `phone`, `address` | `TEXT` | Facultatifs dans cette proposition ; format à valider en PHP si renseigné. |
| `clients` | `created_at`, `deleted_at` | `TEXT` | Date de création ; date de suppression logique, vide si actif. |
| `animals` | `id` | `INTEGER` | Clé primaire. |
| `animals` | `client_id` | `INTEGER` | Obligatoire ; clé étrangère vers `clients.id`. |
| `animals` | `name`, `species` | `TEXT` | Obligatoires. |
| `animals` | `breed`, `birth_date` | `TEXT` | Facultatifs ; date au format `AAAA-MM-JJ`. |
| `animals` | `created_at`, `deleted_at` | `TEXT` | Date de création et date éventuelle de suppression logique. |

Email et téléphone sont en `TEXT` car ce sont des chaînes, pas des nombres à calculer. Cela conserve notamment le `0` initial et le signe `+` d’un téléphone.

### Suppression et données liées

- La suppression normale d’un client ou d’un animal renseigne `deleted_at` au lieu d’effacer la ligne. Les listes normales devront exclure les lignes supprimées.
- Une suppression logique ne déclenche pas `ON DELETE` : l’application devra décider comment afficher ou masquer les animaux d’un client supprimé. Proposition : les masquer dans les listes normales tant que leur client est supprimé, sans modifier leurs propres dates de suppression, afin de pouvoir restaurer le client sans restaurer par erreur un animal supprimé auparavant.
- Pour une suppression **physique**, la clé étrangère `ON DELETE RESTRICT` bloque l’effacement d’un client tant que des animaux lui sont liés. La suppression définitive est réservée à l’administrateur dans votre tableau de droits ; la procédure devra aussi respecter les futures factures.

## 5. Écrire `schema.sql`

Créez le dossier `flightphp-1/database/` et le fichier `flightphp-1/database/schema.sql` :

```sql
PRAGMA foreign_keys = ON;

CREATE TABLE users (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'utilisateur'
        CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE clients (
    id INTEGER PRIMARY KEY,
    first_name TEXT NOT NULL,
    last_name TEXT NOT NULL,
    email TEXT,
    phone TEXT,
    address TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

CREATE TABLE animals (
    id INTEGER PRIMARY KEY,
    client_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    species TEXT NOT NULL,
    breed TEXT,
    birth_date TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT
);

CREATE INDEX idx_animals_client_id ON animals(client_id);
CREATE INDEX idx_clients_last_name ON clients(last_name);
```

`NOT NULL` interdit une valeur SQL `NULL`, mais n’empêche pas une chaîne vide. La validation PHP devra donc aussi vérifier les champs obligatoires après suppression des espaces inutiles. L’unicité SQL de l’email ne remplace pas le choix et l’application cohérente d’une règle de normalisation lors de l’inscription et de la connexion.

## 6. Écrire `seed.sql`

Créez `flightphp-1/database/seed.sql` avec des données fictives :

```sql
INSERT INTO clients (id, first_name, last_name, email, phone, address)
VALUES
    (1, 'Marie', 'Rabe', 'marie@example.com', '0340000001', 'Antananarivo'),
    (2, 'Jean', 'Ranaivo', 'jean@example.com', '0340000002', 'Antsirabe');

INSERT INTO animals (id, client_id, name, species, breed, birth_date)
VALUES
    (1, 1, 'Rex', 'Chien', 'Berger allemand', '2020-05-12'),
    (2, 1, 'Mina', 'Chat', NULL, '2022-03-15'),
    (3, 2, 'Luna', 'Chien', NULL, NULL);
```

Ces données suffisent à tester les relations clients–animaux. Pour ajouter plus tard un compte de démonstration, produire son hachage avec `password_hash()` et utiliser `password_verify()` à la connexion. Ne jamais enregistrer le mot de passe en clair ni renvoyer son hachage dans une réponse API.

## 7. Créer et vérifier la base SQLite

Depuis la racine du dépôt, avec l’outil `sqlite3` installé :

```bash
cd flightphp-1
sqlite3 database/vetcare.sqlite < database/schema.sql
sqlite3 database/vetcare.sqlite < database/seed.sql
sqlite3 database/vetcare.sqlite "SELECT * FROM clients;"
sqlite3 database/vetcare.sqlite "PRAGMA foreign_key_check;"
```

La liste doit afficher deux clients. `foreign_key_check` ne doit retourner aucune ligne. Ces commandes supposent une **nouvelle base vide** ; ne relancez pas les scripts sur une base existante sans prévoir sa réinitialisation et la perte éventuelle des données.

Le README demande de ne pas committer la base `.sqlite` : les fichiers SQL permettent de la recréer. Vérifiez aussi que `.gitignore` couvre bien ce fichier.

## 8. Ajouter et tester la connexion PDO

Créez `flightphp-1/database/connection.php` :

```php
<?php

$dbPath = __DIR__ . '/vetcare.sqlite';

if (!is_file($dbPath)) {
    throw new RuntimeException('La base de données VetCare est introuvable.');
}

$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON');

return $pdo;
```

SQLite doit activer les clés étrangères **à chaque connexion**. Le contrôle de présence évite qu’une base vide soit créée silencieusement si le fichier manque. En production, l’application devra journaliser les erreurs techniques et afficher à l’utilisateur un message compréhensible, sans trace brute.

Depuis `flightphp-1/`, vérifiez la connexion :

```bash
php -r '$pdo = require "database/connection.php"; echo "Clients : " . $pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn() . PHP_EOL;'
```

Résultat attendu : `Clients : 2`.

## 9. Validation à prévoir pour l’étape des formulaires

Le type `TEXT` ne garantit pas qu’un email ou un téléphone est valide. Avant un `INSERT` ou un `UPDATE`, le serveur devra notamment :

1. Vérifier les champs obligatoires et donner un message précis pour chaque erreur.
2. Vérifier le format d’un email renseigné, par exemple avec `filter_var($email, FILTER_VALIDATE_EMAIL)`.
3. Définir puis vérifier les formats de téléphone acceptés ; le PDF n’impose pas de format particulier.
4. Vérifier les dates et les relations, et utiliser des requêtes préparées.
5. Conserver la saisie en cas d’erreur. La validation HTML côté navigateur facilite la saisie, mais ne remplace pas celle du serveur.

## 10. Vérification de l’étape 5

Avant de cocher les cases dans `Flightphp-Avancement-1.md`, vérifiez :

- [ ] Les attributs, types, clés et contraintes sont définis et approuvés.
- [ ] Le schéma des relations est enregistré dans le dépôt.
- [ ] `schema.sql` crée les tables sur une base vide.
- [ ] `seed.sql` ajoute les données de démonstration.
- [ ] La base est créée localement et `PRAGMA foreign_key_check` ne signale aucune erreur.
- [ ] La connexion PDO fonctionne et active les clés étrangères.
- [ ] Les choix et les difficultés sont renseignés dans le suivi.

Ne cochez une case que lorsque le travail correspondant a réellement été réalisé et vérifié.
