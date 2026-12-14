<?php

/** Préférences d'un compte (langue, notifications), enregistrées dans la base. */
declare(strict_types=1);

class UserPreferenceModel
{
    /** Langues proposées : code => nom affiché dans sa propre langue. */
    public const LOCALES = ['fr' => 'Français', 'en' => 'English'];
    public const DEFAULTS = ['locale' => 'fr', 'notifications' => true];

    public function __construct(private PDO $db) {}

    /** Préférences du compte ; valeurs par défaut s'il n'a encore rien enregistré. */
    public function find(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT locale, notifications FROM user_preferences WHERE user_id = ?');
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return self::DEFAULTS;
        }
        return ['locale' => $row['locale'], 'notifications' => (int) $row['notifications'] === 1];
    }

    /** Crée ou remplace les préférences du compte ; une langue inconnue est refusée. */
    public function save(int $userId, string $locale, bool $notifications): void
    {
        if (!isset(self::LOCALES[$locale])) {
            throw new InvalidArgumentException('Langue inconnue.');
        }
        $stmt = $this->db->prepare(
            'INSERT INTO user_preferences (user_id, locale, notifications, updated_at)
             VALUES (:user, :locale, :notifications, CURRENT_TIMESTAMP)
             ON CONFLICT (user_id) DO UPDATE SET
                 locale = excluded.locale,
                 notifications = excluded.notifications,
                 updated_at = excluded.updated_at'
        );
        $stmt->execute([':user' => $userId, ':locale' => $locale, ':notifications' => $notifications ? 1 : 0]);
    }
}
