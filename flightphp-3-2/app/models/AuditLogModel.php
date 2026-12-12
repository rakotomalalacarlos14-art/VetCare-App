<?php

declare(strict_types=1);

/** Journal sans texte libre, mot de passe, adresse e-mail ni jeton. */
class AuditLogModel
{
    public const ACTIONS = [
        'login_failed' => 'Connexion échouée',
        'archive' => 'Suppression logique',
        'purge' => 'Suppression définitive',
        'restore' => 'Restauration',
        'role_changed' => 'Changement de rôle',
    ];

    public function __construct(private PDO $db) {}

    /** Filtres validés côté serveur ; la date est un jour UTC. */
    public static function filters(array $query): array
    {
        $filters = [];
        foreach (['action', 'user', 'date'] as $key) {
            $value = $query[$key] ?? '';
            if (!is_string($value)) throw new RuntimeException('Filtre invalide.', 422);
            $filters[$key] = trim($value);
        }
        if ($filters['action'] !== '' && !isset(self::ACTIONS[$filters['action']])) {
            throw new RuntimeException('Action inconnue.', 422);
        }
        if ($filters['user'] !== '' && filter_var($filters['user'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) {
            throw new RuntimeException('Identifiant utilisateur invalide.', 422);
        }
        if ($filters['date'] !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $filters['date'], new DateTimeZone('UTC'));
            if (!$date || $date->format('Y-m-d') !== $filters['date']) throw new RuntimeException('Date invalide.', 422);
        }
        return $filters;
    }

    private function conditions(array $filters): array
    {
        $filters = self::filters($filters);
        $where = []; $values = [];
        if ($filters['action'] !== '') { $where[] = 'l.action = :action'; $values[':action'] = $filters['action']; }
        if ($filters['user'] !== '') {
            $where[] = "(l.actor_id = :user OR (l.target_type = 'users' AND l.target_id = :user))";
            $values[':user'] = (int) $filters['user'];
        }
        if ($filters['date'] !== '') {
            $where[] = 'l.created_at >= :start AND l.created_at < :end';
            $values[':start'] = $filters['date'] . ' 00:00:00';
            $values[':end'] = (new DateTimeImmutable($values[':start'], new DateTimeZone('UTC')))->modify('+1 day')->format('Y-m-d H:i:s');
        }
        return [$where ? ' WHERE ' . implode(' AND ', $where) : '', $values];
    }

    public function count(array $filters): int
    {
        [$where, $values] = $this->conditions($filters);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM audit_logs l' . $where);
        $stmt->execute($values);
        return (int) $stmt->fetchColumn();
    }

    public function page(array $filters, int $page, int $perPage = 20): array
    {
        if ($page < 1 || $perPage < 1 || $perPage > 100) throw new InvalidArgumentException('Pagination invalide.');
        [$where, $values] = $this->conditions($filters);
        $stmt = $this->db->prepare('SELECT l.*, u.name AS actor_name FROM audit_logs l LEFT JOIN users u ON u.id = l.actor_id'
            . $where . ' ORDER BY l.created_at DESC, l.id DESC LIMIT :limit OFFSET :offset');
        foreach ($values as $key => $value) $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** L'acteur peut être inconnu lors d'une connexion échouée. */
    public function record(string $action, ?int $actorId, string $targetType, ?int $targetId): int
    {
        $validTarget = match ($action) {
            'login_failed' => $targetType === 'users',
            'role_changed' => $targetType === 'users' && $targetId !== null,
            'archive', 'purge', 'restore' => in_array($targetType, ['clients', 'products', 'orders'], true) && $targetId !== null,
            default => false,
        };
        if (!$validTarget || ($actorId !== null && $actorId <= 0) || ($targetId !== null && $targetId <= 0)) {
            throw new InvalidArgumentException('Action ou identifiant de journal invalide.');
        }
        $stmt = $this->db->prepare(
            'INSERT INTO audit_logs (action, actor_id, target_type, target_id) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$action, $actorId, $targetType, $targetId]);
        return (int) $this->db->lastInsertId();
    }
}
