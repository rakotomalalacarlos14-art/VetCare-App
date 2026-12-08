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

Les prix sont stockés en ariary entiers. Une prestation n’a pas de stock ; un produit possède un stock entier. Le prix unitaire est copié dans chaque ligne pour conserver le prix appliqué à la commande. Le total est calculé à partir de la somme des quantités multipliées par ces prix.

La suppression logique utilise `deleted_at` ; les clés étrangères bloquent les suppressions physiques des données encore liées. Les listes devront masquer les données supprimées et les animaux dont le client est supprimé. La validation des champs, la protection des routes et les règles de modification des commandes restent à programmer côté serveur.
