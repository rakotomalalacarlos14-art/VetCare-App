<?php
/**
 * Tableau de bord.
 * Variables : $today (AAAA-MM-JJ), $todayByStatus ([statut => nombre]), $todayCount (hors annulées),
 * $periodStart, $periodEnd (AAAA-MM-JJ), $revenue (['revenue' => ariary, 'orders' => nombre]).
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
</div>
