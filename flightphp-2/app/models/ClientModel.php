<?php
// Accès à la table clients. Toutes les requêtes SQL sur les clients sont ici.
// Les clients supprimés (deleted_at rempli) ne doivent jamais apparaître.

declare(strict_types=1);

class ClientModel
{
    /**
     * Longueur maximale de chaque champ (en caractères).
     * Utilisée par le serveur (validate) ET par le formulaire (attribut maxlength) :
     * les deux côtés appliquent toujours la même règle.
     */
    public const MAX = [
        'first_name' => 100,
        'last_name'  => 100,
        'email'      => 254,
        'phone'      => 30,
        'address'    => 255,
    ];

    public function __construct(private PDO $db)
    {
    }

    // ================= LECTURE (membre 1) =================

    /**
     * Colonnes triables : nom dans l'adresse => colonne SQL.
     * Le nom de colonne ne peut pas être un paramètre de requête préparée :
     * on ne met donc dans le SQL QUE des valeurs de cette liste blanche.
     */
    public const SORTS = [
        'nom'    => 'last_name, first_name',
        'prenom' => 'first_name, last_name',
        'date'   => 'created_at',
    ];

    /**
     * Partie WHERE commune à la liste et au comptage, construite à partir des paramètres vérifiés.
     * Retourne [morceau SQL, valeurs à lier]. Les valeurs ne sont JAMAIS collées dans le SQL.
     */
    private function where(array $params): array
    {
        $sql = 'deleted_at IS NULL';
        $binds = [];

        // Recherche dans le nom, le prénom, « prénom nom », l'e-mail et le téléphone.
        if (($params['q'] ?? '') !== '') {
            $sql .= " AND (last_name LIKE :q ESCAPE '\\' OR first_name LIKE :q ESCAPE '\\'
                      OR (first_name || ' ' || last_name) LIKE :q ESCAPE '\\'
                      OR email LIKE :q ESCAPE '\\' OR phone LIKE :q ESCAPE '\\')";
            $binds[':q'] = like_pattern($params['q']);
        }

        // Filtre par date d'enregistrement : « du » (inclus) et « au » (inclus, jusqu'à 23:59:59).
        if (($params['du'] ?? '') !== '') {
            $sql .= ' AND created_at >= :du';
            $binds[':du'] = $params['du'];
        }
        if (($params['au'] ?? '') !== '') {
            $sql .= " AND created_at < date(:au, '+1 day')";
            $binds[':au'] = $params['au'];
        }

        return [$sql, $binds];
    }

    /** Clients d'une page (LIMIT/OFFSET), triés sur l'ensemble des données (côté serveur). */
    public function findPage(array $params, int $page, int $perPage): array
    {
        $direction = $params['ordre'] === 'desc' ? 'DESC' : 'ASC';
        $columns = implode(', ', array_map(
            fn ($c) => "$c $direction",
            explode(', ', self::SORTS[$params['tri']] ?? self::SORTS['nom'])
        ));

        [$where, $binds] = $this->where($params);

        // Seule la page demandée est lue en base (pagination côté serveur).
        // id en dernier : ordre stable entre deux pages quand deux clients ont le même nom.
        $stmt = $this->db->prepare(
            "SELECT id, first_name, last_name, email, phone, created_at
             FROM clients
             WHERE $where
             ORDER BY $columns, id $direction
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

    /** Nombre de clients correspondant à la recherche, pour calculer le nombre de pages. */
    public function count(array $params = []): int
    {
        [$where, $binds] = $this->where($params);
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM clients WHERE $where");
        $stmt->execute($binds);

        return (int) $stmt->fetchColumn();
    }

    /** Un client par son id, ou null s'il n'existe pas ou s'il est supprimé. */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, first_name, last_name, email, phone, address, created_at
             FROM clients
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute([':id' => $id]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);

        return $client === false ? null : $client;
    }

    /** Animaux (non supprimés) d'un client, pour la fiche détail. */
    public function findAnimals(int $clientId): array
    {
        // Une seule requête pour tous les animaux du client (pas une requête par animal : évite le N+1).
        $stmt = $this->db->prepare(
            'SELECT id, name, species, breed, birth_date
             FROM animals
             WHERE client_id = :client_id AND deleted_at IS NULL
             ORDER BY name'
        );
        $stmt->execute([':client_id' => $clientId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ================= ÉCRITURE (membre 2) =================

    /**
     * Vérifie les données du formulaire.
     * Retourne les erreurs par champ, ex. ['last_name' => 'Le nom est obligatoire.'].
     * Tableau vide = données valides.
     */
    public function validate(array $data): array
    {
        $errors = [];
        foreach (['first_name' => 'Le prénom', 'last_name' => 'Le nom'] as $field => $label) {
            if (trim($data[$field] ?? '') === '') {
                $errors[$field] = "$label est obligatoire.";
            }
        }
        if (($data['email'] ?? '') !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Veuillez saisir une adresse e-mail valide.';
        }
        if (($data['phone'] ?? '') !== '' &&
            (!preg_match('/^\+?[0-9 ()-]+$/D', $data['phone']) || !preg_match('/[0-9]/', $data['phone']))) {
            $errors['phone'] = 'Veuillez saisir un numéro de téléphone valide.';
        }
        // Longueurs maximales : vérifiées ici même si le navigateur les applique déjà
        // (une requête envoyée avec curl ou un formulaire modifié passe outre le navigateur).
        foreach (self::MAX as $field => $max) {
            if (!isset($errors[$field]) && mb_strlen($data[$field] ?? '') > $max) {
                $errors[$field] = "Ce champ ne doit pas dépasser $max caractères.";
            }
        }
        return $errors;
    }

    /** Crée un client et retourne son id. */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare('INSERT INTO clients (first_name, last_name, email, phone, address) VALUES (:first_name, :last_name, :email, :phone, :address)');
        $stmt->execute($data);
        return (int) $this->db->lastInsertId();
    }

    /** Modifie un client existant. */
    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare('UPDATE clients SET first_name = :first_name, last_name = :last_name, email = :email, phone = :phone, address = :address WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute($data + ['id' => $id]);
    }

    /** Suppression logique : remplit deleted_at au lieu d'effacer la ligne. */
    public function softDelete(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE clients SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
    }
}
