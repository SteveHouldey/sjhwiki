<?php $this->assign('title', 'Wikis'); ?>
<section class="d-flex align-items-start justify-content-between gap-3 mb-4">
    <div><p class="text-primary text-uppercase small fw-semibold mb-1">KNOWLEDGE BASE</p><h1>Your wikis</h1><p class="text-body-secondary">Explore and share knowledge in one place.</p></div>
    <?php if ($currentUser && $currentUser['is_admin']): ?>
        <?= $this->Html->link('Create wiki', '/wikis/add', ['class' => 'btn btn-primary']) ?>
    <?php endif; ?>
</section>
<?php if (!$installed): ?>
    <section class="card shadow-sm"><div class="card-body">
        <h2>Get started</h2>
        <p>Complete the first-run setup to create an administrator.</p>
        <?= $this->Html->link('Open setup', '/setup', ['class' => 'button']) ?>
    </div></section>
<?php elseif (!$wikis): ?>
    <section class="card shadow-sm"><div class="card-body"><p>No wikis are available to you yet.</p></div></section>
<?php else: ?>
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
        <?php foreach ($wikis as $wiki): ?>
            <div class="col"><a class="card h-100 text-decoration-none" href="<?= h($this->Url->build('/wikis/' . $wiki['id'])) ?>">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="badge rounded-pill text-bg-primary p-3" aria-hidden="true"><i class="bi bi-book"></i></span>
                    <span class="d-flex flex-column"><strong><?= h($wiki['name']) ?></strong><small class="text-body-secondary"><?= h($wiki['slug']) ?></small></span>
                    <span class="badge text-bg-secondary ms-auto"><?= $wiki['is_public'] ? 'Public' : 'Private' ?></span>
                </div>
            </a></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
