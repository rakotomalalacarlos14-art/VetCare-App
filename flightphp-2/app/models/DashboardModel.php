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

    /** Périodes proposées d'un clic (?periode=…). La première est celle affichée par défaut. */
    public const PERIODS = [
        'mois'         => 'Ce mois',
        'mois-dernier' => 'Mois dernier',
        '7-jours'      => '7 derniers jours',
        'aujourdhui'   => "Aujourd'hui",
    ];

    /** Dates acceptées dans « Du » et « Au » (utilisées aussi par les attributs min et max du formulaire). */
    public const DATE_MIN = '2000-01-01';
    public const DATE_MAX = '2099-12-31';

    /** Premier et dernier jour (inclus) d'une période de PERIODS, calculés à partir de $today. */
    public static function periodDays(string $period, string $today): array
    {
        $date = new DateTimeImmutable($today);
        return match ($period) {
            'aujourdhui'   => [$today, $today],
            '7-jours'      => [$date->modify('-6 days')->format('Y-m-d'), $today],
            'mois-dernier' => self::monthOf($date->modify('first day of last month')->format('Y-m-d')),
            default        => self::monthOf($today),
        };
    }

    /**
     * Vérifie une période libre. $from et $to valent '' si la date est absente ou invalide.
     * Retourne les erreurs : ['du' => 'message', 'au' => 'message'] (vide si tout est correct).
     */
    public static function validatePeriod(string $from, string $to): array
    {
        $errors = [];
        foreach (['du' => [$from, 'de début'], 'au' => [$to, 'de fin']] as $field => [$day, $label]) {
            if ($day === '') {
                $errors[$field] = "Indiquez une date $label valide.";
            } elseif ($day < self::DATE_MIN || $day > self::DATE_MAX) {
                $errors[$field] = "La date $label doit être comprise entre le " . date_fr(self::DATE_MIN) . ' et le ' . date_fr(self::DATE_MAX) . '.';
            }
        }
        if ($errors === [] && $from > $to) {
            $errors['au'] = 'La date de fin doit être égale ou postérieure à la date de début.';
        }
        return $errors;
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

    /**
     * Nombre de commandes en attente : les brouillons, qui restent à valider.
     * Aucune période ici : un vieux brouillon oublié doit rester visible.
     */
    public function pendingCount(): int
    {
        return (int) $this->db->query(
            "SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND status = 'draft'"
        )->fetchColumn();
    }

    /** Les $limit commandes en attente les plus anciennes, à traiter en premier. */
    public function oldestPending(int $limit): array
    {
        $stmt = $this->db->prepare(
            "SELECT o.id, o.created_at, c.first_name, c.last_name,
                    COALESCE((SELECT SUM(quantity * unit_price) FROM order_lines WHERE order_id = o.id), 0) AS total
             FROM orders o
             JOIN clients c ON c.id = o.client_id
             WHERE o.deleted_at IS NULL AND o.status = 'draft'
             ORDER BY o.created_at, o.id
             LIMIT :limit"
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Date à Madagascar (AAAA-MM-JJ) d'un instant UTC enregistré dans la base. */
    public static function localDay(string $utc): string
    {
        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone(self::TIMEZONE))->format('Y-m-d');
    }

    /** Attente en jours entre la création (instant UTC) et $today (date locale) : « aujourd'hui », « 3 jours ». */
    public static function waitingSince(string $createdUtc, string $today): string
    {
        $days = (int) (new DateTimeImmutable(self::localDay($createdUtc)))->diff(new DateTimeImmutable($today))->format('%r%a');
        return $days <= 0 ? "aujourd'hui" : $days . ' jour' . ($days > 1 ? 's' : '');
    }

    /** Au-delà de ces durées (en jours), le graphique passe des jours aux mois, puis aux années. */
    private const MAX_DAYS_BY_DAY = 62;
    private const MAX_DAYS_BY_MONTH = 1100; // 3 ans

    private const MONTHS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin',
        'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    private const MONTHS_SHORT = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

    /**
     * Évolution du chiffre d'affaires entre deux jours locaux inclus, pour le graphique.
     * Mêmes règles que revenue() : la somme des points est égale au chiffre d'affaires de la période.
     * Les jours à venir sont retirés (une barre à 0 ferait croire à une journée sans vente).
     * Retourne ['unit' => 'jour'|'mois'|'année', 'points' => [['short', 'label', 'revenue', 'orders'], ...]].
     */
    public function revenueSeries(string $fromDay, string $toDay, string $today): array
    {
        $toDay = min($toDay, $today);
        if ($fromDay > $toDay) {
            return ['unit' => 'jour', 'points' => []];
        }

        $start = new DateTimeImmutable($fromDay);
        $end = new DateTimeImmutable($toDay);
        $days = $start->diff($end)->days + 1;
        // Format SQL, format PHP de la même clé, et dernier jour de chaque barre.
        [$unit, $sqlFormat, $phpFormat, $lastDay] = match (true) {
            $days <= self::MAX_DAYS_BY_DAY   => ['jour', '%Y-%m-%d', 'Y-m-d', 'today'],
            $days <= self::MAX_DAYS_BY_MONTH => ['mois', '%Y-%m', 'Y-m', 'last day of this month'],
            default                          => ['année', '%Y', 'Y', 'last day of december this year'],
        };

        [$fromUtc, $toUtc] = self::rangeBoundsUtc($fromDay, $toDay);
        $in = implode(', ', array_map(fn ($s) => "'$s'", self::REVENUE_STATUSES)); // constantes, pas de saisie
        $stmt = $this->db->prepare(
            // '+3 hours' : UTC vers l'heure de Madagascar (pas de changement d'heure en été).
            "SELECT strftime('$sqlFormat', o.created_at, '+3 hours') AS bucket,
                    SUM(l.quantity * l.unit_price) AS revenue,
                    COUNT(DISTINCT o.id) AS orders
             FROM orders o
             JOIN order_lines l ON l.order_id = o.id
             WHERE o.deleted_at IS NULL
               AND o.status IN ($in)
               AND o.created_at >= :from AND o.created_at < :to
             GROUP BY bucket"
        );
        $stmt->execute([':from' => $fromUtc, ':to' => $toUtc]);
        $rows = $stmt->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);

        // Un point par jour, mois ou année, même sans vente : les trous doivent se voir.
        $points = [];
        for ($first = $start; $first <= $end; $first = $last->modify('+1 day')) {
            $bucketEnd = $first->modify($lastDay);
            $last = min($bucketEnd, $end);
            $row = $rows[$first->format($phpFormat)] ?? ['revenue' => 0, 'orders' => 0];
            $month = (int) $first->format('n') - 1;
            [$short, $label, $bucketStart] = match ($unit) {
                'jour' => [$first->format('d/m'), $first->format('d/m/Y'), $first],
                'mois' => [self::MONTHS_SHORT[$month] . $first->format(' y'), self::MONTHS[$month] . $first->format(' Y'), $first->modify('first day of this month')],
                default => [$first->format('Y'), $first->format('Y'), $first->modify('first day of january this year')],
            };
            if ($first > $bucketStart || $last < $bucketEnd) { // mois ou année en partie hors de la période
                $label .= ' (du ' . $first->format('d/m') . ' au ' . $last->format('d/m') . ')';
            }
            $points[] = ['short' => $short, 'label' => $label, 'revenue' => (int) $row['revenue'], 'orders' => (int) $row['orders']];
        }
        return ['unit' => $unit, 'points' => $points];
    }

    /** Graduations rondes de l'axe vertical, de 0 jusqu'au-dessus de $max : [0, 10000, 20000, ...]. */
    public static function axisTicks(int $max): array
    {
        $raw = max($max, 1) / 4;
        $power = 10 ** floor(log10($raw));
        $step = 10 * $power;
        foreach ([1, 2, 5] as $factor) {
            if ($raw <= $factor * $power) {
                $step = $factor * $power;
                break;
            }
        }
        $step = max(1, (int) round($step));
        return range(0, (int) ceil($max / $step) * $step, $step);
    }
}
