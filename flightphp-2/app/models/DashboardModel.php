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

    /**
     * Statuts comptés dans le chiffre d'affaires : la vente est confirmée.
     * Un brouillon n'est pas encore une vente ; une commande annulée n'en est plus une.
     */
    public const REVENUE_STATUSES = ['validated', 'delivered'];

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

    /** Bornes UTC [début inclus, fin exclue] des journées locales $fromDay à $toDay (incluses). */
    public static function rangeBoundsUtc(string $fromDay, string $toDay): array
    {
        return [self::dayBoundsUtc($fromDay)[0], self::dayBoundsUtc($toDay)[1]];
    }

    /** Premier et dernier jour du mois contenant $day (AAAA-MM-JJ). */
    public static function monthOf(string $day): array
    {
        $date = new DateTimeImmutable($day);
        return [$date->format('Y-m-01'), $date->format('Y-m-t')];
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

    /**
     * Chiffre d'affaires entre deux instants UTC : somme de quantité × prix unitaire
     * des lignes des commandes validées ou livrées, créées dans la période.
     * Le prix unitaire est celui enregistré dans la ligne (prix au moment de la commande).
     * Retourne ['revenue' => montant en ariary, 'orders' => nombre de commandes comptées].
     */
    public function revenue(string $fromUtc, string $toUtc): array
    {
        $in = implode(', ', array_map(fn ($s) => "'$s'", self::REVENUE_STATUSES)); // constantes, pas de saisie
        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(l.quantity * l.unit_price), 0) AS revenue,
                    COUNT(DISTINCT o.id) AS orders
             FROM orders o
             JOIN order_lines l ON l.order_id = o.id
             WHERE o.deleted_at IS NULL
               AND o.status IN ($in)
               AND o.created_at >= :from AND o.created_at < :to"
        );
        $stmt->execute([':from' => $fromUtc, ':to' => $toUtc]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return ['revenue' => (int) $row['revenue'], 'orders' => (int) $row['orders']];
    }
}
