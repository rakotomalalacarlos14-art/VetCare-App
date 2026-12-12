<?php $id = (int) $item['id']; ?>
<?= breadcrumbs([['Corbeille', back_to_list('/corbeille')], ['Suppression définitive : ' . $item['name']]]) ?>
<h1><?= e($title) ?></h1>
<p>Voulez-vous vraiment supprimer définitivement <strong><?= e($item['name']) ?></strong> ?</p>
<p>Cette action est irréversible. Les données seront effacées de la base.</p>
<?php if ($type === 'commandes'): ?><p>Les lignes de cette commande seront également effacées.</p><?php endif; ?>
<?php if ($blockedReason !== null): ?>
    <p class="form-error" role="alert"><?= e($blockedReason) ?></p>
<?php else: ?>
    <form method="post" action="/corbeille/<?= e($type) ?>/<?= $id ?>/supprimer">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <p><label><input type="checkbox" name="confirm" value="1" required> Je confirme la suppression définitive de cet élément.</label></p>
        <button class="btn btn-danger" type="submit" data-loading="Suppression…">Supprimer définitivement</button>
    </form>
<?php endif; ?>
<p><a href="<?= e(back_to_list('/corbeille')) ?>">Annuler et revenir à la corbeille</a></p>
