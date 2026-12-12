<?php
// Liens de vérification d'adresse e-mail (inscription et changement d'adresse).

declare(strict_types=1);

class EmailVerificationModel
{
    /** Durée de validité d'un lien, en heures. */
    public const LIFETIME_HOURS = 24;

    /** Au plus MAX_REQUESTS liens par compte pendant WINDOW_MINUTES minutes (même règle qu'à l'étape 1). */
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

    /** Crée un lien pour confirmer $email et renvoie le jeton en clair, à mettre dans le lien. */
    public function create(int $userId, string $email): string
    {
        $token = bin2hex(random_bytes(32));
        $stmt = $this->db->prepare(
            'INSERT INTO email_verifications (user_id, email, token_hash, expires_at) VALUES (:user, :email, :hash, :expires)'
        );
        $stmt->execute([
            ':user'    => $userId,
            ':email'   => $email,
            ':hash'    => self::hash($token),
            ':expires' => gmdate('Y-m-d H:i:s', time() + self::LIFETIME_HOURS * 3600),
        ]);
        return $token;
    }

    /** Vrai si ce compte a déjà reçu le nombre maximal de liens dans la période. */
    public function tooManyRequests(int $userId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM email_verifications WHERE user_id = :user AND created_at > :since');
        $stmt->execute([':user' => $userId, ':since' => gmdate('Y-m-d H:i:s', time() - self::WINDOW_MINUTES * 60)]);
        return (int) $stmt->fetchColumn() >= self::MAX_REQUESTS;
    }

    /** Nouvelle adresse en attente de confirmation (lien encore valable), ou null. */
    public function pendingChange(int $userId, string $currentEmail): ?string
    {
        $stmt = $this->db->prepare(
            'SELECT email FROM email_verifications
             WHERE user_id = :user AND used_at IS NULL AND expires_at > :now AND email <> :current
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':user' => $userId, ':now' => gmdate('Y-m-d H:i:s'), ':current' => $currentEmail]);
        $email = $stmt->fetchColumn();
        return $email === false ? null : $email;
    }

    /** Renvoie ['status' => 'ok' | 'inconnu' | 'expire' | 'utilise', 'verification' => ligne ou null]. */
    public function check(string $token): array
    {
        if (preg_match('/^[0-9a-f]{64}$/', $token) !== 1) {
            return ['status' => 'inconnu', 'verification' => null];
        }
        $stmt = $this->db->prepare(
            'SELECT id, user_id, email, expires_at, used_at FROM email_verifications WHERE token_hash = :hash'
        );
        $stmt->execute([':hash' => self::hash($token)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $status = match (true) {
            $row === false                            => 'inconnu',
            $row['used_at'] !== null                  => 'utilise',
            $row['expires_at'] <= gmdate('Y-m-d H:i:s') => 'expire',
            default                                   => 'ok',
        };
        return ['status' => $status, 'verification' => $row === false ? null : $row];
    }

    /**
     * Confirme l'adresse en une seule transaction : le lien est consommé, l'adresse du compte
     * devient celle du lien et elle est marquée vérifiée. Les autres liens du compte sont annulés.
     * Renvoie 'ok', 'utilise' (lien consommé entre-temps) ou 'prise' (adresse prise par un autre compte).
     */
    public function confirm(array $verification): string
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'UPDATE email_verifications SET used_at = :now WHERE id = :id AND used_at IS NULL AND expires_at > :now'
            );
            $stmt->execute([':now' => $now, ':id' => $verification['id']]);
            if ($stmt->rowCount() !== 1) {
                $this->db->rollBack();
                return 'utilise';
            }
            $taken = $this->db->prepare('SELECT COUNT(*) FROM users WHERE email = :email AND id <> :id');
            $taken->execute([':email' => $verification['email'], ':id' => $verification['user_id']]);
            if ((int) $taken->fetchColumn() > 0) {
                $this->db->rollBack();
                return 'prise';
            }
            $this->db->prepare('UPDATE users SET email = :email, email_verified_at = :now WHERE id = :id')
                ->execute([':email' => $verification['email'], ':now' => $now, ':id' => $verification['user_id']]);
            $this->db->prepare('UPDATE email_verifications SET used_at = :now WHERE user_id = :user AND used_at IS NULL')
                ->execute([':now' => $now, ':user' => $verification['user_id']]);
            $this->db->commit();
            return 'ok';
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
