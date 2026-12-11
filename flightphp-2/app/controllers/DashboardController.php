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

        render('dashboard/index', [
            'title'         => 'Tableau de bord',
            'today'         => $today,
            'todayByStatus' => $todayByStatus,
            'todayCount'    => array_sum($todayByStatus) - $todayByStatus['cancelled'],
        ]);
    }
}
