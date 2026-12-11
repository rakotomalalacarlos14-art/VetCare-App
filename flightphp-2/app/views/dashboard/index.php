<?php
/**
 * Tableau de bord.
 * Variables : $today (AAAA-MM-JJ), $todayByStatus ([statut => nombre]), $todayCount (hors annulées),
 * $periodStart, $periodEnd (AAAA-MM-JJ), $revenue (['revenue' => ariary, 'orders' => nombre]),
 * $pendingCount (toutes les commandes en attente), $pending (les plus anciennes d'entre elles).
 */
?>
<h1>Tableau de bord</h1>

<div class="stats">
    <section class="card stat">
        <h2>Commandes du jour</h2>
        <p class="stat-value"><?= $todayCount ?></p>
        <p class="muted">
            <?= e(date_fr($today)) ?> :
            <?= $todayByStatus['draft'] ?> brouillon<?= $todayByStatus['draft'] > 1 ? 's' : '' ?>,
            <?= $todayByStatus['validated'] ?> validée<?= $todayByStatus['validated'] > 1 ? 's' : '' ?>,
            <?= $todayByStatus['delivered'] ?> livrée<?= $todayByStatus['delivered'] > 1 ? 's' : '' ?>
            <?php if ($todayByStatus['cancelled'] > 0): ?>
                (et <?= $todayByStatus['cancelled'] ?> annulée<?= $todayByStatus['cancelled'] > 1 ? 's' : '' ?>, non comptée<?= $todayByStatus['cancelled'] > 1 ? 's' : '' ?>)
            <?php endif; ?>
        </p>
    </section>

    <section class="card stat">
        <h2>Chiffre d'affaires</h2>
        <p class="stat-value"><?= e(money($revenue['revenue'])) ?></p>
        <p class="muted">
            Du <?= e(date_fr($periodStart)) ?> au <?= e(date_fr($periodEnd)) ?>,
            <?= $revenue['orders'] ?> commande<?= $revenue['orders'] > 1 ? 's' : '' ?> validée<?= $revenue['orders'] > 1 ? 's' : '' ?> ou livrée<?= $revenue['orders'] > 1 ? 's' : '' ?>
        </p>
    </section>

    <section class="card stat">
        <h2>Commandes en attente</h2>
        <p class="stat-value"><?= $pendingCount ?></p>
        <p class="muted">Brouillon<?= $pendingCount > 1 ? 's' : '' ?> à valider, toutes dates confondues</p>
    </section>
</div>

<h2>Commandes à traiter en premier</h2>
<?php if ($pending === []): ?>
    <div class="empty-state"><p><strong>Aucune commande en attente.</strong></p></div>
<?php else: ?>
    <?php if ($pendingCount > count($pending)): ?>
        <p class="muted">Les <?= count($pending) ?> plus anciennes sur <?= $pendingCount ?>.</p>
    <?php endif; ?>
    <div class="order-table-scroll" role="region" aria-label="Commandes à traiter en premier" tabindex="0">
        <table class="table order-table">
            <thead><tr><th scope="col">Commande</th><th scope="col">Client</th><th scope="col">Date</th><th scope="col">En attente depuis</th><th scope="col" class="num">Total</th></tr></thead>
            <tbody>
                <?php foreach ($pending as $order): ?>
                    <tr>
                        <td><a href="/commandes/<?= (int) $order['id'] ?>">N°<?= (int) $order['id'] ?></a></td>
                        <td><?= e($order['first_name'] . ' ' . $order['last_name']) ?></td>
                        <td><?= e(date_fr(DashboardModel::localDay($order['created_at']))) ?></td>
                        <td><?= e(DashboardModel::waitingSince($order['created_at'], $today)) ?></td>
                        <td class="num"><?= e(money((int) $order['total'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
