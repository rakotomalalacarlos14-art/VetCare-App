<?php
/**
 * Page « Mes préférences ».
 * Variables : $preferences (locale, notifications) et $errors (erreurs par champ).
 */
?>
<?= breadcrumbs([[t('nav.profile'), '/profil'], [t('prefs.title')]]) ?>
<h1><?= e(t('prefs.title')) ?></h1>

<section class="card">
    <p class="muted hint"><?= e(t('prefs.intro')) ?></p>

    <?= error_summary($errors) ?>

    <form method="post" action="/profil/preferences">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <fieldset class="form-field" <?= isset($errors['locale']) ? 'aria-describedby="error-locale"' : '' ?>>
            <legend><?= e(t('prefs.language')) ?> *</legend>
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
            <?php if (can('gestionnaire')): ?>
                <label class="inline">
                    <input type="checkbox" name="notifications" value="1" <?= !empty($preferences['notifications']) ? 'checked' : '' ?>>
                    <?= e(t('prefs.notifications')) ?>
                </label>
            <?php else: ?>
                <span class="label"><?= e(t('prefs.notifications_label')) ?></span>
                <p class="muted hint"><?= e(t('prefs.no_notifications')) ?></p>
            <?php endif; ?>
            <p class="muted hint"><?= e(t('prefs.security_mails')) ?></p>
        </div>

        <button class="btn" type="submit" data-loading="<?= e(t('prefs.saving')) ?>"><?= e(t('prefs.save')) ?></button>
    </form>
</section>
