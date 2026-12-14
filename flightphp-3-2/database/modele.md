# Modèle de données VetCare

```mermaid
erDiagram
    USERS ||--o{ ORDERS : cree
    CLIENTS ||--o{ ANIMALS : possede
    CLIENTS ||--o{ ORDERS : passe
    CATEGORIES ||--o{ PRODUCTS : classe
    ORDERS ||--o{ ORDER_LINES : contient
    PRODUCTS ||--o{ ORDER_LINES : concerne
    USERS ||--o{ PASSWORD_RESETS : demande
    USERS ||--o{ EMAIL_VERIFICATIONS : confirme
    USERS ||--o| USER_PREFERENCES : regle
    USERS |o--o{ AUDIT_LOGS : effectue
    ORDERS ||--o{ ORDER_STATUS_HISTORY : trace
    USERS |o--o{ ORDER_STATUS_HISTORY : change

    USERS {
        INTEGER id PK
        TEXT name
        TEXT email UK
        TEXT password_hash
        TEXT role
        TEXT email_verified_at
        TEXT created_at
    }
    PASSWORD_RESETS {
        INTEGER id PK
        INTEGER user_id FK
        TEXT token_hash UK
        TEXT expires_at
        TEXT used_at
        TEXT created_at
    }
    EMAIL_VERIFICATIONS {
        INTEGER id PK
        INTEGER user_id FK
        TEXT email
        TEXT token_hash UK
        TEXT expires_at
        TEXT used_at
        TEXT created_at
    }
    USER_PREFERENCES {
        INTEGER user_id PK
        TEXT locale
        INTEGER notifications
        TEXT updated_at
    }
    AUDIT_LOGS {
        INTEGER id PK
        TEXT action
        INTEGER actor_id FK
        TEXT target_type
        INTEGER target_id
        TEXT created_at
    }
    ORDER_STATUS_HISTORY {
        INTEGER id PK
        INTEGER order_id FK
        TEXT old_status
        TEXT new_status
        INTEGER user_id FK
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
    CATEGORIES {
        INTEGER id PK
        TEXT name UK
        TEXT deleted_at
    }
    PRODUCTS {
        INTEGER id PK
        INTEGER category_id FK
        TEXT name
        TEXT kind
        INTEGER price
        INTEGER stock
        TEXT created_at
        TEXT deleted_at
    }
    ORDERS {
        INTEGER id PK
        INTEGER client_id FK
        INTEGER user_id FK
        TEXT status
        TEXT created_at
        TEXT deleted_at
    }
    ORDER_LINES {
        INTEGER id PK
        INTEGER order_id FK
        INTEGER product_id FK
        INTEGER quantity
        INTEGER unit_price
    }
```

Les prix sont des entiers en ariary. Une prestation n'a pas de stock. Le prix unitaire est copié dans chaque ligne de commande pour garder le prix du jour de la vente ; le total de la commande est la somme de quantité × prix unitaire.

`orders.client_id` désigne le client et `orders.user_id` l'auteur de la commande.
Les codes de statut sont `draft` (valeur par défaut), `validated`, `delivered`
et `cancelled` ; une contrainte `CHECK` refuse toute autre valeur.
Chaque ligne référence une commande et un produit, avec une quantité strictement
positive et un prix unitaire positif ou nul. Les clés étrangères utilisent
`ON DELETE RESTRICT` pour préserver les références historiques.
Pour convertir une base utilisant les anciens codes français, exécuter
`php database/migrate-orders.php` sans réinitialiser la base.

La suppression est logique (`deleted_at`) : les données supprimées sont cachées mais restent en base. Les clés étrangères empêchent de supprimer définitivement une donnée encore liée.

Les écrans de suppression logique gèrent `clients`, `products` et `orders`.
Le gestionnaire et l'administrateur peuvent les archiver après confirmation.
La suppression remplit `deleted_at` ; elle ne se propage pas aux références et ne
change pas le statut d'une commande. Animaux, commandes et prix historiques restent
conservés. Les éléments archivés sont exclus des listes et des recherches.
La corbeille administrateur réunit les lignes archivées de ces trois tables,
avec une pagination commune et sans modifier leurs données lors de la consultation.

La suppression définitive est réservée à l'administrateur et nécessite un élément
déjà archivé. Les références d'un client (animaux ou commandes) et celles d'un
produit (lignes de commande) bloquent l'effacement, même si elles sont archivées.
Pour une commande, les lignes puis la commande sont effacées dans une transaction ;
un échec restaure l'ensemble. Les contraintes `ON DELETE RESTRICT` restent actives.

## Tables ajoutées au niveau 3

- `users.email_verified_at` : date (UTC) de confirmation de l'adresse e-mail, vide tant
  qu'elle n'est pas confirmée.
- `password_resets` et `email_verifications` : un lien par demande (mot de passe oublié,
  vérification d'une adresse). Seule l'empreinte SHA-256 du jeton est gardée
  (`token_hash`), avec sa date d'expiration et sa date d'utilisation ; un lien ne sert
  qu'une fois. `email_verifications.email` est l'adresse à confirmer : l'ancienne reste
  dans `users` jusqu'au clic. Les liens d'un compte supprimé sont supprimés avec lui
  (`ON DELETE CASCADE`).
- `audit_logs` : journal des actions sensibles, limité à des codes et des identifiants
  (`login_failed`, `archive`, `purge`, `restore`, `role_changed`). La cible n'a pas de clé
  étrangère, pour que la trace reste après une suppression définitive ; l'auteur devient
  vide (`ON DELETE SET NULL`) si son compte disparaît.
- `order_status_history` : un enregistrement par changement de statut (ancien statut,
  nouveau statut, auteur, date). Une contrainte `CHECK` n'accepte que les changements
  autorisés.
- `user_preferences` : au plus une ligne par compte (langue `fr` ou `en`, notifications
  0 ou 1). Sans ligne, le compte a les valeurs par défaut : français, notifications activées.

Les bases créées avant ces ajouts se mettent à jour avec les scripts
`database/migrate-*.php`, sans perdre de données. `tests/base-neuve.php` vérifie que
ces migrations donnent exactement les mêmes tables qu'une base neuve.
