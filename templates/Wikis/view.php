<?php $this->assign('title', $wiki['name']); ?>
<?= $this->Html->css('wiki-reader', ['block' => true]) ?>
<div class="wiki-overview">
    <main class="wiki-overview-inner" aria-label="Wiki overview">
        <section class="d-flex align-items-start justify-content-between gap-3 mb-4">
            <div>
                <p class="text-primary text-uppercase small fw-semibold mb-1"><?= $wiki['is_public'] ? 'PUBLIC WIKI' : 'PRIVATE WIKI' ?></p>
                <h2><?= h($wiki['name']) ?></h2>
                <p class="text-body-secondary mb-0">Select a page from the navigation or create a new page.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($permissions['manage_roles']): ?>
                    <?= $this->Html->link('Roles', '/wikis/' . $wiki['id'] . '/roles', ['class' => 'btn btn-outline-primary']) ?>
                <?php endif; ?>
                <?php if ($permissions['manage_wiki']): ?>
                    <?= $this->Html->link('Wiki settings', '/wikis/' . $wiki['id'] . '/settings', ['class' => 'btn btn-outline-primary']) ?>
                <?php endif; ?>
                <?php if ($permissions['create']): ?>
                    <?= $this->Html->link('New page', '/wikis/' . $wiki['id'] . '/pages/add', ['class' => 'btn btn-primary']) ?>
                <?php endif; ?>
            </div>
        </section>
    </main>
</div>
