<nav class="nav nav-pills flex-column gap-1" aria-label="Workspace navigation">
    <span class="text-body-secondary small fw-semibold px-3 mb-1">WORKSPACE</span>
    <div class="d-flex align-items-center">
        <?= $this->Html->link('<i class="bi bi-grid me-2"></i>All wikis', '/', ['class' => 'nav-link flex-grow-1', 'escape' => false]) ?>
        <?php if (!empty($currentUser['is_admin'])): ?>
            <div class="dropdown">
                <button class="btn btn-link nav-link px-2 py-1 text-body-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="All wikis options" title="All wikis options">
                    <i class="bi bi-three-dots" aria-hidden="true"></i>
                </button>
                <ul class="dropdown-menu">
                    <li><?= $this->Html->link('<i class="bi bi-plus-circle me-2"></i>Create wiki', '/wikis/add', ['class' => 'dropdown-item', 'escape' => false]) ?></li>
                </ul>
            </div>
        <?php endif ?>
    </div>
    <?= $this->Html->link('<i class="bi bi-search me-2"></i>Search', '/search', ['class' => 'nav-link', 'escape' => false]) ?>
    <?php if (!empty($workspaceWikis)): ?>
        <span class="text-body-secondary small fw-semibold px-3 mt-3 mb-1">WIKIS</span>
        <?php foreach ($workspaceWikis as $workspaceWiki): ?>
            <?php $wikiId = (int)$workspaceWiki['id']; ?>
            <div class="d-flex align-items-center wiki-workspace-row position-relative" data-sidebar-hover-row>
                <details class="wiki-workspace-item w-100"<?= $wikiId === (int)$activeWikiId ? ' open' : '' ?>>
                    <summary class="d-flex align-items-center gap-2 px-3 rounded text-body-emphasis" style="height:32px">
                        <i class="bi bi-folder text-primary wiki-folder-closed" aria-hidden="true"></i>
                        <i class="bi bi-folder2-open text-primary wiki-folder-open" aria-hidden="true"></i>
                        <?= $this->Html->link(
                            $workspaceWiki['name'],
                            '/wikis/' . $wikiId,
                            ['class' => 'text-decoration-none flex-grow-1 text-body-emphasis'],
                        ) ?>
                    </summary>
                    <?php if ($wikiId === (int)$activeWikiId && !empty($workspaceTree)): ?>
                        <div class="ms-3 ps-2 border-start">
                            <?= $this->element('wiki_tree', ['nodes' => $workspaceTree, 'wikiId' => $wikiId]) ?>
                        </div>
                    <?php endif ?>
                </details>
                <?php $canManageWiki = $wikiId === (int)$activeWikiId && !empty($workspacePermissions['manage_wiki']); ?>
                <?php if (!empty($workspacePermissions['create']) || $canManageWiki): ?>
                    <div class="dropdown position-absolute end-0 top-0">
                        <button class="btn btn-link px-0 text-body-secondary opacity-0 sidebar-row-actions" style="width:28px;height:32px" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= h($workspaceWiki['name']) ?> options" title="<?= h($workspaceWiki['name']) ?> options">
                            <i class="bi bi-three-dots" aria-hidden="true"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <?php if (!empty($workspacePermissions['create'])): ?>
                                <li><button class="dropdown-item" type="button" data-sidebar-action="folder" data-action-url="/wikis/<?= $wikiId ?>/folders/add"><i class="bi bi-folder-plus me-2"></i>Add subgroup</button></li>
                                <li><button class="dropdown-item" type="button" data-sidebar-action="page" data-action-url="/wikis/<?= $wikiId ?>/pages/add"><i class="bi bi-file-earmark-plus me-2"></i>Add page</button></li>
                            <?php endif ?>
                            <?php if ($canManageWiki): ?>
                                <li><?= $this->Html->link('Wiki settings', '/wikis/' . $wikiId . '/settings', ['class' => 'dropdown-item']) ?></li>
                            <?php endif ?>
                        </ul>
                    </div>
                <?php endif ?>
            </div>
        <?php endforeach ?>
    <?php endif ?>
</nav>
<div class="modal fade" id="workspaceActionModal" tabindex="-1" aria-labelledby="workspaceActionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <?= $this->Form->create(null, ['id' => 'workspace-action-form', 'novalidate' => true]) ?>
            <input type="hidden" name="folder" id="workspace-action-folder" disabled>
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="workspaceActionModalLabel">Add item</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div data-workspace-name-field>
                    <label class="form-label" for="workspace-action-name">Name</label>
                    <input class="form-control" id="workspace-action-name" name="name" maxlength="255" required>
                </div>
                <div data-workspace-title-field hidden>
                    <label class="form-label" for="workspace-action-title">Page title</label>
                    <input class="form-control mb-3" id="workspace-action-title" name="title" maxlength="255" required>
                    <label class="form-label" for="workspace-action-path" data-workspace-path-label>Page path</label>
                    <div class="input-group" data-workspace-path-group>
                        <span class="input-group-text d-none" data-workspace-path-prefix></span>
                        <input class="form-control" id="workspace-action-path" name="path" maxlength="190" placeholder="guides/getting-started" required>
                    </div>
                    <div class="alert alert-danger py-2 mt-3 d-none" data-workspace-error role="alert">Enter a page title and path/slug.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" data-workspace-submit>Save</button>
            </div>
            <?= $this->Form->end() ?>
        </div>
    </div>
</div>
