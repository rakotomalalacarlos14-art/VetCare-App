<?php
$isEdit = isset($order['id']);
$rows = $order['lines'] ?: [['product_id' => '', 'quantity' => '1']];
$error = function (string $key) use ($errors): void {
    if (isset($errors[$key])) echo '<p class="form-error" id="error-' . e($key) . '">' . e($errors[$key]) . '</p>';
};
$invalid = fn (string $key): string => isset($errors[$key]) ? 'aria-invalid="true" aria-describedby="error-' . e($key) . '"' : '';
// Une seule fonction rend les lignes existantes et le modèle utilisé en JavaScript.
$lineFields = function (string $index, array $line) use ($products, $invalid, $error): void {
?>
    <fieldset class="card order-line" data-order-line>
        <legend>Produit <span data-line-number><?= ctype_digit($index) ? (int) $index + 1 : '' ?></span></legend>
        <div class="form-field">
            <label for="product-<?= e($index) ?>">Produit ou prestation *</label>
            <select id="product-<?= e($index) ?>" name="lines[<?= e($index) ?>][product_id]" required <?= $invalid('product_' . $index) ?>>
                <option value="">— Choisir —</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?= (int) $product['id'] ?>" <?= (string) ($line['product_id'] ?? '') === (string) $product['id'] ? 'selected' : '' ?>><?= e($product['name']) ?> — <?= e(money((int) $product['price'])) ?> (catalogue)</option>
                <?php endforeach; ?>
            </select>
            <?php $error('product_' . $index); ?>
        </div>
        <div class="form-field">
            <label for="quantity-<?= e($index) ?>">Quantité *</label>
            <input id="quantity-<?= e($index) ?>" type="number" name="lines[<?= e($index) ?>][quantity]" min="1" max="1000" step="1" required
                value="<?= e((string) ($line['quantity'] ?? '1')) ?>" <?= $invalid('quantity_' . $index) ?>>
            <?php $error('quantity_' . $index); ?>
        </div>
        <?php if (isset($line['unit_price'])): ?>
            <p>Prix unitaire enregistré : <strong><?= e(money((int) $line['unit_price'])) ?></strong></p>
        <?php endif; ?>
        <button type="button" class="btn btn-danger" data-remove-order-line>Retirer ce produit</button>
    </fieldset>
<?php }; ?>
<?php
$trail = [['Commandes', back_to_list('/commandes')]];
if ($isEdit) $trail[] = ['Commande n°' . (int) $order['id'], '/commandes/' . (int) $order['id']];
$trail[] = [$title];
echo breadcrumbs($trail);
?>
<h1><?= e($title) ?><?= $isEdit ? ' n°' . (int) $order['id'] : '' ?></h1>
<p>Une ligne par produit ou prestation : choisissez-le, indiquez la quantité, puis cliquez sur « + Ajouter un produit » pour le suivant. Enregistrez quand la commande est complète.</p>
<p class="muted">Un produit déjà enregistré conserve son prix unitaire, même si son prix catalogue change. Un nouvel ajout utilise le prix catalogue au moment de l’enregistrement.</p>
<?php if ($errors !== []): ?><p class="form-error" role="alert">Veuillez corriger les champs indiqués.</p><?php endif; ?>
<?php if ($clients === [] || $products === []): ?>
    <p role="alert">Il faut au moins un client et un produit disponibles pour créer une commande. <a href="/clients/nouveau">Créer un client</a> · <a href="/produits">Voir les produits</a></p>
<?php endif; ?>
<form method="post" action="<?= e($isEdit ? '/commandes/' . (int) $order['id'] : back_to_list('/commandes')) ?>" data-order-form>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <?php if (!$isEdit): ?>
        <?php // Jeton à usage unique : empêche de créer deux fois la même commande (double envoi, nouvel essai). ?>
        <input type="hidden" name="form_token" value="<?= e($formToken) ?>">
    <?php endif; ?>
    <div class="form-field">
        <label for="client_id">Client *</label>
        <select id="client_id" name="client_id" required <?= $invalid('client_id') ?>>
            <option value="">— Choisir —</option>
            <?php foreach ($clients as $client): ?>
                <option value="<?= (int) $client['id'] ?>" <?= (string) ($order['client_id'] ?? '') === (string) $client['id'] ? 'selected' : '' ?>><?= e($client['first_name'] . ' ' . $client['last_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php $error('client_id'); ?>
    </div>
    <h2>Produits et prestations</h2>
    <?php $error('lines'); ?>
    <div data-order-lines>
        <?php foreach (array_values($rows) as $index => $line) $lineFields((string) $index, $line); ?>
    </div>
    <p data-order-feedback role="status" aria-live="polite"></p>
    <p><button type="button" class="btn" data-add-order-line>+ Ajouter un produit</button></p>
    <noscript><p>Activez JavaScript pour ajouter ou retirer des lignes. L’enregistrement des lignes affichées reste possible.</p></noscript>
    <button class="btn" type="submit" data-loading="Enregistrement…">Enregistrer le brouillon</button>
    <a href="<?= e($isEdit ? '/commandes/' . (int) $order['id'] : back_to_list('/commandes')) ?>">Annuler</a>
</form>
<template id="order-line-template"><?php $lineFields('__INDEX__', ['product_id' => '', 'quantity' => '1']); ?></template>
<script src="/js/orders.js" defer></script>
