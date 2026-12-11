<?php
/**
 * Liste des clients — membre 1.
 * Variables : $clients (clients de la page), $total (nombre total), $page (page actuelle), $pageCount (nombre de pages).
 */
?>
<div class="page-header">
    <h1>Clients</h1>
    <a class="btn" href="/clients/nouveau">+ Nouveau client</a>
</div>

<?php if ($total === 0): ?>
    <div class="empty-state">
        <p><strong>Aucun client pour le moment.</strong></p>
        <p>Cliquez sur « Nouveau client » pour enregistrer le premier propriétaire.</p>
    </div>
<?php else: ?>
    <p class="muted"><?= $total ?> client<?= $total > 1 ? 's' : '' ?></p>

    <table class="table">
        <thead>
            <tr>
                <th>Nom</th>
                <th>Prénom</th>
                <th>Téléphone</th>
                <th>E-mail</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($clients as $client): ?>
                <tr>
                    <td><a href="/clients/<?= (int) $client['id'] ?>"><?= e($client['last_name']) ?></a></td>
                    <td><?= e($client['first_name']) ?></td>
                    <td><?= e($client['phone'] ?? '') ?: '—' ?></td>
                    <td><?= e($client['email'] ?? '') ?: '—' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($pageCount > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($page > 1): ?>
                <a href="/clients?page=<?= $page - 1 ?>">← Précédent</a>
            <?php else: ?>
                <span class="disabled">← Précédent</span>
            <?php endif; ?>

            <span>Page <?= $page ?> sur <?= $pageCount ?></span>

            <?php if ($page < $pageCount): ?>
                <a href="/clients?page=<?= $page + 1 ?>">Suivant →</a>
            <?php else: ?>
                <span class="disabled">Suivant →</span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
