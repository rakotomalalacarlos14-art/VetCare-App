<?php
/**
 * Tableau de bord.
 * Variables : $today (AAAA-MM-JJ), $todayByStatus ([statut => nombre]), $todayCount (hors annulées),
 * $period (from, to, choice, du, au, errors : voir DashboardController::readPeriod), $revenue (['revenue' => ariary, 'orders' => nombre]),
 * $series (évolution du chiffre d'affaires, affichée par chart.php),
 * $pendingCount (toutes les commandes en attente), $pending (les plus anciennes d'entre elles),
 * $showAlerts (notifications activées dans les préférences), $lowStock, $overdue, $overdueBefore (alertes).
 */
?>
<h1>Tableau de bord</h1>
<?php if (!$showAlerts): ?>
<p class="muted"><?= e(t('prefs.alerts_off')) ?> <a href="/profil/preferences"><?= e(t('prefs.alerts_on_link')) ?></a></p>
<?php else: ?>
<section class="card" aria-labelledby="alerts-title">
    <h2 id="alerts-title">Alertes à traiter</h2>
    <p class="muted">Situation actuelle, indépendante de la période du chiffre d’affaires.</p>
    <?php if ($lowStock === 0 && $overdue === 0): ?>
        <p role="status">✓ Aucune alerte de stock ou de commande en retard.</p>
    <?php endif; ?>
    <p>⚠ <strong>Stock bas : <?= (int) $lowStock ?> produit<?= $lowStock > 1 ? 's' : '' ?></strong>.
        Stock de 0 à <?= AlertModel::LOW_STOCK_THRESHOLD ?> unités, ruptures comprises.
        <a href="/produits?stock=bas">Voir les produits à stock bas</a>
    </p>
    <p>⏱ <strong>Commandes en retard : <?= (int) $overdue ?></strong>.
        Encore validées plus de <?= AlertModel::OVERDUE_DAYS ?> jours après leur création.
        <a href="<?= e(list_url('/commandes', ['retard' => $overdueBefore])) ?>">Voir les commandes en retard</a>
    </p>
    <p class="muted">Sans date de livraison prévue, le retard est un indicateur de suivi depuis la création.
        La liste liée utilise la limite <?= e($overdueBefore) ?> UTC pour conserver le même instant de référence.</p>
</section>
<?php endif; ?>


<div class="stats">
    <section class="card stat">
        <h2>Commandes du jour</h2>
        <p class="stat-value"><a href="<?= e(list_url('/commandes', ['statut' => 'non-annulees', 'du' => $today, 'au' => $today])) ?>" aria-label="<?= $todayCount ?> : voir les commandes du jour"><?= $todayCount ?></a></p>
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
        <h2>Commandes en attente</h2>
        <p class="stat-value"><a href="/commandes?statut=draft" aria-label="<?= $pendingCount ?> : voir les commandes en attente"><?= $pendingCount ?></a></p>
        <p class="muted">Brouillon<?= $pendingCount > 1 ? 's' : '' ?> à valider, toutes dates confondues</p>
    </section>
</div>

<section aria-labelledby="period-title">
    <h2 id="period-title">Activité sur la période</h2>

    <?= error_summary($period['errors']) ?>

    <nav class="period-choices" aria-label="Périodes rapides">
        <?php foreach (DashboardModel::PERIODS as $key => $label): ?>
            <a href="/tableau-de-bord?periode=<?= e($key) ?>"<?= $period['choice'] === $key && $period['errors'] === [] ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <form class="search-bar period-form" method="get" action="/tableau-de-bord">
        <?php foreach (['du' => 'Du', 'au' => 'Au'] as $field => $label): $error = $period['errors'][$field] ?? null; ?>
            <div class="form-field form-field-small">
                <label for="<?= $field ?>"><?= $label ?></label>
                <input id="<?= $field ?>" name="<?= $field ?>" type="date" required value="<?= e($period[$field]) ?>"
                       min="<?= DashboardModel::DATE_MIN ?>" max="<?= DashboardModel::DATE_MAX ?>"<?= $error ? ' aria-invalid="true" aria-describedby="' . $field . '-error"' : '' ?>>
                <?php if ($error): ?><p class="form-error" id="<?= $field ?>-error"><?= e($error) ?></p><?php endif; ?>
            </div>
        <?php endforeach; ?>
        <button class="btn" type="submit">Appliquer</button>
    </form>

    <?php if ($period['errors'] !== []): ?>
        <p>En attendant la correction, voici les chiffres du mois en cours.</p>
    <?php endif; ?>

    <div class="stats">
        <div class="card stat">
            <h3>Chiffre d'affaires</h3>
            <p class="stat-value"><a href="<?= e(list_url('/commandes', ['statut' => 'ventes', 'du' => $period['from'], 'au' => $period['to']])) ?>" aria-label="<?= e(money($revenue['revenue'])) ?> : voir les commandes comptées"><?= e(money($revenue['revenue'])) ?></a></p>
            <p class="muted">
                <?= $period['from'] === $period['to']
                    ? 'Le ' . e(date_fr($period['from']))
                    : 'Du ' . e(date_fr($period['from'])) . ' au ' . e(date_fr($period['to'])) ?>,
                <?= $revenue['orders'] ?> commande<?= $revenue['orders'] > 1 ? 's' : '' ?> validée<?= $revenue['orders'] > 1 ? 's' : '' ?> ou livrée<?= $revenue['orders'] > 1 ? 's' : '' ?>
            </p>
        </div>
    </div>

    <?php require __DIR__ . '/chart.php'; ?>
</section>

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
                        <td><?= e(local_date_fr($order['created_at'])) ?></td>
                        <td><?= e(DashboardModel::waitingSince($order['created_at'], $today)) ?></td>
                        <td class="num"><?= e(money((int) $order['total'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
