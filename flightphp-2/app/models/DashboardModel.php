<?php
// Chiffres du tableau de bord. Tous les calculs sont faits en SQL (COUNT, SUM, GROUP BY).
//
// Fuseau horaire : la base enregistre les dates en UTC (CURRENT_TIMESTAMP de SQLite).
// Une « journée » est celle de Madagascar (UTC+3) : on calcule ses bornes à l'heure locale,
// puis on les convertit en UTC pour la requête. Sans cela, une commande passée à 01:00 à Tana
// (22:00 UTC la veille) serait comptée dans la mauvaise journée.

declare(strict_types=1);

class DashboardModel
{
    public const TIMEZONE = 'Indian/Antananarivo';

    public function __construct(private PDO $db)
    {
    }

    /** Bornes UTC [début inclus, fin exclue] de la journée locale contenant $day (AAAA-MM-JJ). */
    public static function dayBoundsUtc(string $day): array
    {
        $local = new DateTimeZone(self::TIMEZONE);
        $utc = new DateTimeZone('UTC');
        $start = new DateTimeImmutable($day . ' 00:00:00', $local);
        return [
            $start->setTimezone($utc)->format('Y-m-d H:i:s'),
            $start->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s'),
        ];
    }

    /** Date du jour à Madagascar (AAAA-MM-JJ). */
    public static function today(): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone(self::TIMEZONE)))->format('Y-m-d');
    }

    /**
     * Nombre de commandes créées entre deux instants UTC, par statut.
     * Les commandes supprimées (deleted_at) ne comptent pas.
     * Retourne ['draft' => 2, 'validated' => 1, ...] (0 pour les statuts absents).
     */
    public function ordersByStatus(string $fromUtc, string $toUtc): array
    {
        $stmt = $this->db->prepare(
            'SELECT status, COUNT(*) AS n
             FROM orders
             WHERE deleted_at IS NULL
               AND created_at >= :from AND created_at < :to
             GROUP BY status'
        );
        $stmt->execute([':from' => $fromUtc, ':to' => $toUtc]);

        $counts = array_fill_keys(array_keys(OrderModel::STATUSES), 0);
        foreach ($stmt->fetchAll(PDO::FETCH_KEY_PAIR) as $status => $n) {
            $counts[$status] = (int) $n;
        }
        return $counts;
    }
}
