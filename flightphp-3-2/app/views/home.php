<h1><?= e(t('home.title')) ?></h1>
<p><?= e(t('home.intro')) ?></p>
<?php if (current_user() === null): ?>
    <p>
        <a class="btn" href="/connexion"><?= e(t('home.login')) ?></a>
        <a href="/inscription"><?= e(t('home.register')) ?></a>
    </p>
<?php else: ?>
    <p><a class="btn" href="/clients"><?= e(t('home.clients')) ?></a></p>
<?php endif; ?>
