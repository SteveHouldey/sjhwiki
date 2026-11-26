<?php $this->assign('title', 'About'); ?>
<section class="position-relative overflow-hidden text-white bg-dark mb-4 vh-100" style="background-image:linear-gradient(90deg,#06182dec 0%,#06182dc7 50%,#06182d48 100%),url('<?= h($this->Url->build(\Cake\Core\Configure::read('About.image', '/img/knowledge-hero.webp'))) ?>');background-position:center;background-size:cover;background-attachment:fixed;">
    <div class="container-xl position-relative z-1 d-flex align-items-center py-5 h-100">
        <div class="col-12 col-lg-8">
        <p class="text-uppercase fw-semibold small text-light"><?= h(\Cake\Core\Configure::read('About.eyebrow', 'ABOUT THIS WIKI')) ?></p>
        <h1 class="display-5 fw-bold"><?= h(\Cake\Core\Configure::read('About.title', 'Knowledge is better when it is shared.')) ?></h1>
        <p class="lead"><?= h(\Cake\Core\Configure::read('About.message', 'Bring documentation, ideas and practical guides together in one accessible place.')) ?></p>
        <div class="d-flex flex-wrap gap-2">
            <?= $this->Html->link('Search wikis', '/search', ['class' => 'btn btn-primary']) ?>
            <?php if ($currentUser): ?>
                <?= $this->Html->link('Go to dashboard', '/', ['class' => 'btn btn-outline-light']) ?>
            <?php else: ?>
                <?= $this->Html->link('Sign in', '/login', ['class' => 'btn btn-outline-light']) ?>
            <?php endif; ?>
        </div>
        </div>
    </div>
</section>
<section class="container-xl py-4">
    <div class="markdown-body">
        <?= \Cake\Core\Configure::read('About.content', '<p>Write about this wiki, its purpose, policies and community.</p>') ?>
    </div>
</section>
