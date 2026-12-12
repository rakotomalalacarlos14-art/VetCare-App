<h1><?= e($title) ?></h1>
<p class="form-error" role="alert"><?= e($message) ?></p>
<p><?php if (can('administrateur')): ?><a href="<?= e(back_to_list('/corbeille')) ?>">Retour à la corbeille</a> · <?php endif; ?><a href="/clients">Clients</a> · <a href="/produits">Produits</a> · <a href="/commandes">Commandes</a></p>
