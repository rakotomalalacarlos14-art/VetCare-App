<?php $id = (int) $item['id']; ?>
<?= breadcrumbs([['Corbeille', back_to_list('/corbeille')], ['Restauration : ' . $item['name']]]) ?>
<h1><?= e($title) ?></h1>
<p>Restaurer <strong><?= e($item['name']) ?></strong> pour le rendre à nouveau disponible ?</p>
<p>Seul cet élément sera restauré. Ses données liées gardent leur état actuel.</p>
<?php if ($type === 'commandes'): ?>
    <p>Le client, les produits et leurs catégories doivent être actifs. Le statut, les lignes et les prix enregistrés seront conservés.</p>
<?php elseif ($type === 'produits'): ?>
    <p>La catégorie doit être active. Le stock et le prix seront conservés.</p>
<?php else: ?>
    <p>Les animaux et les commandes de ce client ne seront pas restaurés automatiquement.</p>
<?php endif; ?>
<form method="post" action="/corbeille/<?= e($type) ?>/<?= $id ?>/restaurer">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <button class="btn" type="submit" data-loading="Restauration…">Confirmer la restauration</button>
</form>
<p><a href="<?= e(back_to_list('/corbeille')) ?>">Annuler et revenir à la corbeille</a></p>
