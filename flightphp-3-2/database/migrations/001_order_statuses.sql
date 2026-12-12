-- SQLite ne permet pas de modifier directement une contrainte CHECK.
-- Le lanceur désactive les clés étrangères AVANT la transaction, puis les vérifie
-- avant de valider. Les lignes de commande restent intactes.
CREATE TABLE orders_new (
    id INTEGER PRIMARY KEY,
    client_id INTEGER NOT NULL REFERENCES clients(id) ON DELETE RESTRICT,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    status TEXT NOT NULL DEFAULT 'draft'
        CHECK (status IN ('draft', 'validated', 'delivered', 'cancelled')),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);

INSERT INTO orders_new (id, client_id, user_id, status, created_at, deleted_at)
SELECT id, client_id, user_id,
       CASE status
           WHEN 'brouillon' THEN 'draft'
           WHEN 'validee' THEN 'validated'
           WHEN 'livree' THEN 'delivered'
           WHEN 'annulee' THEN 'cancelled'
           ELSE status
       END,
       created_at, deleted_at
FROM orders;

DROP TABLE orders;
ALTER TABLE orders_new RENAME TO orders;
CREATE INDEX idx_orders_client_id ON orders(client_id);
CREATE INDEX idx_orders_user_id ON orders(user_id);
