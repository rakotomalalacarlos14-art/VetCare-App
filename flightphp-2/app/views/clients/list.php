<?php
/**
 * Liste des clients — membre 1.
 * Variables : $clients (clients de la page), $total (nombre total), $page (page actuelle), $pageCount (nombre de pages),
 * $params (recherche, filtre de date, tri et ordre, déjà vérifiés).
 */
?>
<div class="page-header">
    <h1>Clients</h1>
    <a class="btn" href="/clients/nouveau">+ Nouveau client</a>
</div>

<form class="search-bar" method="get" action="/clients" role="search" data-live-search>
    <div class="form-field">
        <label for="q">Rechercher un client</label>
        <input id="q" name="q" type="search" value="<?= e($params['q']) ?>" maxlength="100"
               placeholder="Nom, prénom, e-mail ou téléphone" autocomplete="off">
    </div>
    <div class="form-field form-field-small">
        <label for="du">Client depuis le</label>
        <input id="du" name="du" type="date" value="<?= e($params['du']) ?>">
    </div>
    <div class="form-field form-field-small">
        <label for="au">Jusqu'au</label>
        <input id="au" name="au" type="date" value="<?= e($params['au']) ?>">
    </div>
    <?php // Le tri choisi est conservé quand on lance une recherche. ?>
    <input type="hidden" name="tri" value="<?= e($params['tri']) ?>">
    <input type="hidden" name="ordre" value="<?= e($params['ordre']) ?>">
    <button class="btn" type="submit">Appliquer</button>
    <a class="reset-link" href="/clients">Réinitialiser</a>
</form>

<div id="results">
<?php if ($total === 0 && has_filters($params)): ?>
    <div class="empty-state" role="status">
        <p><strong>✖ Aucun client trouvé.</strong></p>
        <?php if ($params['q'] !== ''): ?>
            <p>Recherche : « <?= e($params['q']) ?> »<?= $params['du'] !== '' || $params['au'] !== '' ? ', avec le filtre de date' : '' ?></p>
        <?php else: ?>
            <p>Aucun élément ne correspond aux filtres choisis.</p>
        <?php endif; ?>
        <p>Vérifiez l'orthographe, essayez un autre mot ou retirez un filtre.</p>
        <p><a class="btn" href="/clients">Réinitialiser la recherche</a></p>
    </div>
<?php elseif ($total === 0): ?>
    <div class="empty-state" role="status">
        <p><strong>Aucun client pour le moment.</strong></p>
        <p>Cliquez sur « Nouveau client » pour enregistrer le premier propriétaire.</p>
    </div>
<?php else: ?>
    <p class="muted" role="status"><?= $total ?> client<?= $total > 1 ? 's' : '' ?><?= has_filters($params) ? ' trouvé' . ($total > 1 ? 's' : '') : '' ?></p>

    <table class="table">
        <thead>
            <tr>
                <?= sort_header('Nom', 'nom', '/clients', $params) ?>
                <?= sort_header('Prénom', 'prenom', '/clients', $params) ?>
                <th>Téléphone</th>
                <th>E-mail</th>
                <?= sort_header('Client depuis', 'date', '/clients', $params) ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($clients as $client): ?>
                <tr>
                    <td><a href="/clients/<?= (int) $client['id'] ?>"><?= e($client['last_name']) ?></a></td>
                    <td><?= e($client['first_name']) ?></td>
                    <td><?= e($client['phone'] ?? '') ?: '—' ?></td>
                    <td><?= e($client['email'] ?? '') ?: '—' ?></td>
                    <td><?= e(date_fr($client['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($pageCount > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($page > 1): ?>
                <a href="<?= e(list_url('/clients', $params, ['page' => $page - 1])) ?>">← Précédent</a>
            <?php else: ?>
                <span class="disabled">← Précédent</span>
            <?php endif; ?>

            <span>Page <?= $page ?> sur <?= $pageCount ?></span>

            <?php if ($page < $pageCount): ?>
                <a href="<?= e(list_url('/clients', $params, ['page' => $page + 1])) ?>">Suivant →</a>
            <?php else: ?>
                <span class="disabled">Suivant →</span>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
</div>
