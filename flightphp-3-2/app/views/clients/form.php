<?php
/** Formulaire de création et de modification. */
$isEdit = isset($client['id']);
$action = $isEdit ? '/clients/' . (int) $client['id'] : '/clients';
$fields = [
    'first_name' => ['Prénom', 'text', true],
    'last_name' => ['Nom', 'text', true],
    'email' => ['E-mail', 'email', false],
    'phone' => ['Téléphone', 'tel', false],
    'address' => ['Adresse', 'text', false],
];
?>
<?php
$trail = [['Clients', back_to_list('/clients')]];
if ($isEdit) $trail[] = ['Fiche client', '/clients/' . (int) $client['id']];
$trail[] = [$title];
echo breadcrumbs($trail);
?>
<h1><?= e($title) ?></h1>
<?= error_summary($errors) ?>
<form method="post" action="<?= e($action) ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <?php if (!$isEdit): ?>
        <?php // Jeton à usage unique : empêche de créer deux fois le même élément (double envoi). ?>
        <input type="hidden" name="form_token" value="<?= e($formToken) ?>">
    <?php endif; ?>
    <?php foreach ($fields as $name => [$label, $type, $required]): ?>
        <div class="form-field">
            <label for="<?= e($name) ?>"><?= e($label) ?><?= $required ? ' *' : '' ?></label>
            <input id="<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>"
                   value="<?= e($client[$name] ?? '') ?>" <?= $required ? 'required' : '' ?> maxlength="<?= ClientModel::MAX[$name] ?>"
                   <?= isset($errors[$name]) ? 'aria-invalid="true" aria-describedby="error-' . e($name) . '"' : '' ?>>
            <?php if (isset($errors[$name])): ?>
                <p class="form-error" id="error-<?= e($name) ?>"><?= e($errors[$name]) ?></p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <button class="btn" type="submit" data-loading="Enregistrement…">Enregistrer</button>
    <a href="<?= e($isEdit ? '/clients/' . (int) $client['id'] : back_to_list('/clients')) ?>">Annuler</a>
</form>
