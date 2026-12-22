<div class="admin-sidebar-brand">
    <span class="admin-brand-mark"><i class="bi bi-feather"></i></span>
    <span><?= h(\Cake\Core\Configure::read('App.siteName', 'SJHWiki')) ?></span>
</div>
<div class="admin-sidebar-section">
    <?= $this->Html->link('<i class="bi bi-speedometer2"></i><span>Dashboard</span>', '/admin', [
        'class' => 'admin-sidebar-link' . ($this->request->getParam('controller') === 'Admin' ? ' active' : ''),
        'escape' => false,
    ]) ?>
    <a class="admin-sidebar-link" href="/"><i class="bi bi-box-arrow-up-right"></i><span>View site</span></a>
</div>
<div class="admin-sidebar-section">
    <div class="admin-sidebar-label">Site</div>
    <a class="admin-sidebar-link" href="/admin/users"><i class="bi bi-people"></i><span>Users</span><span class="admin-nav-count"><?= h((string)($adminUserCount ?? 0)) ?></span></a>
    <?= $this->Html->link('<i class="bi bi-globe2"></i><span>Wikis</span>', '/', [
        'class' => 'admin-sidebar-link', 'escape' => false,
    ]) ?>
    <?= $this->Html->link('<i class="bi bi-pencil-square"></i><span>Editors</span>', '/admin/editors', [
        'class' => 'admin-sidebar-link' . ($this->request->getParam('action') === 'editors' ? ' active' : ''),
        'escape' => false,
    ]) ?>
    <a class="admin-sidebar-link" href="/admin/sync"><i class="bi bi-git"></i><span>Git sync</span></a>
    <?= $this->Html->link('<i class="bi bi-braces"></i><span>Assets & updates</span>', '/admin/updates', [
        'class' => 'admin-sidebar-link', 'escape' => false,
    ]) ?>
</div>
<div class="admin-sidebar-section">
    <div class="admin-sidebar-label">System</div>
    <?= $this->Html->link('<i class="bi bi-sliders"></i><span>Configuration</span>', '/admin/settings', [
        'class' => 'admin-sidebar-link' .
            ($this->request->getParam('controller') === 'AdminSettings' ? ' active' : ''),
        'escape' => false,
    ]) ?>
    <?= $this->Html->link('<i class="bi bi-collection"></i><span>MCP</span>', '/admin/settings', [
        'class' => 'admin-sidebar-link', 'escape' => false,
    ]) ?>
    <?= $this->Html->link('<i class="bi bi-arrow-repeat"></i><span>Updates</span>', '/admin/updates', [
        'class' => 'admin-sidebar-link', 'escape' => false,
    ]) ?>
</div>
<div class="admin-sidebar-footer">
    <?= $this->Form->create(null, ['url' => '/logout', 'method' => 'post']) ?>
    <button class="admin-sidebar-link w-100 border-0" type="submit"><i class="bi bi-box-arrow-left"></i><span>Sign out</span></button>
    <?= $this->Form->end() ?>
</div>
