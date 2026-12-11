# Modèle de données VetCare

```mermaid
erDiagram
    USERS ||--o{ ORDERS : cree
    CLIENTS ||--o{ ANIMALS : possede
    CLIENTS ||--o{ ORDERS : passe
    CATEGORIES ||--o{ PRODUCTS : classe
    ORDERS ||--o{ ORDER_LINES : contient
    PRODUCTS ||--o{ ORDER_LINES : concerne

    USERS {
        INTEGER id PK
        TEXT name
        TEXT email UK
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
