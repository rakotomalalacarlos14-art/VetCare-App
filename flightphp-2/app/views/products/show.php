<?php
/** Fiche détail d'un produit. Variable : $product. */
$id = (int) $product['id'];
?>
<nav class="breadcrumb" aria-label="Fil d'Ariane">
    <a href="<?= e(back_to_list('/produits')) ?>">Produits</a> › <span><?= e($product['name']) ?></span>
</nav>

<div class="page-header">
    <h1><?= e($product['name']) ?></h1>
    <?php if (can('gestionnaire')): ?>
        <div class="actions">
            <a class="btn" href="/produits/<?= $id ?>/modifier">Modifier</a>
            <a class="btn btn-danger" href="/produits/<?= $id ?>/supprimer">Supprimer</a>
        </div>
    <?php endif; ?>
</div>

<section class="card">
    <h2>Informations</h2>
    <dl class="details">
        <dt>Catégorie</dt>
        <dd><?= e($product['category_name']) ?></dd>
        <dt>Type</dt>
        <dd><?= e(ProductModel::KINDS[$product['kind']]) ?></dd>
        <dt>Prix</dt>
        <dd><?= e(money((int) $product['price'])) ?></dd>
        <dt>Stock</dt>
        <dd>
            <?php if ($product['stock'] === null): ?>
                Sans objet (prestation)
            <?php elseif ((int) $product['stock'] === 0): ?>
                <strong class="text-danger">Rupture de stock</strong>
            <?php else: ?>
                <?= (int) $product['stock'] ?> en stock
            <?php endif; ?>
        </dd>
        <dt>Ajouté le</dt>
        <dd><?= e(date_fr($product['created_at'])) ?></dd>
    </dl>
</section>

<p><a href="<?= e(back_to_list('/produits')) ?>">← Retour à la liste</a></p>
