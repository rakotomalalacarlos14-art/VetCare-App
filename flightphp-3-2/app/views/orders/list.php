<?php $params += ['retard' => '']; ?>
<div class="page-header">
    <h1>Commandes</h1>
    <a class="btn" href="/commandes/nouveau">+ Nouvelle commande</a>
</div>

<form class="search-bar" method="get" action="/commandes" data-live-search>
    <div class="form-field form-field-small">
        <label for="statut">Statut</label>
        <select id="statut" name="statut">
            <option value="">Tous</option>
            <?php foreach (OrderModel::statusFilters() as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= $params['statut'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-field form-field-small">
        <label for="du">Créée à partir du</label>
        <input id="du" name="du" type="date" value="<?= e($params['du']) ?>">
    </div>
    <div class="form-field form-field-small">
        <label for="au">Jusqu'au</label>
        <input id="au" name="au" type="date" value="<?= e($params['au']) ?>">
    </div>
    <div class="form-field">
        <label><input type="checkbox" name="retard" value="<?= e($params['retard'] ?: AlertModel::overdueBefore()) ?>"<?= $params['retard'] !== '' ? ' checked' : '' ?>> Commandes en retard</label>
        <?php if ($params['retard'] !== ''): ?>
            <span class="muted">Validées et créées avant le <?= e($params['retard']) ?> UTC.</span>
        <?php else: ?><span class="muted">Validées et créées depuis plus de <?= AlertModel::OVERDUE_DAYS ?> jours.</span><?php endif; ?>
    </div>
    <?php // Le tri choisi est conservé quand on change un filtre. ?>
    <input type="hidden" name="tri" value="<?= e($params['tri']) ?>">
    <input type="hidden" name="ordre" value="<?= e($params['ordre']) ?>">
    <button class="btn" type="submit">Appliquer</button>
    <a class="reset-link" href="/commandes">Réinitialiser</a>
</form>

<div id="results">
<?php if ($total === 0 && has_filters($params)): ?>
    <div class="empty-state" role="status">
        <p><strong>✖ Aucune commande trouvée.</strong></p>
        <p>Aucune commande ne correspond aux filtres choisis.</p>
        <p><a class="btn" href="/commandes">Réinitialiser les filtres</a></p>
    </div>
<?php elseif ($total === 0): ?>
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
            <thead><tr>
                <?php foreach (['Commande' => 'numero', 'Client' => 'client', 'Auteur' => 'auteur', 'Statut' => 'statut', 'Date' => 'date', 'Total' => 'total'] as $label => $column): ?>
                    <?= sort_header($label, $column, '/commandes', $params) ?>
                <?php endforeach; ?>
            </tr></thead>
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
