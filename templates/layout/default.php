<?php
/**
 * @var \App\View\AppView $this
 * @var array|null $currentUser
 * @var bool|null $hideSidebar
 * @var bool|null $publicHeader
 * @var bool|null $fullWidthLanding
 * @var bool|null $accountScreen
 * @var bool|null $aboutPage
 * @var bool|null $pageEditor
 * @var bool|null $wikiScreen
 * @var bool|null $adminScreen
 */
use Cake\Core\Configure;

$theme = strtolower((string)Configure::read('App.bootstrapTheme', 'light'));
$theme = in_array($theme, ['light', 'dark'], true) ? $theme : 'light';
$siteName = (string)Configure::read('App.siteName', 'SJHWiki');
$pageTitle = trim((string)$this->fetch('title'));
$hasSidebar = (!empty($currentUser) || (!empty($wikiScreen) && !empty($workspaceWikis))) && empty($hideSidebar);
$isAdmin = !empty($currentUser['is_admin']);
$username = (string)($currentUser['username'] ?? '');
$firstName = (string)($currentUser['first_name'] ?? '');
$lastName = (string)($currentUser['last_name'] ?? '');
$initials = '';
if ($firstName !== '' || $lastName !== '') {
    $initials = strtoupper(substr($firstName, 0, 1) . substr($lastName, 0, 1));
} else {
    $initialParts = preg_split('/[\s._-]+/', trim($username)) ?: [];
    foreach (array_slice(array_values(array_filter($initialParts)), 0, 2) as $part) {
        $initials .= strtoupper(substr($part, 0, 1));
    }
}
if ($initials === '' && $username !== '') {
    $initials = strtoupper(substr($username, 0, 2));
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= h($theme) ?>">
<head>
    <?= $this->Html->charset() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($pageTitle !== '' ? $pageTitle . ' | ' . $siteName : $siteName) ?></title>
    <?= $this->Html->meta('icon') ?>
    <?= $this->Html->css(['bootstrap.min', 'bootstrap-icons.min']) ?>
    <?= $this->Html->script('bootstrap.bundle.min', ['block' => true, 'defer' => true]) ?>
    <?= $this->Html->script('wiki', ['block' => true, 'defer' => true]) ?>
    <?php if (!empty($adminScreen)): ?>
        <?= $this->Html->css('admin') ?>
    <?php endif ?>
    <?= $this->fetch('meta') ?>
    <?= $this->fetch('css') ?>
    <?= $this->fetch('script') ?>
</head>
<body class="bg-body-tertiary d-flex flex-column min-vh-100<?= !empty($adminScreen) ? ' admin-screen' : '' ?><?= !empty($wikiScreen) && empty($pageEditor) ? ' wiki-reader-screen' : '' ?><?= $hasSidebar ? ' has-workspace-sidebar' : '' ?>">
    <?php if (empty($adminScreen)): ?>
    <nav id="main-navbar" class="navbar navbar-expand-md navbar-dark <?= $username !== '' || !empty($wikiScreen) || !empty($accountScreen) ? 'bg-primary sticky-top' : (!empty($publicHeader) ? 'fixed-top' : 'bg-primary sticky-top') ?>" <?= $username === '' && empty($wikiScreen) && empty($accountScreen) && !empty($publicHeader) ? 'style="background-color: transparent"' : '' ?> aria-label="Main navigation" data-wiki-navbar<?= $username !== '' || !empty($wikiScreen) || !empty($accountScreen) ? ' data-navbar-static="true"' : '' ?>>
        <div class="<?= $username !== '' || !empty($wikiScreen) ? 'container-fluid px-4' : 'container-xl' ?>">
            <?php if ($hasSidebar): ?>
                <button class="navbar-toggler d-lg-none me-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#workspaceSidebar" aria-controls="workspaceSidebar" aria-label="Toggle workspace navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
            <?php endif ?>
            <a class="navbar-brand d-flex align-items-center gap-2" href="<?= h($this->Url->build('/')) ?>">
                <span class="badge bg-light text-primary rounded-circle p-2" aria-hidden="true">W</span>
                <span><?= h($siteName) ?></span>
            </a>
            <button class="navbar-toggler ms-auto d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNavbar">
                <?php if (!empty($publicHeader) && $username === ''): ?>
                    <ul class="navbar-nav me-auto mb-2 mb-md-0">
                        <li class="nav-item"><?= $this->Html->link('Home', '/', ['class' => 'nav-link text-white text-nowrap']) ?></li>
                        <li class="nav-item"><?= $this->Html->link('About', '/about', ['class' => 'nav-link text-white text-nowrap']) ?></li>
                    </ul>
                <?php endif ?>
                <div class="d-flex align-items-center gap-2 ms-md-auto flex-wrap flex-md-nowrap">
                    <form class="d-flex" method="get" action="<?= h($this->Url->build('/search')) ?>">
                        <label class="visually-hidden" for="header-query">Search wikis</label>
                        <input class="form-control form-control-sm" id="header-query" name="q" type="search" placeholder="Search knowledge..." maxlength="100">
                    </form>
                    <?php if ($username !== '' && (empty($wikiScreen) || !empty($pageEditor))): ?>
                        <div class="dropdown">
                            <button class="btn p-0 border border-2 border-light rounded-circle d-flex align-items-center justify-content-center text-white fw-semibold" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= h($username) ?> account menu" title="<?= h($username) ?>" style="width:36px;height:36px;background:#06182d">
                                <span aria-hidden="true"><?= h($initials) ?></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <?php if ($isAdmin): ?>
                                    <li><?= $this->Html->link('Admin center', '/admin', ['class' => 'dropdown-item']) ?></li>
                                    <li><?= $this->Html->link('Account settings', '/admin/users/' . $currentUser['id'], ['class' => 'dropdown-item']) ?></li>
                                <?php endif ?>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <?= $this->Form->create(null, ['url' => '/logout', 'method' => 'post', 'class' => 'd-block px-2']) ?>
                                    <button type="submit" name="logout" class="dropdown-item w-100 text-start">
                                        <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Sign out
                                    </button>
                                    <?= $this->Form->end() ?>
                                </li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <?= $this->Html->link(
                            '<i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i><span>Sign in</span>',
                            '/login',
                            ['class' => 'nav-link text-white text-nowrap d-inline-flex align-items-center', 'escape' => false],
                        ) ?>
                    <?php endif ?>
                </div>
            </div>
        </div>
    </nav>
    <?php if ($username !== ''): ?>
        <nav class="navbar border-bottom bg-body py-1 sticky-top" style="top:57px" aria-label="Workspace submenu">
            <div class="<?= $username !== '' || !empty($wikiScreen) ? 'container-fluid px-4' : 'container-xl' ?>">
                <ul class="navbar-nav flex-row gap-2">
                    <li class="nav-item">
                        <?= $this->Html->link('<i class="bi bi-grid me-1" aria-hidden="true"></i>All wikis', '/', ['class' => 'nav-link text-nowrap', 'escape' => false]) ?>
                    </li>
                    <li class="nav-item">
                        <?= $this->Html->link('<i class="bi bi-search me-1" aria-hidden="true"></i>Search', '/search', ['class' => 'nav-link text-nowrap', 'escape' => false]) ?>
                    </li>
                </ul>
                <?php if (!empty($pageEditor)): ?>
                    <div class="ms-auto d-flex align-items-center gap-2">
                        <button type="submit" form="wiki-page-form" name="submit_action" value="draft" class="btn btn-outline-primary btn-sm" onclick="document.getElementById('wiki-submit-action').value='draft'">
                            <i class="bi bi-file-earmark-arrow-down me-1" aria-hidden="true"></i>Save draft
                        </button>
                        <button type="submit" form="wiki-page-form" name="submit_action" value="publish" class="btn btn-primary btn-sm" onclick="document.getElementById('wiki-submit-action').value='publish'">
                            <i class="bi bi-floppy me-1" aria-hidden="true"></i>Save
                        </button>
                    </div>
                <?php endif ?>
                <?php if ($isAdmin): ?>
                    <div class="dropdown ms-auto">
                        <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>Administration
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><?= $this->Html->link('<i class="bi bi-plus-circle me-2"></i>Create wiki', '/wikis/add', ['class' => 'dropdown-item', 'escape' => false]) ?></li>
                            <li><?= $this->Html->link('<i class="bi bi-person me-2"></i>Users', '/admin/users', ['class' => 'dropdown-item', 'escape' => false]) ?></li>
                            <li><?= $this->Html->link('<i class="bi bi-diagram-3 me-2"></i>Git sync', '/admin/sync', ['class' => 'dropdown-item', 'escape' => false]) ?></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><?= $this->Html->link('<i class="bi bi-gear me-2"></i>Admin center', '/admin', ['class' => 'dropdown-item', 'escape' => false]) ?></li>
                            <li><?= $this->Html->link('<i class="bi bi-arrow-repeat me-2"></i>Updates', '/admin/updates', ['class' => 'dropdown-item', 'escape' => false]) ?></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <div class="ms-auto"></div>
                <?php endif ?>
                <div class="ms-2">
                    <?= $this->Form->create(null, ['url' => '/logout', 'method' => 'post']) ?>
                    <button type="submit" name="logout" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i>Sign out
                    </button>
                    <?= $this->Form->end() ?>
                </div>
            </div>
        </nav>
    <?php endif ?>
    <?php endif ?>

    <?php if (!empty($adminScreen)): ?>
        <header class="admin-topbar navbar navbar-dark sticky-top">
            <div class="container-fluid">
                <a class="navbar-brand d-flex align-items-center gap-2" href="/admin">
                    <i class="bi bi-feather"></i><span><?= h($siteName) ?></span>
                </a>
                <span class="admin-topbar-label ms-3">ADMINISTRATION AREA</span>
                <a class="btn btn-sm btn-outline-light ms-auto" href="/"><i class="bi bi-box-arrow-up-right me-1"></i>Open site</a>
            </div>
        </header>
        <div class="admin-layout">
            <aside class="admin-sidebar" aria-label="Administration navigation">
                <?= $this->element('admin_sidebar') ?>
            </aside>
            <main class="admin-content">
                <div class="admin-content-inner">
                    <?= $this->Flash->render() ?>
                    <?= $this->fetch('content') ?>
                </div>
            </main>
        </div>
    <?php else: ?>
    <div class="container-fluid d-flex flex-column flex-grow-1 p-0">
        <div class="row g-0 flex-grow-1">
            <?php if ($hasSidebar): ?>
                <aside class="wiki-sidebar col-lg-2 d-none d-lg-block border-end bg-body p-3" aria-label="Workspace navigation">
                    <?= $this->element('site_sidebar') ?>
                </aside>
                <div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="workspaceSidebar" aria-labelledby="workspaceSidebarLabel">
                    <div class="offcanvas-header">
                        <h2 class="offcanvas-title fs-5" id="workspaceSidebarLabel">Workspace</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                    </div>
                    <div class="offcanvas-body">
                        <?= $this->element('site_sidebar') ?>
                    </div>
                </div>
            <?php endif ?>
            <main class="<?= $hasSidebar ? 'col-lg-10' : 'col' ?><?= !empty($fullWidthLanding) ? ' p-0' : (!empty($wikiScreen) ? ' wiki-reader-main py-0' : ' py-4') ?><?= !empty($accountScreen) ? ' d-flex align-items-center justify-content-center py-5' : '' ?>">
                <div class="<?= !empty($fullWidthLanding) ? 'container-fluid p-0' : (!empty($wikiScreen) ? 'container-fluid px-0' : 'container-xl') ?>">
                    <?php if (empty($accountScreen) || ($controller ?? null) !== 'Accounts'): ?>
                        <?= $this->Flash->render() ?>
                    <?php endif ?>
                    <?= $this->fetch('content') ?>
                </div>
            </main>
        </div>
    </div>

    <?php if ($username === ''): ?>
        <footer class="mt-auto">
            <?= $this->element('public_footer') ?>
        </footer>
    <?php endif ?>
    <footer class="border-top bg-body py-3<?= $username === '' ? '' : ' mt-auto' ?>">
        <?= $this->element('site_footer') ?>
    </footer>
    <div class="toast-container position-fixed bottom-0 end-0 p-3" aria-live="polite" aria-atomic="true"></div>
    <?php endif ?>
</body>
</html>
