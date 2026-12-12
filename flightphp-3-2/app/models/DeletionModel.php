<?php

declare(strict_types=1);

require_once __DIR__ . '/AuditLogModel.php';

/** Suppressions des entités gérées par les écrans : clients, produits et commandes. */
class DeletionModel
{
    // Les noms de table et expressions SQL proviennent uniquement de cette liste.
    public const TYPES = [
        'clients' => ['label' => 'Client', 'name' => "first_name || ' ' || last_name"],
        'produits' => ['label' => 'Produit ou prestation', 'name' => 'name'],
        'commandes' => ['label' => 'Commande', 'name' => "'Commande n°' || id"],
    ];
    private const TABLES = ['clients' => 'clients', 'produits' => 'products', 'commandes' => 'orders'];

    public function __construct(private PDO $db) {}

    private function table(string $type): string
    {
        if (!isset(self::TABLES[$type])) throw new RuntimeException('Type introuvable.', 404);
        return self::TABLES[$type];
    }

    public function find(string $type, int $id): ?array
    {
        $table = $this->table($type);
        $name = self::TYPES[$type]['name'];
        $stmt = $this->db->prepare("SELECT id, $name AS name, deleted_at FROM $table WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function countDeleted(): int
    {
        $total = 0;
        foreach (self::TABLES as $table) {
            $total += (int) $this->db->query("SELECT COUNT(*) FROM $table WHERE deleted_at IS NOT NULL")->fetchColumn();
        }
        return $total;
    }

    /** Les identifiants peuvent se répéter entre types : l'ordre inclut type et id. */
    public function deletedPage(int $page, int $perPage): array
    {
        $queries = [];
        foreach (self::TABLES as $type => $table) {
            $name = self::TYPES[$type]['name'];
            $queries[] = "SELECT '$type' AS type, id, $name AS name, deleted_at FROM $table WHERE deleted_at IS NOT NULL";
        }
        $stmt = $this->db->prepare(implode(' UNION ALL ', $queries) . ' ORDER BY deleted_at DESC, type, id DESC LIMIT :limit OFFSET :offset');
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function archive(string $type, int $id, array $actor): void
    {
        if (!in_array($actor['role'], ['gestionnaire', 'administrateur'], true)) {
            throw new RuntimeException('La suppression est réservée au gestionnaire ou à l’administrateur.', 403);
        }
        $table = $this->table($type);
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("UPDATE $table SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL");
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) throw new RuntimeException('Élément introuvable ou déjà supprimé.', 404);
            (new AuditLogModel($this->db))->record('archive', (int) $actor['id'], $table, $id);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Restauration isolée : aucun élément lié n'est restauré implicitement. */
    public function restore(string $type, int $id, array $actor): void
    {
        if ($actor['role'] !== 'administrateur') {
            throw new RuntimeException('La restauration est réservée à l’administrateur.', 403);
        }
        $table = $this->table($type);
        $this->db->beginTransaction();
        try {
            if ($this->findDeleted($type, $id) === null) {
                throw new RuntimeException('Élément introuvable ou déjà restauré.', 404);
            }
            $sql = match ($type) {
                'produits' => 'SELECT COUNT(*) FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=? AND c.deleted_at IS NOT NULL',
                'commandes' => 'SELECT COUNT(*) FROM orders o JOIN clients c ON c.id=o.client_id WHERE o.id=? AND c.deleted_at IS NOT NULL',
                default => null,
            };
            if ($sql !== null) {
                $stmt = $this->db->prepare($sql);
                $stmt->execute([$id]);
                if ((int) $stmt->fetchColumn() > 0) {
                    throw new RuntimeException('Restaurez d’abord le client ou la catégorie associé à cet élément.', 409);
                }
            }
            // Les lignes gardent leurs prix historiques, mais leurs produits doivent être actifs.
            if ($type === 'commandes') {
                $stmt = $this->db->prepare('SELECT COUNT(*) FROM order_lines l JOIN products p ON p.id=l.product_id JOIN categories c ON c.id=p.category_id WHERE l.order_id=? AND (p.deleted_at IS NOT NULL OR c.deleted_at IS NOT NULL)');
                $stmt->execute([$id]);
                if ((int) $stmt->fetchColumn() > 0) throw new RuntimeException('Restaurez d’abord les produits et catégories des lignes de cette commande.', 409);
            }
            $stmt = $this->db->prepare("UPDATE $table SET deleted_at=NULL WHERE id=? AND deleted_at IS NOT NULL");
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) throw new RuntimeException('Cet élément a changé. Rechargez la corbeille.', 409);
            (new AuditLogModel($this->db))->record('restore', (int) $actor['id'], $table, $id);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function findDeleted(string $type, int $id): ?array
    {
        $table = $this->table($type);
        $name = self::TYPES[$type]['name'];
        $stmt = $this->db->prepare("SELECT id, $name AS name, deleted_at FROM $table WHERE id = ? AND deleted_at IS NOT NULL");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Les références archivées bloquent aussi l'effacement : leur historique reste lié. */
    public function blockedReason(string $type, int $id): ?string
    {
        $this->table($type);
        $links = match ($type) {
            'clients' => ['SELECT COUNT(*) FROM animals WHERE client_id = ?', 'SELECT COUNT(*) FROM orders WHERE client_id = ?'],
            'produits' => ['SELECT COUNT(*) FROM order_lines WHERE product_id = ?'],
            default => [],
        };
        foreach ($links as $sql) {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);
            if ((int) $stmt->fetchColumn() > 0) {
                return $type === 'clients'
                    ? 'Suppression définitive impossible : ce client possède encore des animaux ou des commandes, même archivés.'
                    : 'Suppression définitive impossible : ce produit est utilisé dans une commande, même archivée.';
            }
        }
        return null;
    }

    public function purge(string $type, int $id, array $actor): void
    {
        if ($actor['role'] !== 'administrateur') {
            throw new RuntimeException('La suppression définitive est réservée à l’administrateur.', 403);
        }
        $table = $this->table($type);
        $this->db->beginTransaction();
        try {
            if ($this->findDeleted($type, $id) === null) {
                throw new RuntimeException('Élément introuvable dans la corbeille. Archivez-le avant de le supprimer définitivement.', 404);
            }
            $blocked = $this->blockedReason($type, $id);
            if ($blocked !== null) throw new RuntimeException($blocked, 409);
            if ($type === 'commandes') {
                $this->db->prepare('DELETE FROM order_lines WHERE order_id = ?')->execute([$id]);
            }
            $stmt = $this->db->prepare("DELETE FROM $table WHERE id = ? AND deleted_at IS NOT NULL");
            $stmt->execute([$id]);
            if ($stmt->rowCount() !== 1) throw new RuntimeException('Cet élément a changé. Rechargez la corbeille.', 409);
            (new AuditLogModel($this->db))->record('purge', (int) $actor['id'], $table, $id);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            // Une référence ajoutée entre-temps reste protégée par les clés étrangères.
            if ($e instanceof PDOException && ($e->errorInfo[1] ?? null) === 19) {
                throw new RuntimeException('Suppression définitive impossible : des données liées doivent être conservées.', 409, $e);
            }
            throw $e;
        }
    }
}
