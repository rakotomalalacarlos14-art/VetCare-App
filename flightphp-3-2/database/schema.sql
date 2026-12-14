PRAGMA foreign_keys = ON;

CREATE TABLE users (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL CHECK (length(trim(name)) > 0),
    email TEXT NOT NULL COLLATE NOCASE UNIQUE CHECK (length(trim(email)) > 0),
    password_hash TEXT NOT NULL CHECK (length(password_hash) > 0),
    role TEXT NOT NULL DEFAULT 'utilisateur'
        CHECK (role IN ('utilisateur', 'gestionnaire', 'administrateur')),
    -- Date (UTC) à laquelle l'adresse e-mail a été confirmée ; NULL tant qu'elle ne l'est pas.
    email_verified_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Mot de passe oublié : un jeton par demande. Seule l'empreinte SHA-256 du jeton est stockée,
-- jamais le jeton lui-même : une base volée ne permet pas de réinitialiser un compte.
CREATE TABLE password_resets (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token_hash TEXT NOT NULL UNIQUE CHECK (length(token_hash) = 64),
    expires_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_password_resets_user ON password_resets (user_id, created_at);

-- Vérification d'une adresse e-mail : à l'inscription, ou pour une nouvelle adresse choisie
-- dans le profil. « email » est l'adresse à confirmer : l'ancienne reste dans users jusqu'au clic.
CREATE TABLE email_verifications (
    id INTEGER PRIMARY KEY,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    email TEXT NOT NULL COLLATE NOCASE CHECK (length(trim(email)) > 0),
    token_hash TEXT NOT NULL UNIQUE CHECK (length(token_hash) = 64),
    expires_at TEXT NOT NULL,
    used_at TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_email_verifications_user ON email_verifications (user_id, created_at);

-- Préférences d'un compte, gardées côté serveur pour les retrouver depuis n'importe quel navigateur.
-- Pas de ligne = valeurs par défaut (français, notifications activées).
CREATE TABLE IF NOT EXISTS user_preferences (
    user_id INTEGER PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
    locale TEXT NOT NULL DEFAULT 'fr' CHECK (locale IN ('fr', 'en')),
    notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Journal volontairement limité à des codes et identifiants : aucun contenu de formulaire.
CREATE TABLE IF NOT EXISTS audit_logs (
    id INTEGER PRIMARY KEY,
    action TEXT NOT NULL CHECK (action IN ('login_failed', 'archive', 'purge', 'restore', 'role_changed')),
    actor_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    target_type TEXT NOT NULL CHECK (target_type IN ('users', 'clients', 'products', 'orders')),
    -- Pas de clé étrangère sur la cible : sa suppression définitive garde une trace.
    target_id INTEGER CHECK (target_id IS NULL OR target_id > 0),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK ((action = 'login_failed' AND target_type = 'users')
        OR (action = 'role_changed' AND target_type = 'users' AND target_id IS NOT NULL)
        OR (action IN ('archive', 'purge', 'restore') AND target_type IN ('clients', 'products', 'orders') AND target_id IS NOT NULL))
);
CREATE INDEX IF NOT EXISTS idx_audit_logs_date ON audit_logs(created_at, id);
CREATE INDEX IF NOT EXISTS idx_audit_logs_action ON audit_logs(action, created_at, id);
CREATE INDEX IF NOT EXISTS idx_audit_logs_actor ON audit_logs(actor_id, created_at, id);

CREATE TABLE clients (
    id INTEGER PRIMARY KEY,
    first_name TEXT NOT NULL CHECK (length(trim(first_name)) > 0),
    last_name TEXT NOT NULL CHECK (length(trim(last_name)) > 0),
    email TEXT,
    phone TEXT,
    address TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

CREATE TABLE animals (
    id INTEGER PRIMARY KEY,
    client_id INTEGER NOT NULL REFERENCES clients(id) ON DELETE RESTRICT,
    name TEXT NOT NULL CHECK (length(trim(name)) > 0),
    species TEXT NOT NULL CHECK (length(trim(species)) > 0),
    breed TEXT,
    birth_date TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

CREATE TABLE categories (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL UNIQUE CHECK (length(trim(name)) > 0),
    deleted_at TEXT
);

-- Les prix sont exprimés en unités entières (ariary), sans virgule flottante.
CREATE TABLE products (
    id INTEGER PRIMARY KEY,
    category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
    name TEXT NOT NULL CHECK (length(trim(name)) > 0),
    kind TEXT NOT NULL CHECK (kind IN ('produit', 'prestation')),
    price INTEGER NOT NULL CHECK (price >= 0),
    stock INTEGER CHECK (stock IS NULL OR stock >= 0),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT,
    CHECK ((kind = 'produit' AND stock IS NOT NULL) OR (kind = 'prestation' AND stock IS NULL))
);

CREATE TABLE orders (
    id INTEGER PRIMARY KEY,
    client_id INTEGER NOT NULL REFERENCES clients(id) ON DELETE RESTRICT,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    -- Codes stables ; les libellés affichés à l'utilisateur restent en français.
    status TEXT NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'validated', 'delivered', 'cancelled')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

-- Un événement par changement réussi ; les dates antérieures à la migration ne sont pas inventées.
CREATE TABLE IF NOT EXISTS order_status_history (
    id INTEGER PRIMARY KEY,
    order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    old_status TEXT NOT NULL CHECK (old_status IN ('draft', 'validated', 'delivered', 'cancelled')),
    new_status TEXT NOT NULL CHECK (new_status IN ('draft', 'validated', 'delivered', 'cancelled')),
    user_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK ((old_status = 'draft' AND new_status IN ('validated', 'cancelled'))
        OR (old_status = 'validated' AND new_status IN ('delivered', 'cancelled')))
);
CREATE INDEX IF NOT EXISTS idx_order_status_history_order ON order_status_history(order_id, created_at, id);

CREATE TABLE order_lines (
    id INTEGER PRIMARY KEY,
    order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE RESTRICT,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
    quantity INTEGER NOT NULL CHECK (quantity > 0),
    unit_price INTEGER NOT NULL CHECK (unit_price >= 0)
);

CREATE INDEX idx_animals_client_id ON animals(client_id);
-- Liste des clients : tri par nom puis prénom, tri et filtre par date d'enregistrement.
CREATE INDEX idx_clients_name ON clients(last_name, first_name);
CREATE INDEX idx_clients_created_at ON clients(created_at);
CREATE INDEX idx_products_category_id ON products(category_id);
CREATE INDEX idx_orders_client_id ON orders(client_id);
CREATE INDEX idx_orders_user_id ON orders(user_id);
CREATE INDEX idx_order_lines_order_id ON order_lines(order_id);
CREATE INDEX idx_order_lines_product_id ON order_lines(product_id);
