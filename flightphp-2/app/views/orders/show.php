<?php $id = (int) $order['id']; ?>
<nav class="breadcrumb" aria-label="Fil d’Ariane"><a href="/commandes">Commandes</a> / Commande n°<?= $id ?></nav>
<div class="page-header">
    <h1>Commande n°<?= $id ?></h1>
    <?php if ($order['status'] === 'draft' && OrderModel::canManage($order, current_user())): ?>
        <a class="btn" href="/commandes/<?= $id ?>/modifier">Modifier le brouillon</a>
    <?php endif; ?>
</div>
<section class="card">
    <h2>Informations</h2>
    <dl class="details">
        <dt>Client</dt><dd>
            <?php if ($order['client_deleted_at'] === null): ?>
                <a href="/clients/<?= (int) $order['client_id'] ?>"><?= e($order['first_name'] . ' ' . $order['last_name']) ?></a>
            <?php else: ?><?= e($order['first_name'] . ' ' . $order['last_name']) ?> (archivé)<?php endif; ?>
        </dd>
        <dt>Auteur</dt><dd><?= e($order['user_name']) ?></dd>
        <dt>Statut</dt><dd><?= e(OrderModel::STATUSES[$order['status']]) ?></dd>
        <dt>Créée le</dt><dd><?= e(date_fr($order['created_at'])) ?></dd>
    </dl>
</section>
<section class="card">
    <h2>Produits et prestations</h2>
    <?php if ($lines === []): ?>
        <p class="muted">Cette commande ne contient aucune ligne.</p>
    <?php else: ?>
        <div class="order-table-scroll" role="region" aria-label="Lignes de commande" tabindex="0">
            <table class="table order-table">
                <thead><tr><th scope="col">Produit ou prestation</th><th scope="col" class="num">Quantité</th><th scope="col" class="num">Prix unitaire enregistré</th><th scope="col" class="num">Sous-total</th></tr></thead>
                <tbody>
                    <?php foreach ($lines as $line): ?>
                        <tr><td><?= e($line['product_name']) ?></td><td class="num"><?= (int) $line['quantity'] ?></td><td class="num"><?= e(money((int) $line['unit_price'])) ?></td><td class="num"><?= e(money((int) $line['subtotal'])) ?></td></tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <p class="order-total"><strong>Total : <?= e(money((int) $order['total'])) ?></strong></p>
    <p class="muted">Total calculé avec les prix unitaires enregistrés dans les lignes.</p>
</section>
<p><a href="/commandes">← Retour à la liste</a></p>
