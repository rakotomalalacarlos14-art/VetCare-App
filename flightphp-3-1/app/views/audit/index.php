<?= breadcrumbs([['Journal des actions']]) ?>
<h1>Journal des actions</h1>
<p>Actions sensibles, de la plus récente à la plus ancienne. Les dates et heures sont en UTC.</p>
<form method="get" action="/admin/journal" class="search-bar">
    <div class="form-field">
    <label for="audit-action">Action</label>
    <select id="audit-action" name="action">
        <option value="">Toutes les actions</option>
        <?php foreach (AuditLogModel::ACTIONS as $code => $label): ?>
            <option value="<?= e($code) ?>" <?= $filters['action'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
    </select>
    </div>
    <div class="form-field">
    <label for="audit-user">Identifiant utilisateur</label>
    <input id="audit-user" type="number" min="1" name="user" value="<?= e($filters['user']) ?>" aria-describedby="audit-user-help">
    <span id="audit-user-help">Acteur ou compte concerné par l’action.</span>
    </div>
    <div class="form-field">
    <label for="audit-date">Date (UTC)</label>
    <input id="audit-date" type="date" name="date" value="<?= e($filters['date']) ?>">
    </div>
    <button class="btn" type="submit" data-loading="Recherche…">Appliquer</button>
    <a href="/admin/journal">Réinitialiser les filtres</a>
</form>
<?php if ($error !== null): ?>
    <p class="form-error" role="alert" tabindex="-1"><?= e($error) ?> Corrigez les filtres puis réessayez.</p>
<?php elseif ($total === 0): ?>
    <div class="empty-state" role="status">
        <p>Aucune action à afficher.</p>
        <p>Réinitialisez les filtres ou consultez le journal après une connexion échouée, une suppression ou un changement de rôle.</p>
    </div>
<?php else: ?>
    <p><?= (int) $total ?> action<?= $total > 1 ? 's' : '' ?></p>
    <div class="order-table-scroll" role="region" aria-label="Journal des actions sensibles" tabindex="0">
        <table class="table order-table">
            <thead><tr><th scope="col">Date et heure (UTC)</th><th scope="col">Action</th><th scope="col">Acteur</th><th scope="col">Cible</th></tr></thead>
            <tbody>
                <?php $types = ['users' => 'Compte', 'clients' => 'Client', 'products' => 'Produit', 'orders' => 'Commande']; ?>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['created_at']) ?></td>
                        <td><?= e(AuditLogModel::ACTIONS[$item['action']]) ?></td>
                        <td><?php if ($item['actor_id'] === null): ?>Non identifié<?php else: ?><?= e($item['actor_name'] ?? 'Compte supprimé') ?> (n° <?= (int) $item['actor_id'] ?>)<?php endif; ?></td>
                        <td><?= e($types[$item['target_type']]) ?> <?= $item['target_id'] === null ? 'non identifié' : 'n° ' . (int) $item['target_id'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pageCount > 1): ?>
        <nav class="pagination" aria-label="Pagination du journal">
            <?php if ($page > 1): ?><a href="<?= e(list_url('/admin/journal', $filters, ['page' => $page - 1])) ?>">← Précédent</a><?php endif; ?>
            <span>Page <?= (int) $page ?> sur <?= (int) $pageCount ?></span>
            <?php if ($page < $pageCount): ?><a href="<?= e(list_url('/admin/journal', $filters, ['page' => $page + 1])) ?>">Suivant →</a><?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
