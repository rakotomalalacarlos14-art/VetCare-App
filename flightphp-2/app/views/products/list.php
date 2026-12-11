<?php
/**
 * Liste des produits et prestations.
 * Variables : $products, $total, $page, $pageCount, $params (recherche, filtres, tri et ordre, déjà vérifiés),
 * $categories ([id => nom], pour le filtre).
 */
?>
<div class="page-header">
    <h1>Produits et prestations</h1>
    <?php if (can('gestionnaire')): ?>
        <a class="btn" href="/produits/nouveau">+ Nouveau produit</a>
    <?php endif; ?>
</div>

<form class="search-bar" method="get" action="/produits" role="search" data-live-search>
    <div class="form-field">
        <label for="q">Rechercher un produit</label>
        <input id="q" name="q" type="search" value="<?= e($params['q']) ?>" maxlength="100"
               placeholder="Nom du produit ou de la prestation" autocomplete="off">
    </div>
    <div class="form-field form-field-small">
        <label for="categorie">Catégorie</label>
        <select id="categorie" name="categorie">
            <option value="">Toutes</option>
            <?php foreach ($categories as $catId => $catName): ?>
                <option value="<?= (int) $catId ?>" <?= $params['categorie'] === (string) $catId ? 'selected' : '' ?>><?= e($catName) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-field form-field-small">
        <label for="type">Type</label>
        <select id="type" name="type">
            <option value="">Tous</option>
            <?php foreach (ProductModel::KINDS as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $params['type'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-field form-field-small">
        <label for="stock">Stock</label>
        <select id="stock" name="stock">
            <option value="">Tous</option>
            <?php foreach (ProductModel::STOCK_FILTERS as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $params['stock'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php // Le tri choisi est conservé quand on lance une recherche. ?>
    <input type="hidden" name="tri" value="<?= e($params['tri']) ?>">
    <input type="hidden" name="ordre" value="<?= e($params['ordre']) ?>">
    <button class="btn" type="submit">Appliquer</button>
    <a class="reset-link" href="/produits">Réinitialiser</a>
</form>

<div id="results">
<?php if ($total === 0 && has_filters($params)): ?>
    <div class="empty-state" role="status">
        <p><strong>✖ Aucun produit trouvé.</strong></p>
        <?php if ($params['q'] !== ''): ?>
            <p>Recherche : « <?= e($params['q']) ?> »<?= $params['categorie'] !== '' || $params['type'] !== '' || $params['stock'] !== '' ? ', avec les filtres choisis' : '' ?></p>
        <?php else: ?>
            <p>Aucun élément ne correspond aux filtres choisis.</p>
        <?php endif; ?>
        <p>Vérifiez l'orthographe, essayez un autre mot ou retirez un filtre.</p>
        <p><a class="btn" href="/produits">Réinitialiser la recherche</a></p>
    </div>
<?php elseif ($total === 0): ?>
    <div class="empty-state" role="status">
        <p><strong>Aucun produit pour le moment.</strong></p>
        <?php if (can('gestionnaire')): ?>
            <p>Cliquez sur « Nouveau produit » pour ajouter le premier article ou la première prestation.</p>
        <?php else: ?>
            <p>Un gestionnaire doit d'abord ajouter les produits de la clinique.</p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <p class="muted" role="status"><?= $total ?> produit<?= $total > 1 ? 's' : '' ?><?= has_filters($params) ? ' trouvé' . ($total > 1 ? 's' : '') : '' ?></p>

    <table class="table">
        <thead>
            <tr>
                <?= sort_header('Nom', 'nom', '/produits', $params) ?>
                <?= sort_header('Catégorie', 'categorie', '/produits', $params) ?>
                <th>Type</th>
                <?= sort_header('Prix', 'prix', '/produits', $params) ?>
                <?= sort_header('Stock', 'stock', '/produits', $params) ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td><a href="/produits/<?= (int) $product['id'] ?>"><?= e($product['name']) ?></a></td>
                    <td><?= e($product['category_name']) ?></td>
                    <td><?= e(ProductModel::KINDS[$product['kind']]) ?></td>
                    <td class="num"><?= e(money((int) $product['price'])) ?></td>
                    <td class="num"><?= $product['stock'] === null ? '—' : (int) $product['stock'] ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($pageCount > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($page > 1): ?>
                <a href="<?= e(list_url('/produits', $params, ['page' => $page - 1])) ?>">← Précédent</a>
            <?php else: ?>
                <span class="disabled">← Précédent</span>
            <?php endif; ?>

            <span>Page <?= $page ?> sur <?= $pageCount ?></span>

            <?php if ($page < $pageCount): ?>
                <a href="<?= e(list_url('/produits', $params, ['page' => $page + 1])) ?>">Suivant →</a>
            <?php else: ?>
                <span class="disabled">Suivant →</span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
</div>
