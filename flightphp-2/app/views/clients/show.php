<?php
/** Fiche détail d'un client — membre 1. Variables : $client, $animals. */
$id = (int) $client['id'];
?>
<nav class="breadcrumb" aria-label="Fil d'Ariane">
    <a href="<?= e(back_to_list('/clients')) ?>">Clients</a> › <span><?= e($client['first_name'] . ' ' . $client['last_name']) ?></span>
</nav>

<div class="page-header">
    <h1><?= e($client['first_name'] . ' ' . $client['last_name']) ?></h1>
    <div class="actions">
        <a class="btn" href="/clients/<?= $id ?>/modifier">Modifier</a>
        <?php if (can('gestionnaire')): ?>
            <a class="btn btn-danger" href="/clients/<?= $id ?>/supprimer">Supprimer</a>
        <?php endif; ?>
    </div>
</div>

<section class="card">
    <h2>Coordonnées</h2>
    <dl class="details">
        <dt>Téléphone</dt>
        <dd><?= e($client['phone'] ?? '') ?: '—' ?></dd>
        <dt>E-mail</dt>
        <dd><?= e($client['email'] ?? '') ?: '—' ?></dd>
        <dt>Adresse</dt>
        <dd><?= e($client['address'] ?? '') ?: '—' ?></dd>
        <dt>Client depuis le</dt>
        <dd><?= e(date_fr($client['created_at'])) ?></dd>
    </dl>
</section>

<section class="card">
    <h2>Animaux (<?= count($animals) ?>)</h2>

    <?php if ($animals === []): ?>
        <p class="muted">Aucun animal enregistré pour ce client.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Espèce</th>
                    <th>Race</th>
                    <th>Date de naissance</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($animals as $animal): ?>
                    <tr>
                        <td><?= e($animal['name']) ?></td>
                        <td><?= e($animal['species']) ?></td>
                        <td><?= e($animal['breed'] ?? '') ?: '—' ?></td>
                        <td><?= e(date_fr($animal['birth_date'])) ?: '—' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<p><a href="<?= e(back_to_list('/clients')) ?>">← Retour à la liste</a></p>
