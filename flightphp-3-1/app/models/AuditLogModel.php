<?php

declare(strict_types=1);

/** Journal sans texte libre, mot de passe, adresse e-mail ni jeton. */
class AuditLogModel
{
    public const ACTIONS = [
        'login_failed' => 'Connexion échouée',
        'archive' => 'Suppression logique',
        'purge' => 'Suppression définitive',
        'role_changed' => 'Changement de rôle',
    ];

    public function __construct(private PDO $db) {}

    /** L'acteur peut être inconnu lors d'une connexion échouée. */
    public function record(string $action, ?int $actorId, string $targetType, ?int $targetId): int
    {
        $validTarget = match ($action) {
            'login_failed' => $targetType === 'users',
            'role_changed' => $targetType === 'users' && $targetId !== null,
            'archive', 'purge' => in_array($targetType, ['clients', 'products', 'orders'], true) && $targetId !== null,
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
