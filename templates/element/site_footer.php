<div class="container text-center">
    <div>
        <p class="mb-1"><?= h(\Cake\Core\Configure::read('App.siteName', 'SJHWiki')) ?> v<?= h(\App\Service\ApplicationUpdater::VERSION) ?> &copy; <?= h(gmdate('Y')) ?></p>
        <p class="mb-0 small text-body-secondary"><?= h(\Cake\Core\Configure::read('App.footerText', 'Created by Steven Houldey')) ?></p>
    </div>
</div>
