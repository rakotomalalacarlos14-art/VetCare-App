<?php
// Page « Tableau de bord » : les chiffres clés de la clinique.

declare(strict_types=1);

class DashboardController
{
    /** Nombre de commandes en attente détaillées sous les chiffres. */
    private const PENDING_SHOWN = 5;

    /** GET /tableau-de-bord */
    public function index(): void
    {
        $model = new DashboardModel(Flight::db());
        $alerts = new AlertModel(Flight::db());
        $overdueBefore = AlertModel::overdueBefore();
        // Notifications désactivées dans les préférences : les alertes ne sont ni calculées ni affichées.
        $showAlerts = (new UserPreferenceModel(Flight::db()))->find((int) current_user()['id'])['notifications'];

        // Commandes du jour : créées aujourd'hui (heure de Madagascar), hors annulées.
        $today = DashboardModel::today();
        $todayByStatus = $model->ordersByStatus(...DashboardModel::dayBoundsUtc($today));

        // Chiffre d'affaires de la période choisie.
        $period = $this->readPeriod($today);
        $revenue = $model->revenue(...DashboardModel::rangeBoundsUtc($period['from'], $period['to']));

        render('dashboard/index', [
            'title'         => 'Tableau de bord',
            'today'         => $today,
            'showAlerts'    => $showAlerts,
            'lowStock'      => $showAlerts ? $alerts->lowStockCount() : 0,
            'overdue'       => $showAlerts ? $alerts->overdueCount($overdueBefore) : 0,
            'overdueBefore' => $overdueBefore,
            'todayByStatus' => $todayByStatus,
            'todayCount'    => array_sum($todayByStatus) - $todayByStatus['cancelled'],
            'period'        => $period,
            'revenue'       => $revenue,
            'series'        => $model->revenueSeries($period['from'], $period['to'], $today),
            'pendingCount'  => $model->pendingCount(),
            'pending'       => $model->oldestPending(self::PENDING_SHOWN),
        ]);
    }

    /**
     * Période demandée dans l'adresse : dates libres (?du=…&au=…), sinon période rapide (?periode=…),
     * sinon le mois en cours. Des dates incorrectes affichent une erreur et le mois en cours.
     * Retourne from, to (AAAA-MM-JJ, inclus), choice (clé de PERIODS ou '' si dates libres),
     * du, au (valeurs des champs) et errors.
     */
    private function readPeriod(string $today): array
    {
        $query = Flight::request()->query;
        $default = array_key_first(DashboardModel::PERIODS);

        if (!empty($query['du']) || !empty($query['au'])) {
            $from = read_date('du');
            $to = read_date('au');
            $errors = DashboardModel::validatePeriod($from, $to);
            if ($errors === []) {
                return ['from' => $from, 'to' => $to, 'choice' => '', 'du' => $from, 'au' => $to, 'errors' => []];
            }
            [$start, $end] = DashboardModel::periodDays($default, $today);
            return ['from' => $start, 'to' => $end, 'choice' => $default, 'du' => $from, 'au' => $to, 'errors' => $errors];
        }

        $choice = read_choice('periode', array_keys(DashboardModel::PERIODS)) ?: $default;
        [$from, $to] = DashboardModel::periodDays($choice, $today);
        return ['from' => $from, 'to' => $to, 'choice' => $choice, 'du' => $from, 'au' => $to, 'errors' => []];
    }
}
