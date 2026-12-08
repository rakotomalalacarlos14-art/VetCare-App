<?php
// Accès à la table clients. Toutes les requêtes SQL sur les clients sont ici.
// Les clients supprimés (deleted_at rempli) ne doivent jamais apparaître.

declare(strict_types=1);

class ClientModel
{
    public function __construct(private PDO $db)
    {
    }

    // ================= LECTURE (membre 1) =================

    /** Clients d'une page (LIMIT/OFFSET), triés par nom. */
    public function findPage(int $page, int $perPage): array
    {
        // Seule la page demandée est lue en base (pagination côté serveur).
        $stmt = $this->db->prepare(
            'SELECT id, first_name, last_name, email, phone
             FROM clients
             WHERE deleted_at IS NULL
             ORDER BY last_name, first_name, id
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Nombre total de clients (non supprimés), pour calculer le nombre de pages. */
    public function count(): int
    {
        return (int) $this->db
            ->query('SELECT COUNT(*) FROM clients WHERE deleted_at IS NULL')
            ->fetchColumn();
    }

    /** Un client par son id, ou null s'il n'existe pas ou s'il est supprimé. */
    public function findById(int $id): ?array
    {
        // TODO membre 1
        return null;
    }

    /** Animaux (non supprimés) d'un client, pour la fiche détail. */
    public function findAnimals(int $clientId): array
    {
        // TODO membre 1
        return [];
    }

    // ================= ÉCRITURE (membre 2) =================

    /**
     * Vérifie les données du formulaire.
     * Retourne les erreurs par champ, ex. ['last_name' => 'Le nom est obligatoire.'].
     * Tableau vide = données valides.
     */
    public function validate(array $data): array
    {
        // TODO membre 2
        return [];
    }

    /** Crée un client et retourne son id. */
    public function create(array $data): int
    {
        // TODO membre 2
        throw new LogicException('ClientModel::create() pas encore écrit');
    }

    /** Modifie un client existant. */
    public function update(int $id, array $data): void
    {
        // TODO membre 2
        throw new LogicException('ClientModel::update() pas encore écrit');
    }

    /** Suppression logique : remplit deleted_at au lieu d'effacer la ligne. */
    public function softDelete(int $id): void
    {
        // TODO membre 2
        throw new LogicException('ClientModel::softDelete() pas encore écrit');
    }
}
