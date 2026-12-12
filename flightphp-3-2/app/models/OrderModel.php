<?php

declare(strict_types=1);

require_once __DIR__ . '/AlertModel.php';

class OrderValidationException extends RuntimeException
{
    public function __construct(public array $errors)
    {
        parent::__construct('Veuillez corriger les champs indiqués.');
    }
}

class OrderModel
{
    public const STATUSES = [
        'draft' => 'Brouillon', 'validated' => 'Validée',
        'delivered' => 'Livrée', 'cancelled' => 'Annulée',
    ];

    /** Statuts d'une vente confirmée : ceux du chiffre d'affaires (tableau de bord). */
    public const SALE_STATUSES = ['validated', 'delivered'];

    /** Filtres de la liste qui regroupent plusieurs statuts : clé d'adresse => [libellé, statuts]. */
    public const STATUS_GROUPS = [
        'non-annulees' => ['Toutes sauf annulées', ['draft', 'validated', 'delivered']],
        'ventes'       => ['Validées ou livrées', self::SALE_STATUSES],
    ];

    /**
     * Colonnes triables : nom dans l'adresse => colonnes SQL (liste blanche, jamais la saisie dans le SQL).
     * Le statut suit l'ordre de traitement (brouillon, validée, livrée, annulée), pas l'ordre alphabétique.
     */
    public const SORTS = [
        'numero' => 'o.id',
        'client' => 'c.last_name, c.first_name',
        'auteur' => 'u.name',
        'statut' => "CASE o.status WHEN 'draft' THEN 1 WHEN 'validated' THEN 2 WHEN 'delivered' THEN 3 ELSE 4 END",
        'date'   => 'o.created_at',
        'total'  => 'total',
    ];

    public function __construct(private PDO $db) {}

    /** Choix du filtre « Statut » : clé d'adresse => libellé (les 4 statuts, puis les groupes). */
    public static function statusFilters(): array
    {
        return self::STATUSES + array_map(fn ($group) => $group[0], self::STATUS_GROUPS);
    }

    /**
     * Conditions communes à la liste, au comptage et au montant total.
     * $params, déjà vérifiés : statut (clé de statusFilters), du et au (jours de Madagascar, inclus).
     * Retourne [SQL, valeurs].
     */
    private function where(array $params): array
    {
        $sql = 'o.deleted_at IS NULL';
        $binds = [];
        if (($params['retard'] ?? '') !== '') {
            $sql .= " AND o.status = 'validated' AND o.created_at < :overdue_before";
            $binds[':overdue_before'] = $params['retard'];
        }
        if (($params['statut'] ?? '') !== '') {
            $statuses = self::STATUS_GROUPS[$params['statut']][1] ?? [$params['statut']];
            $names = [];
            foreach ($statuses as $i => $status) {
                $names[] = ":status$i";
                $binds[":status$i"] = $status;
            }
            $sql .= ' AND o.status IN (' . implode(', ', $names) . ')';
        }
        if (($params['du'] ?? '') !== '') {
            $sql .= ' AND o.created_at >= :from';
            $binds[':from'] = DashboardModel::dayBoundsUtc($params['du'])[0];
        }
        if (($params['au'] ?? '') !== '') {
            $sql .= ' AND o.created_at < :to';
            $binds[':to'] = DashboardModel::dayBoundsUtc($params['au'])[1];
        }
        return [$sql, $binds];
    }

    public function count(array $params = []): int
    {
        [$where, $binds] = $this->where($params);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM orders o WHERE $where");
        $stmt->execute($binds);
        return (int) $stmt->fetchColumn();
    }

    /** Montant total (ariary) de toutes les commandes trouvées, pas seulement de la page affichée. */
    public function totalAmount(array $params = []): int
    {
        [$where, $binds] = $this->where($params);
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(l.quantity * l.unit_price), 0)
             FROM orders o JOIN order_lines l ON l.order_id = o.id WHERE $where"
        );
        $stmt->execute($binds);
        return (int) $stmt->fetchColumn();
    }

    /** Une requête pour la page et ses totaux, calculés depuis les prix historiques. */
    public function findPage(int $page, int $perPage, array $params = []): array
    {
        [$where, $binds] = $this->where($params);
        // Plus récentes d'abord par défaut ; à égalité, le numéro départage (pages stables, sans doublon).
        $direction = ($params['ordre'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        $columns = explode(', ', self::SORTS[$params['tri'] ?? 'date'] ?? self::SORTS['date']);
        $orderBy = implode(', ', array_map(fn ($column) => "$column $direction", $columns)) . ", o.id $direction";
        $stmt = $this->db->prepare(
            "SELECT o.*, c.first_name, c.last_name, u.name AS user_name,
                    COALESCE((SELECT SUM(quantity * unit_price) FROM order_lines WHERE order_id = o.id), 0) AS total
             FROM orders o JOIN clients c ON c.id = o.client_id JOIN users u ON u.id = o.user_id
             WHERE $where ORDER BY $orderBy LIMIT :limit OFFSET :offset"
        );
        foreach ($binds as $name => $value) $stmt->bindValue($name, $value);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT o.*, c.first_name, c.last_name, c.deleted_at AS client_deleted_at, u.name AS user_name,
                    COALESCE((SELECT SUM(quantity * unit_price) FROM order_lines WHERE order_id = o.id), 0) AS total
             FROM orders o JOIN clients c ON c.id = o.client_id JOIN users u ON u.id = o.user_id
             WHERE o.id = ? AND o.deleted_at IS NULL'
        );
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function lines(int $id): array
    {
        $stmt = $this->db->prepare(
            'SELECT l.*, p.name AS product_name, quantity * unit_price AS subtotal FROM order_lines l
             JOIN products p ON p.id = l.product_id WHERE l.order_id = ? ORDER BY l.id'
        );
        $stmt->execute([$id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function clients(): array
    {
        return $this->db->query('SELECT id, first_name, last_name FROM clients WHERE deleted_at IS NULL ORDER BY last_name, first_name')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function products(): array
    {
        return $this->db->query('SELECT id, name, price FROM products WHERE deleted_at IS NULL ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function canManage(array $order, array $actor): bool
    {
        return $actor['role'] !== 'utilisateur' || (int) $order['user_id'] === (int) $actor['id'];
    }

    /** Les mêmes transitions servent à afficher les boutons et à contrôler les POST. */
    public static function transitions(array $order, array $actor): array
    {
        if (!self::canManage($order, $actor)) return [];
        $next = match ($order['status']) {
            'draft' => ['validated'],
            'validated' => ['delivered'],
            default => [],
        };
        if (in_array($actor['role'], ['gestionnaire', 'administrateur'], true)
            && in_array($order['status'], ['draft', 'validated'], true)) {
            $next[] = 'cancelled';
        }
        return $next;
    }

    /** Du premier changement au dernier ; l'identifiant départage les dates identiques. */
    public function statusHistory(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT h.*, u.name AS user_name FROM order_status_history h
             LEFT JOIN users u ON u.id = h.user_id
             WHERE h.order_id = ? ORDER BY h.created_at ASC, h.id ASC'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function changeStatus(int $id, string $status, array $actor): void
    {
        $this->db->beginTransaction();
        try {
            $order = $this->writable($id, $actor);
            if ($status === 'cancelled' && !in_array($actor['role'], ['gestionnaire', 'administrateur'], true)) {
                throw new RuntimeException('L’annulation est réservée au gestionnaire ou à l’administrateur.', 403);
            }
            if (!in_array($status, self::transitions($order, $actor), true)) {
                throw new RuntimeException('Ce changement de statut est impossible. Rechargez la commande pour consulter son état actuel.', 409);
            }
            if ($status === 'validated' && $this->lines($id) === []) {
                throw new RuntimeException('Une commande sans ligne ne peut pas être validée.', 409);
            }
            // Le statut est relu dans la transaction ; un formulaire ancien ne peut pas revenir en arrière.
            $stmt = $this->db->prepare('UPDATE orders SET status = ? WHERE id = ? AND status = ? AND deleted_at IS NULL');
            $stmt->execute([$status, $id, $order['status']]);
            if ($stmt->rowCount() !== 1) throw new RuntimeException('La commande a changé. Rechargez la page.', 409);
            // L'événement est validé dans la même transaction que le nouveau statut.
            $this->db->prepare('INSERT INTO order_status_history (order_id, old_status, new_status, user_id) VALUES (?, ?, ?, ?)')
                ->execute([$id, $order['status'], $status, (int) $actor['id']]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Vérification répétée dans la transaction : les champs cachés ne décident jamais des droits. */
    private function writable(int $id, array $actor): array
    {
        $order = $this->findById($id);
        if ($order === null) throw new RuntimeException('Commande introuvable.', 404);
        if (!self::canManage($order, $actor)) throw new RuntimeException('Vous ne pouvez modifier que vos propres commandes.', 403);
        return $order;
    }

    /** Création / remplacement atomique des lignes d'un brouillon. */
    public function save(?int $id, array $input, array $actor): int
    {
        $this->db->beginTransaction();
        try {
            $oldLines = [];
            $order = null;
            if ($id !== null) {
                $order = $this->writable($id, $actor);
                if ($order['status'] !== 'draft') throw new RuntimeException('Seul un brouillon peut être modifié.', 409);
                foreach ($this->lines($id) as $line) $oldLines[(int) $line['product_id']] = $line;
            }
            $errors = [];
            $clientId = filter_var($input['client_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $stmt = $this->db->prepare('SELECT id FROM clients WHERE id = ? AND deleted_at IS NULL');
            $stmt->execute([$clientId]);
            // Un client archivé reste attaché à une commande existante.
            if (!$stmt->fetchColumn() && ($order === null || (int) $order['client_id'] !== $clientId)) {
                $errors['client_id'] = 'Veuillez choisir un client existant.';
            }
            $rows = $input['lines'] ?? [];
            if (!is_array($rows) || count($rows) < 1 || count($rows) > 100) {
                $errors['lines'] = 'Une commande doit contenir entre 1 et 100 lignes.';
                $rows = [];
            }
            $lines = [];
            $seen = [];
            foreach (array_values($rows) as $i => $row) {
                $row = is_array($row) ? $row : [];
                if (($row['product_id'] ?? '') === '' && in_array($row['quantity'] ?? '', ['', '1'], true)) continue;
                $productId = filter_var($row['product_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $quantity = filter_var($row['quantity'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]);
                $stmt = $this->db->prepare('SELECT price FROM products WHERE id = ? AND deleted_at IS NULL');
                $stmt->execute([$productId]);
                $product = $stmt->fetch(PDO::FETCH_ASSOC);
                if (!$productId || (!$product && !isset($oldLines[$productId]))) {
                    $errors['product_' . $i] = 'Veuillez choisir un produit disponible.';
                } elseif (isset($seen[$productId])) {
                    $errors['product_' . $i] = 'Produit déjà présent : modifiez sa quantité.';
                }
                if (!$quantity) $errors['quantity_' . $i] = 'La quantité doit être un entier entre 1 et 1 000.';
                $seen[$productId ?: 0] = true;
                // Prix conservé pour un produit déjà dans le brouillon ; prix catalogue pour un nouvel ajout.
                $lines[] = [$productId, $quantity, (int) ($oldLines[$productId]['unit_price'] ?? $product['price'] ?? 0)];
            }
            if ($lines === []) $errors['lines'] = 'Ajoutez au moins un produit à la commande.';
            if ($errors !== []) throw new OrderValidationException($errors);
            if ($id === null) {
                $stmt = $this->db->prepare("INSERT INTO orders (client_id, user_id, status) VALUES (?, ?, 'draft')");
                $stmt->execute([$clientId, $actor['id']]);
                $id = (int) $this->db->lastInsertId();
            } else {
                $this->db->prepare('UPDATE orders SET client_id = ? WHERE id = ?')->execute([$clientId, $id]);
                $this->db->prepare('DELETE FROM order_lines WHERE order_id = ?')->execute([$id]);
            }
            $stmt = $this->db->prepare('INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
            foreach ($lines as $line) $stmt->execute([$id, ...$line]);
            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
