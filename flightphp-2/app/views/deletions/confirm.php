<?php $id = (int) $item['id']; ?>
<?= breadcrumbs([[DeletionModel::TYPES[$type]['label'], back_to_list('/' . $type)], [$item['name'], '/' . $type . '/' . $id], ['Confirmation de suppression']]) ?>
<h1><?= e($title) ?></h1>
<p>Voulez-vous vraiment supprimer <strong><?= e($item['name']) ?></strong> ?</p>
<p>L’élément sera masqué dans les listes et les recherches, mais ses données et ses liens seront conservés. Cette action ne change pas le statut d’une commande.</p>
<form method="post" action="<?= e('/' . $type . '/' . $id . '/supprimer') ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <button class="btn btn-danger" type="submit" data-loading="Suppression…">Confirmer la suppression</button>
</form>
<p><a href="<?= e('/' . $type . '/' . $id) ?>">Annuler et revenir</a></p>
