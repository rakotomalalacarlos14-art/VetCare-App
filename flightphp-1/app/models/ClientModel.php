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
        // TODO membre 1
        return [];
    }

    /** Nombre total de clients (non supprimés), pour calculer le nombre de pages. */
    public function count(): int
    {
        // TODO membre 1
        return 0;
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
