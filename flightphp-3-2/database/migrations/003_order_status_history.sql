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
