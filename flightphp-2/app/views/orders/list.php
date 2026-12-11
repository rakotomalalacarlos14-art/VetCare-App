<div class="page-header">
    <h1>Commandes</h1>
    <a class="btn" href="/commandes/nouveau">+ Nouvelle commande</a>
</div>
<?php if ($total === 0): ?>
    <div class="empty-state" role="status">
        <p><strong>Aucune commande pour le moment.</strong></p>
        <p>Cliquez sur « Nouvelle commande » pour enregistrer votre premier brouillon.</p>
    </div>
<?php else: ?>
    <p class="muted" role="status">
        <?= (int) $total ?> commande<?= $total > 1 ? 's' : '' ?><?= has_filters($params) ? ' trouvée' . ($total > 1 ? 's' : '') : '' ?><?php if ($totalAmount !== null): ?>,
        montant total : <strong><?= e(money($totalAmount)) ?></strong><?php endif; ?>
    </p>
    <div class="order-table-scroll" role="region" aria-label="Liste des commandes" tabindex="0">
        <table class="table order-table">
            <thead><tr><th scope="col">Commande</th><th scope="col">Client</th><th scope="col">Auteur</th><th scope="col">Statut</th><th scope="col">Date</th><th scope="col" class="num">Total</th></tr></thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><a href="/commandes/<?= (int) $order['id'] ?>">N°<?= (int) $order['id'] ?></a></td>
                        <td><?= e($order['first_name'] . ' ' . $order['last_name']) ?></td>
                        <td><?= e($order['user_name']) ?></td>
                        <td><?= e(OrderModel::STATUSES[$order['status']]) ?></td>
                        <td><?= e(local_date_fr($order['created_at'])) ?></td>
                        <td class="num"><?= e(money((int) $order['total'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pageCount > 1): ?>
        <nav class="pagination" aria-label="Pagination des commandes">
            <?php if ($page > 1): ?><a href="<?= e(list_url('/commandes', $params, ['page' => $page - 1])) ?>">← Précédent</a><?php else: ?><span class="disabled">← Précédent</span><?php endif; ?>
            <span>Page <?= (int) $page ?> sur <?= (int) $pageCount ?></span>
            <?php if ($page < $pageCount): ?><a href="<?= e(list_url('/commandes', $params, ['page' => $page + 1])) ?>">Suivant →</a><?php else: ?><span class="disabled">Suivant →</span><?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
</div>
