<?php
// Accès aux tables products et categories. Toutes les requêtes SQL sur les produits sont ici.
// Un « produit » est soit un article vendu (kind = 'produit', avec un stock),
// soit une prestation de la clinique (kind = 'prestation', sans stock : consultation, vaccin…).
// Les produits supprimés (deleted_at rempli) n'apparaissent jamais.

declare(strict_types=1);

require_once __DIR__ . '/AlertModel.php';

class ProductModel
{
    public const KINDS = ['produit' => 'Produit', 'prestation' => 'Prestation'];
    /** Limites communes au serveur et au formulaire (maxlength). */
    public const NAME_MAX = 100;
    public const STOCK_FILTERS = ['disponible' => 'En stock', 'rupture' => 'En rupture', 'bas' => 'Stock bas (0 à 5)'];

    public function __construct(private PDO $db)
    {
    }

    // ================= LECTURE =================

    /** Colonnes triables : nom dans l'adresse => colonne SQL (liste blanche, voir ClientModel). */
    public const SORTS = [
        'nom'       => 'p.name',
        'categorie' => 'c.name',
        'prix'      => 'p.price',
        'stock'     => 'p.stock',
    ];

    /** Partie WHERE commune à la liste et au comptage : [morceau SQL, valeurs à lier]. */
    private function where(array $params): array
    {
        $sql = 'p.deleted_at IS NULL';
        $binds = [];

        if (($params['q'] ?? '') !== '') {
            $sql .= " AND p.name LIKE :q ESCAPE '\\'";
            $binds[':q'] = like_pattern($params['q']);
        }
        if (($params['categorie'] ?? '') !== '') {
            $sql .= ' AND p.category_id = :categorie';
            $binds[':categorie'] = (int) $params['categorie'];
        }
        if (($params['type'] ?? '') !== '') {
            $sql .= ' AND p.kind = :type';
            $binds[':type'] = $params['type'];
        }
        // État du stock (les prestations n'ont pas de stock : elles ne sortent dans aucun des deux).
        if (($params['stock'] ?? '') === 'rupture') {
            $sql .= ' AND p.stock = 0';
        } elseif (($params['stock'] ?? '') === 'bas') {
            $sql .= " AND p.kind = 'produit' AND p.stock <= :low_stock";
            $binds[':low_stock'] = AlertModel::LOW_STOCK_THRESHOLD;
        } elseif (($params['stock'] ?? '') === 'disponible') {
            $sql .= ' AND p.stock > 0';
        }

        return [$sql, $binds];
    }

    /** Produits d'une page, avec le nom de leur catégorie (une seule requête grâce au JOIN). */
    public function findPage(array $params, int $page, int $perPage): array
    {
        $direction = $params['ordre'] === 'desc' ? 'DESC' : 'ASC';
        $column = self::SORTS[$params['tri']] ?? self::SORTS['nom'];

        [$where, $binds] = $this->where($params);

        $stmt = $this->db->prepare(
            "SELECT p.id, p.name, p.kind, p.price, p.stock, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE $where
             ORDER BY $column $direction, p.name, p.id
             LIMIT :limit OFFSET :offset"
        );
        foreach ($binds as $name => $value) {
            $stmt->bindValue($name, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Nombre de produits correspondant à la recherche. */
    public function count(array $params = []): int
    {
        [$where, $binds] = $this->where($params);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM products p WHERE $where");
        $stmt->execute($binds);

        return (int) $stmt->fetchColumn();
    }

    /** Un produit avec sa catégorie, ou null s'il n'existe pas ou s'il est supprimé. */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.id, p.category_id, p.name, p.kind, p.price, p.stock, p.created_at,
                    c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.id = :id AND p.deleted_at IS NULL'
        );
        $stmt->execute([':id' => $id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);

        return $product === false ? null : $product;
    }

    /** Catégories disponibles pour la liste déroulante : [id => nom]. */
    public function categories(): array
    {
        return $this->db
            ->query('SELECT id, name FROM categories WHERE deleted_at IS NULL ORDER BY name')
            ->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // ================= ÉCRITURE =================

    /**
     * Vérifie et normalise les données du formulaire.
     * Retourne [données prêtes pour la base, erreurs par champ]. Erreurs vides = valide.
     */
    public function validate(array $input): array
    {
        $errors = [];
        $data = [
            'name'        => $input['name'] ?? '',
            'category_id' => null,
            'kind'        => $input['kind'] ?? '',
            'price'       => null,
            'stock'       => null,
        ];

        if ($data['name'] === '') {
            $errors['name'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($data['name']) > self::NAME_MAX) {
            $errors['name'] = 'Le nom ne doit pas dépasser ' . self::NAME_MAX . ' caractères.';
        }

        $categoryId = ctype_digit($input['category_id'] ?? '') ? (int) $input['category_id'] : 0;
        if (!array_key_exists($categoryId, $this->categories())) {
            $errors['category_id'] = 'Veuillez choisir une catégorie.';
        } else {
            $data['category_id'] = $categoryId;
        }

        if (!array_key_exists($data['kind'], self::KINDS)) {
            $errors['kind'] = 'Veuillez choisir « Produit » ou « Prestation ».';
        }

        // Prix en ariary, nombre entier. Les espaces sont acceptés (« 20 000 »).
        $price = str_replace([' ', "\u{00A0}"], '', $input['price'] ?? '');
        if ($price === '') {
            $errors['price'] = 'Le prix est obligatoire.';
        } elseif (!ctype_digit($price) || strlen($price) > 12) {
            $errors['price'] = 'Le prix doit être un nombre entier positif (en ariary, sans virgule).';
        } else {
            $data['price'] = (int) $price;
        }

        // Stock : obligatoire pour un produit, sans objet pour une prestation.
        if ($data['kind'] === 'produit') {
            $stock = str_replace(' ', '', $input['stock'] ?? '');
            if ($stock === '') {
                $errors['stock'] = 'Le stock est obligatoire pour un produit.';
            } elseif (!ctype_digit($stock) || strlen($stock) > 9) {
                $errors['stock'] = 'Le stock doit être un nombre entier positif ou nul.';
            } else {
                $data['stock'] = (int) $stock;
            }
        }

        return [$data, $errors];
    }

    /** Crée un produit et retourne son id. */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO products (category_id, name, kind, price, stock)
             VALUES (:category_id, :name, :kind, :price, :stock)'
        );
        $stmt->execute($data);

        return (int) $this->db->lastInsertId();
    }

    /** Modifie un produit existant. */
    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE products
             SET category_id = :category_id, name = :name, kind = :kind, price = :price, stock = :stock
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }
}
