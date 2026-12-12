<?php

/** Alertes opérationnelles, indépendantes de la période du chiffre d'affaires. */
declare(strict_types=1);

class AlertModel
{
    public const LOW_STOCK_THRESHOLD = 5;
    public const OVERDUE_DAYS = 7;

    public function __construct(private PDO $db) {}

    /** Produits actifs à stock bas, rupture comprise ; les prestations sont exclues. */
    public function lowStockCount(): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM products
             WHERE deleted_at IS NULL AND kind = 'produit' AND stock <= :threshold"
        );
        $stmt->bindValue(':threshold', self::LOW_STOCK_THRESHOLD, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    /** Limite UTC : strictement plus de sept jours révolus depuis la création. */
    public static function overdueBefore(?DateTimeImmutable $now = null): string
    {
        $utc = new DateTimeZone('UTC');
        $now = ($now ?? new DateTimeImmutable('now', $utc))->setTimezone($utc);
        return $now->modify('-' . self::OVERDUE_DAYS . ' days')->format('Y-m-d H:i:s');
    }

    /** Filtre GET : une limite UTC exacte, sinon valeur ignorée. */
    public static function readCutoff(mixed $value): string
    {
        if (!is_string($value)) return '';
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('UTC'));
        return $date && $date->format('Y-m-d H:i:s') === $value ? $value : '';
    }

    /** Commandes actives validées, créées avant la limite UTC donnée. */
    public function overdueCount(string $beforeUtc): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM orders
             WHERE deleted_at IS NULL AND status = 'validated' AND created_at < :before"
        );
        $stmt->execute([':before' => $beforeUtc]);
        return (int) $stmt->fetchColumn();
    }
}
