<?php
// Page « Tableau de bord » : les chiffres clés de la clinique.

declare(strict_types=1);

class DashboardController
{
    /** GET /tableau-de-bord */
    public function index(): void
    {
        $model = new DashboardModel(Flight::db());

        // Commandes du jour : créées aujourd'hui (heure de Madagascar), hors annulées.
        $today = DashboardModel::today();
        $todayByStatus = $model->ordersByStatus(...DashboardModel::dayBoundsUtc($today));

        // Chiffre d'affaires du mois en cours (le choix de la période viendra ensuite).
        [$monthStart, $monthEnd] = DashboardModel::monthOf($today);
        $revenue = $model->revenue(...DashboardModel::rangeBoundsUtc($monthStart, $monthEnd));

        render('dashboard/index', [
            'title'         => 'Tableau de bord',
            'today'         => $today,
            'todayByStatus' => $todayByStatus,
            'todayCount'    => array_sum($todayByStatus) - $todayByStatus['cancelled'],
            'periodStart'   => $monthStart,
            'periodEnd'     => $monthEnd,
            'revenue'       => $revenue,
        ]);
    }
}
