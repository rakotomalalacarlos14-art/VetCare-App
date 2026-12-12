<?php
// Jetons de réinitialisation du mot de passe (« mot de passe oublié »).

declare(strict_types=1);

class PasswordResetModel
{
    /** Durée de validité d'un lien, en minutes. */
    public const LIFETIME_MINUTES = 30;

    public function __construct(private PDO $db)
    {
    }

    /** Empreinte stockée en base : le jeton lui-même n'est jamais enregistré. */
    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Crée un jeton pour ce compte et renvoie sa valeur en clair, à mettre dans le lien.
     * 32 octets aléatoires (random_bytes) : impossible à deviner.
     */
    public function create(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        $stmt = $this->db->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (:user, :hash, :expires)'
        );
        $stmt->execute([
            ':user'    => $userId,
            ':hash'    => self::hash($token),
            ':expires' => gmdate('Y-m-d H:i:s', time() + self::LIFETIME_MINUTES * 60),
        ]);
        return $token;
    }
}
