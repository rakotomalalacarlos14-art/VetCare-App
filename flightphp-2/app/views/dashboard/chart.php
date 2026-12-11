<?php
/**
 * Graphique en barres : évolution du chiffre d'affaires (HTML et CSS, sans bibliothèque).
 * Variable : $series (unit, points : voir DashboardModel::revenueSeries).
 * Les mêmes chiffres sont disponibles en tableau sous le graphique.
 */
$points = $series['points'];
$max = $points === [] ? 0 : max(array_column($points, 'revenue'));
$ticks = DashboardModel::axisTicks($max);
$top = end($ticks);
$labelEvery = (int) ceil(count($points) / 5); // 5 dates au plus sous l'axe, lisibles sur téléphone
$ordersText = fn (int $n): string => $n . ' commande' . ($n > 1 ? 's' : '');
?>
<figure class="card chart">
    <figcaption><h3>Chiffre d'affaires par <?= e($series['unit']) ?> (en ariary)</h3></figcaption>

    <?php if ($max === 0): ?>
        <p class="muted">Aucune vente validée ou livrée sur cette période.</p>
    <?php elseif (count($points) === 1): ?>
        <p class="muted">Choisissez une période de plusieurs jours pour voir l'évolution.</p>
    <?php else: ?>
        <div class="chart-plot" role="img" aria-label="Graphique en barres du chiffre d'affaires par <?= e($series['unit']) ?>. Les chiffres sont dans le tableau qui suit.">
            <div class="chart-axis">
                <?php foreach ($ticks as $tick): ?>
                    <span style="bottom: <?= round($tick / $top * 100, 2) ?>%"><?= number_format($tick, 0, ',', ' ') ?></span>
                <?php endforeach; ?>
                <?php // Réserve la largeur de la plus longue graduation. ?>
                <span class="chart-axis-size"><?= number_format($top, 0, ',', ' ') ?></span>
            </div>
            <div class="chart-bars">
                <?php foreach ($ticks as $tick): ?>
                    <div class="chart-grid" style="bottom: <?= round($tick / $top * 100, 2) ?>%"></div>
                <?php endforeach; ?>
                <?php foreach ($points as $i => $point): ?>
                    <div class="chart-col<?= $i >= count($points) / 2 ? ' chart-col-end' : '' ?>">
                        <?php if ($point['revenue'] > 0): ?>
                            <div class="chart-bar" style="height: <?= round($point['revenue'] / $top * 100, 2) ?>%"></div>
                        <?php endif; ?>
                        <?php if ($i % $labelEvery === 0): ?><span class="chart-label"><?= e($point['short']) ?></span><?php endif; ?>
                        <div class="chart-tip"><strong><?= e(money($point['revenue'])) ?></strong><br><?= e($point['label']) ?><br><?= $ordersText($point['orders']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <details>
            <summary>Voir les chiffres en tableau</summary>
            <table class="table">
                <thead><tr><th scope="col"><?= e(mb_convert_case($series['unit'], MB_CASE_TITLE)) ?></th><th scope="col" class="num">Commandes</th><th scope="col" class="num">Chiffre d'affaires</th></tr></thead>
                <tbody>
                    <?php foreach ($points as $point): ?>
                        <tr><td><?= e($point['label']) ?></td><td class="num"><?= $point['orders'] ?></td><td class="num"><?= e(money($point['revenue'])) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </details>
    <?php endif; ?>
</figure>
