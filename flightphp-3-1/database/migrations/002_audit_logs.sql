-- Journal volontairement limité à des codes et identifiants : aucun contenu de formulaire.
CREATE TABLE IF NOT EXISTS audit_logs (
    id INTEGER PRIMARY KEY,
    action TEXT NOT NULL CHECK (action IN ('login_failed', 'archive', 'purge', 'role_changed')),
    actor_id INTEGER REFERENCES users(id) ON DELETE SET NULL,
    target_type TEXT NOT NULL CHECK (target_type IN ('users', 'clients', 'products', 'orders')),
    -- Pas de clé étrangère sur la cible : sa suppression définitive garde une trace.
    target_id INTEGER CHECK (target_id IS NULL OR target_id > 0),
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CHECK ((action = 'login_failed' AND target_type = 'users')
        OR (action = 'role_changed' AND target_type = 'users' AND target_id IS NOT NULL)
        OR (action IN ('archive', 'purge') AND target_type IN ('clients', 'products', 'orders') AND target_id IS NOT NULL))
);
CREATE INDEX IF NOT EXISTS idx_audit_logs_date ON audit_logs(created_at, id);
CREATE INDEX IF NOT EXISTS idx_audit_logs_action ON audit_logs(action, created_at, id);
CREATE INDEX IF NOT EXISTS idx_audit_logs_actor ON audit_logs(actor_id, created_at, id);
