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

La suppression est logique (`deleted_at`) : les données supprimées sont cachées mais restent en base. Les clés étrangères empêchent de supprimer définitivement une donnée encore liée.
