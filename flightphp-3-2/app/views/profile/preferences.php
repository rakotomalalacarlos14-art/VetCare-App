<?php
/**
 * Page « Mes préférences ».
 * Variables : $preferences (locale, notifications) et $errors (erreurs par champ).
 */
?>
<?= breadcrumbs([['Mon profil', '/profil'], ['Mes préférences']]) ?>
<h1>Mes préférences</h1>

<section class="card">
    <p class="muted hint">Vos choix sont enregistrés avec votre compte : vous les retrouvez sur n'importe quel ordinateur ou navigateur.</p>

    <?= error_summary($errors) ?>

    <form method="post" action="/profil/preferences">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <fieldset class="form-field" <?= isset($errors['locale']) ? 'aria-describedby="error-locale"' : '' ?>>
            <legend>Langue de l'application *</legend>
            <?php foreach (UserPreferenceModel::LOCALES as $code => $name): ?>
                <label class="inline">
                    <input type="radio" name="locale" value="<?= e($code) ?>" <?= $code === array_key_first(UserPreferenceModel::LOCALES) ? 'id="locale"' : '' ?>
                           <?= ($preferences['locale'] ?? '') === $code ? 'checked' : '' ?>>
                    <span lang="<?= e($code) ?>"><?= e($name) ?></span>
                </label>
            <?php endforeach; ?>
            <?php if (isset($errors['locale'])): ?>
                <p class="form-error" id="error-locale"><?= e($errors['locale']) ?></p>
            <?php endif; ?>
        </fieldset>

        <div class="form-field">
            <label class="inline">
                <input type="checkbox" name="notifications" value="1" <?= !empty($preferences['notifications']) ? 'checked' : '' ?>>
                Afficher les notifications (alertes de stock bas et de commandes en retard sur le tableau de bord)
            </label>
            <p class="muted hint">Les e-mails liés à la sécurité du compte (mot de passe oublié, changement d'adresse) sont toujours envoyés.</p>
        </div>

        <button class="btn" type="submit" data-loading="Enregistrement…">Enregistrer</button>
    </form>
</section>
