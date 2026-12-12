<?php $id = (int) $order['id']; ?>
<?= breadcrumbs([['Commandes', back_to_list('/commandes')], ['Commande n°' . $id]]) ?>
<div class="page-header">
    <h1>Commande n°<?= $id ?></h1>
    <?php if ($order['status'] === 'draft' && OrderModel::canManage($order, current_user())): ?>
        <a class="btn" href="/commandes/<?= $id ?>/modifier">Modifier le brouillon</a>
    <?php endif; ?>
    <?php if (can('gestionnaire')): ?><a class="btn btn-danger" href="/commandes/<?= $id ?>/supprimer">Supprimer</a><?php endif; ?>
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
        <dt>Créée le</dt><dd><?= e(local_date_fr($order['created_at'])) ?></dd>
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
<section class="card" aria-labelledby="status-history-title">
    <h2 id="status-history-title">Historique des statuts</h2>
    <?php if ($history === []): ?>
        <p class="muted" role="status">Aucun changement de statut enregistré. Les changements antérieurs à la mise en place de l’historique ne sont pas disponibles.</p>
    <?php else: ?>
        <p class="muted">Du premier changement au plus récent. Dates et heures en UTC.</p>
        <div class="order-table-scroll" role="region" aria-label="Historique des statuts de la commande" tabindex="0">
            <table class="table order-table">
                <thead><tr><th scope="col">Date et heure (UTC)</th><th scope="col">Ancien statut</th><th scope="col">Nouveau statut</th><th scope="col">Utilisateur</th></tr></thead>
                <tbody>
                    <?php foreach ($history as $event): ?>
                        <tr>
                            <td><time datetime="<?= e(str_replace(' ', 'T', $event['created_at']) . 'Z') ?>"><?= e($event['created_at']) ?></time></td>
                            <td><?= e(OrderModel::STATUSES[$event['old_status']]) ?></td>
                            <td><?= e(OrderModel::STATUSES[$event['new_status']]) ?></td>
                            <td><?php if ($event['user_id'] === null): ?>Compte supprimé<?php else: ?><?= e($event['user_name'] ?? 'Compte inconnu') ?> (n° <?= (int) $event['user_id'] ?>)<?php endif; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php $transitions = OrderModel::transitions($order, current_user()); ?>
<?php if ($transitions !== []): ?>
    <section class="card">
        <h2>Changer le statut</h2>
        <p>Après validation, les lignes ne peuvent plus être modifiées. Une commande livrée ou annulée reste consultable et ne peut plus changer de statut.</p>
        <?php foreach ($transitions as $status): ?>
            <form method="post" action="/commandes/<?= $id ?>/statut">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="status" value="<?= e($status) ?>">
                <?php if ($status === 'cancelled'): ?>
                    <p><label><input type="checkbox" name="confirm_cancel" value="1" required> Je confirme l’annulation de cette commande. Cette action est définitive.</label></p>
                <?php endif; ?>
                <p><button class="btn<?= $status === 'cancelled' ? ' btn-danger' : '' ?>" type="submit" data-loading="Mise à jour…"><?= e(match ($status) {
                    'validated' => 'Valider la commande', 'delivered' => 'Marquer comme livrée', 'cancelled' => 'Annuler la commande',
                }) ?></button></p>
            </form>
        <?php endforeach; ?>
    </section>
<?php elseif (in_array($order['status'], ['delivered', 'cancelled'], true)): ?>
    <p class="muted">Cette commande est terminée : ses lignes et son statut sont verrouillés.</p>
<?php endif; ?>
<p><a href="<?= e(back_to_list('/commandes')) ?>">← Retour à la liste</a></p>
