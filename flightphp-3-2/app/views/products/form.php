<?php
/**
 * Formulaire de création et de modification d'un produit.
 * Variables : $title, $product (valeurs à afficher), $errors (par champ), $categories ([id => nom]).
 */
$isEdit = isset($product['id']);
$action = $isEdit ? '/produits/' . (int) $product['id'] : '/produits';
$cancel = $isEdit ? '/produits/' . (int) $product['id'] : back_to_list('/produits');

/** Attributs d'accessibilité d'un champ en erreur. */
$invalid = fn (string $name): string => isset($errors[$name])
    ? 'aria-invalid="true" aria-describedby="error-' . $name . '"'
    : '';
/** Message d'erreur sous un champ. */
$error = function (string $name) use ($errors): void {
    if (isset($errors[$name])) {
        echo '<p class="form-error" id="error-' . e($name) . '">' . e($errors[$name]) . '</p>';
    }
};
?>
<?php
$trail = [['Produits', back_to_list('/produits')]];
if ($isEdit) $trail[] = ['Fiche produit', '/produits/' . (int) $product['id']];
$trail[] = [$title];
echo breadcrumbs($trail);
?>
<h1><?= e($title) ?></h1>

<?= error_summary($errors) ?>

<?php if ($categories === []): ?>
    <p class="form-error" role="alert">Aucune catégorie n'existe : il faut en créer une avant d'ajouter un produit.</p>
<?php endif; ?>

<form method="post" action="<?= e($action) ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <?php if (!$isEdit): ?>
        <?php // Jeton à usage unique : empêche de créer deux fois le même élément (double envoi). ?>
        <input type="hidden" name="form_token" value="<?= e($formToken) ?>">
    <?php endif; ?>

    <div class="form-field">
        <label for="name">Nom *</label>
        <input id="name" name="name" type="text" maxlength="<?= ProductModel::NAME_MAX ?>" required
               value="<?= e($product['name'] ?? '') ?>" <?= $invalid('name') ?>>
        <?php $error('name'); ?>
    </div>

    <div class="form-field">
        <label for="category_id">Catégorie *</label>
        <select id="category_id" name="category_id" required <?= $invalid('category_id') ?>>
            <option value="">— Choisir —</option>
            <?php foreach ($categories as $catId => $catName): ?>
                <option value="<?= (int) $catId ?>" <?= (string) ($product['category_id'] ?? '') === (string) $catId ? 'selected' : '' ?>>
                    <?= e($catName) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php $error('category_id'); ?>
    </div>

    <fieldset class="form-field" id="kind" <?= $invalid('kind') ?>>
        <legend>Type *</legend>
        <?php foreach (ProductModel::KINDS as $value => $label): ?>
            <label class="inline">
                <input type="radio" name="kind" value="<?= e($value) ?>" required
                       <?= ($product['kind'] ?? '') === $value ? 'checked' : '' ?>>
                <?= e($label) ?>
            </label>
        <?php endforeach; ?>
        <p class="muted hint">Une prestation (consultation, vaccination…) n'a pas de stock.</p>
        <?php $error('kind'); ?>
    </fieldset>

    <div class="form-field">
        <label for="price">Prix (Ar) *</label>
        <input id="price" name="price" type="text" inputmode="numeric" required
               value="<?= e((string) ($product['price'] ?? '')) ?>" <?= $invalid('price') ?>>
        <?php $error('price'); ?>
    </div>

    <div class="form-field" id="stock-field">
        <label for="stock">Stock (produit uniquement)</label>
        <input id="stock" name="stock" type="text" inputmode="numeric"
               value="<?= e((string) ($product['stock'] ?? '')) ?>" <?= $invalid('stock') ?>>
        <?php $error('stock'); ?>
    </div>

    <button class="btn" type="submit" data-loading="Enregistrement…">Enregistrer</button>
    <a href="<?= e($cancel) ?>">Annuler</a>
</form>
