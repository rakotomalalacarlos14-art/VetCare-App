<?php

declare(strict_types=1);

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

    public function archive(string $type, int $id, array $actor): void
    {
        if (!in_array($actor['role'], ['gestionnaire', 'administrateur'], true)) {
            throw new RuntimeException('La suppression est réservée au gestionnaire ou à l’administrateur.', 403);
        }
        $table = $this->table($type);
        $stmt = $this->db->prepare("UPDATE $table SET deleted_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL");
        $stmt->execute([$id]);
        if ($stmt->rowCount() !== 1) throw new RuntimeException('Élément introuvable ou déjà supprimé.', 404);
    }
}
