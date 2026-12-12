PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;
-- Comptes de démonstration (un par rôle). Mot de passe de chacun : « password », haché avec bcrypt.
-- Les comptes de démonstration ont une adresse déjà vérifiée.
INSERT INTO users (id, name, email, password_hash, role, email_verified_at) VALUES
    (1, 'Utilisateur Démo', 'utilisateur@example.com', '$2y$10$XWpJwBB4eVhwrV7HFldRXexOrYN7Yafw1Ff.Hm5HHGm1wOwI/4nTq', 'utilisateur', '2026-12-01 08:00:00'),
    (2, 'Gestionnaire Démo', 'gestionnaire@example.com', '$2y$10$9KeAgunAsordWcj6mZocJebNkyEWD2mUyOt3gaaVnDpd9cbrtM7Xy', 'gestionnaire', '2026-12-01 08:00:00'),
    (3, 'Administrateur Démo', 'admin@example.com', '$2y$10$VrCLiRv25bbPZbtQ9DShcuMBD1MrBzfN5hxPzT5lRQ9OGN2.b0LrG', 'administrateur', '2026-12-01 08:00:00');
INSERT INTO clients (id, first_name, last_name, email, phone, address) VALUES
    (1, 'Marie', 'Rabe', 'marie@example.com', '0340000001', 'Antananarivo'),
    (2, 'Jean', 'Ranaivo', 'jean@example.com', '0340000002', 'Antsirabe');
INSERT INTO animals (id, client_id, name, species, breed, birth_date) VALUES
    (1, 1, 'Rex', 'Chien', 'Berger allemand', '2020-05-12'),
    (2, 1, 'Mina', 'Chat', NULL, '2022-03-15'),
    (3, 2, 'Luna', 'Chien', NULL, NULL);
INSERT INTO categories (id, name) VALUES (1, 'Soins'), (2, 'Alimentation'), (3, 'Hygiène'), (4, 'Médicaments');
INSERT INTO products (id, category_id, name, kind, price, stock) VALUES
    (1, 1, 'Consultation', 'prestation', 30000, NULL),
    (2, 2, 'Croquettes', 'produit', 20000, 10),
    (3, 1, 'Vaccination antirabique', 'prestation', 25000, NULL),
    (4, 3, 'Shampoing antiparasitaire', 'produit', 15000, 0),
    (5, 4, 'Vermifuge (boîte de 4)', 'produit', 12000, 25);
INSERT INTO orders (id, client_id, user_id, status) VALUES (1, 1, 1, 'draft');
INSERT INTO order_lines (id, order_id, product_id, quantity, unit_price) VALUES
    (1, 1, 1, 1, 30000), (2, 1, 2, 2, 20000);
COMMIT;
