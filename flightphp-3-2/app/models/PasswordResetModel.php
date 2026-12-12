<?php
// Jetons de réinitialisation du mot de passe (« mot de passe oublié »).

declare(strict_types=1);

class PasswordResetModel
{
    /** Durée de validité d'un lien, en minutes. */
    public const LIFETIME_MINUTES = 30;

    /** Au plus MAX_REQUESTS demandes par compte pendant WINDOW_MINUTES minutes. */
    public const MAX_REQUESTS = 3;
    public const WINDOW_MINUTES = 15;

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

    /** Vrai si ce compte a déjà fait le nombre maximal de demandes dans la période. */
    public function tooManyRequests(int $userId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM password_resets WHERE user_id = :user AND created_at > :since'
        );
        $stmt->execute([
            ':user'  => $userId,
            ':since' => gmdate('Y-m-d H:i:s', time() - self::WINDOW_MINUTES * 60),
        ]);
        return (int) $stmt->fetchColumn() >= self::MAX_REQUESTS;
    }

    /**
     * Retrouve la demande correspondant à un jeton reçu dans un lien.
     * Renvoie ['status' => 'ok' | 'inconnu' | 'expire' | 'utilise', 'reset' => ligne ou null].
     */
    public function check(string $token): array
    {
        if (preg_match('/^[0-9a-f]{64}$/', $token) !== 1) {
            return ['status' => 'inconnu', 'reset' => null];
        }
        $stmt = $this->db->prepare('SELECT id, user_id, expires_at, used_at FROM password_resets WHERE token_hash = :hash');
        $stmt->execute([':hash' => self::hash($token)]);
        $reset = $stmt->fetch(PDO::FETCH_ASSOC);

        $status = match (true) {
            $reset === false                            => 'inconnu',
            $reset['used_at'] !== null                  => 'utilise',
            $reset['expires_at'] <= gmdate('Y-m-d H:i:s') => 'expire',
            default                                     => 'ok',
        };
        return ['status' => $status, 'reset' => $reset === false ? null : $reset];
    }

    /**
     * Change le mot de passe et « consomme » le jeton, en une seule transaction.
     * Le jeton n'est marqué utilisé que s'il ne l'était pas encore : deux envois simultanés
     * du même lien ne peuvent pas réussir tous les deux. Les autres liens du compte sont annulés.
     * Renvoie false si le jeton a été utilisé entre-temps.
     */
    public function resetPassword(array $reset, string $password): bool
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE password_resets SET used_at = :now WHERE id = :id AND used_at IS NULL AND expires_at > :now'
            );
            $stmt->execute([':now' => $now, ':id' => $reset['id']]);
            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }
            (new UserModel($this->db))->updatePassword((int) $reset['user_id'], $password);
            $this->db->prepare('UPDATE password_resets SET used_at = :now WHERE user_id = :user AND used_at IS NULL')
                ->execute([':now' => $now, ':user' => $reset['user_id']]);
            $this->db->commit();
            return true;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
