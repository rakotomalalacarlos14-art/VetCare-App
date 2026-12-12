<h1>Corbeille</h1>
<p>Clients, produits et commandes archivés. L’administrateur peut les restaurer ou demander leur suppression définitive. Les données liées peuvent bloquer une action.</p>
<?php if ($total === 0): ?>
    <div class="empty-state" role="status">
        <p><strong>La corbeille est vide.</strong></p>
        <p>Les éléments apparaîtront ici après leur suppression depuis une fiche client, produit ou commande.</p>
    </div>
<?php else: ?>
    <p><?= (int) $total ?> élément<?= $total > 1 ? 's' : '' ?> archivé<?= $total > 1 ? 's' : '' ?></p>
    <div class="order-table-scroll" role="region" aria-label="Éléments de la corbeille" tabindex="0">
        <table class="table order-table">
            <thead><tr><th scope="col">Type</th><th scope="col">Identifiant</th><th scope="col">Élément</th><th scope="col">Supprimé le</th><th scope="col">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr><td><?= e(DeletionModel::TYPES[$item['type']]['label']) ?></td><td><?= (int) $item['id'] ?></td><td><?= e($item['name']) ?></td><td><?= e(date_fr($item['deleted_at'])) ?></td><td><a href="/corbeille/<?= e($item['type']) ?>/<?= (int) $item['id'] ?>/restaurer">Restaurer</a> · <a href="/corbeille/<?= e($item['type']) ?>/<?= (int) $item['id'] ?>/supprimer">Supprimer définitivement</a></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pageCount > 1): ?>
        <nav class="pagination" aria-label="Pagination de la corbeille">
            <?php if ($page > 1): ?><a href="/corbeille?page=<?= $page - 1 ?>">← Précédent</a><?php endif; ?>
            <span>Page <?= (int) $page ?> sur <?= (int) $pageCount ?></span>
            <?php if ($page < $pageCount): ?><a href="/corbeille?page=<?= $page + 1 ?>">Suivant →</a><?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
<p><a href="/clients">Retour aux clients</a> · <a href="/produits">Produits</a> · <a href="/commandes">Commandes</a></p>
