<?= breadcrumbs([['Clients', back_to_list('/clients')], [$client['first_name'] . ' ' . $client['last_name'], '/clients/' . (int) $client['id']], ['Confirmation de suppression']]) ?>
<h1>Supprimer le client</h1>
<p>Voulez-vous vraiment supprimer <?= e($client['first_name']) ?> <?= e($client['last_name']) ?> ?</p>
<p>Le client sera masqué, mais ses données seront conservées.</p>
<form method="post" action="/clients/<?= (int) $client['id'] ?>/supprimer">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <button class="btn btn-danger" type="submit" data-loading="Suppression…">Confirmer la suppression</button>
    <a href="/clients/<?= (int) $client['id'] ?>">Annuler</a>
</form>
