PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;
-- Compte fictif : mot de passe de démonstration « password », haché avec bcrypt.
INSERT INTO users (id, name, email, password_hash, role) VALUES
    (1, 'Compte de démonstration', 'demo@example.com', '$2y$10$LrBEwmV6XbCoyPGqdpSC3uZ4HUb/QceNPKaHERRELUn2Op3uKhU56', 'utilisateur');
INSERT INTO clients (id, first_name, last_name, email, phone, address) VALUES
    (1, 'Marie', 'Rabe', 'marie@example.com', '0340000001', 'Antananarivo'),
    (2, 'Jean', 'Ranaivo', 'jean@example.com', '0340000002', 'Antsirabe');
INSERT INTO animals (id, client_id, name, species, breed, birth_date) VALUES
    (1, 1, 'Rex', 'Chien', 'Berger allemand', '2020-05-12'),
    (2, 1, 'Mina', 'Chat', NULL, '2022-03-15'),
    (3, 2, 'Luna', 'Chien', NULL, NULL);
INSERT INTO categories (id, name) VALUES (1, 'Soins'), (2, 'Alimentation');
INSERT INTO products (id, category_id, name, kind, price, stock) VALUES
    (1, 1, 'Consultation', 'prestation', 30000, NULL),
    (2, 2, 'Croquettes', 'produit', 20000, 10);
INSERT INTO orders (id, client_id, user_id, status) VALUES (1, 1, 1, 'brouillon');
INSERT INTO order_lines (id, order_id, product_id, quantity, unit_price) VALUES
    (1, 1, 1, 1, 30000), (2, 1, 2, 2, 20000);
COMMIT;
