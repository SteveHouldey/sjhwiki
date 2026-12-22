<ul class="list-unstyled mb-0 wiki-tree ps-0">
    <?php $activePageId = (int)$this->request->getParam('pageId'); ?>
    <?php foreach ($nodes as $node): ?>
        <?php if (!is_array($node)) continue; ?>
        <?php
            $nodePage = is_array($node['page'] ?? null) ? $node['page'] : null;
            $nodeChildren = is_array($node['children'] ?? null) ? $node['children'] : [];
            $nodeName = (string)($node['name'] ?? '');
            $nodePath = (string)($node['path'] ?? '');
            $nodeFolderId = isset($node['folder_id']) ? (int)$node['folder_id'] : null;
        ?>
        <li class="mb-0 position-relative">
            <?php if ($nodePage): ?>
                <?php if ($nodeChildren): ?>
                    <div class="d-flex align-items-start wiki-tree-row position-relative" data-sidebar-hover-row>
                        <details class="wiki-tree-branch w-100">
                            <summary class="d-flex align-items-center gap-2 pe-5" style="height:32px">
                                <i class="bi bi-folder text-body-secondary wiki-folder-closed" aria-hidden="true"></i>
                                <i class="bi bi-folder2-open text-body-secondary wiki-folder-open" aria-hidden="true"></i>
                                <?= $this->Html->link(
                                    $nodePage['title'],
                                    '/wikis/' . $wikiId . '/pages/' . $nodePage['id'],
                                    ['class' => 'text-decoration-none text-truncate' .
                                        ((int)$nodePage['id'] === $activePageId ? ' wiki-current-page' : '')],
                                ) ?>
                                <?php if (!empty($nodePage['is_draft'])): ?>
                                    <span class="badge text-bg-warning flex-shrink-0">Draft</span>
                                <?php endif ?>
                            </summary>
                            <div class="ms-4 ps-2 border-start mt-0">
                                <?= $this->element('wiki_tree', ['nodes' => $nodeChildren, 'wikiId' => $wikiId]) ?>
                            </div>
                        </details>
                        <?php if (!empty($workspacePermissions['edit']) || !empty($workspacePermissions['delete'])): ?>
                            <div class="dropdown position-absolute end-0 top-0">
                                <button class="btn btn-link px-0 text-body-secondary opacity-0 sidebar-row-actions" style="width:28px;height:32px" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= h($nodePage['title']) ?> options" title="<?= h($nodePage['title']) ?> options">
                                    <i class="bi bi-three-dots" aria-hidden="true"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <?php if (!empty($workspacePermissions['edit'])): ?>
                                        <li><button class="dropdown-item" type="button" data-sidebar-action="rename-page" data-action-url="/wikis/<?= $wikiId ?>/pages/<?= (int)$nodePage['id'] ?>/rename" data-name="<?= h($nodePage['title']) ?>"><i class="bi bi-pencil me-2"></i>Rename</button></li>
                                    <?php endif ?>
                                    <?php if (!empty($workspacePermissions['delete'])): ?>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <?= $this->Form->create(null, ['url' => '/wikis/' . $wikiId . '/pages/' . $nodePage['id'] . '/delete']) ?>
                                            <button class="dropdown-item text-danger" type="submit" onclick="return confirm('Delete this page?')"><i class="bi bi-trash me-2"></i>Delete</button>
                                            <?= $this->Form->end() ?>
                                        </li>
                                    <?php endif ?>
                                </ul>
                            </div>
                        <?php endif ?>
                    </div>
                <?php else: ?>
                    <div class="d-flex align-items-center wiki-tree-row position-relative" data-sidebar-hover-row>
                        <span class="d-flex align-items-center gap-2 w-100 text-nowrap overflow-hidden pe-5" style="height:32px">
                            <i class="bi bi-file-earmark-text text-body-secondary" aria-hidden="true"></i>
                            <?= $this->Html->link(
                                $nodePage['title'],
                                '/wikis/' . $wikiId . '/pages/' . $nodePage['id'],
                                ['class' => 'text-decoration-none text-truncate' .
                                    ((int)$nodePage['id'] === $activePageId ? ' wiki-current-page' : '')],
                            ) ?>
                            <?php if (!empty($nodePage['is_draft'])): ?>
                                <span class="badge text-bg-warning flex-shrink-0">Draft</span>
                            <?php endif ?>
                        </span>
                        <?php if (!empty($workspacePermissions['edit']) || !empty($workspacePermissions['delete'])): ?>
                            <div class="dropdown position-absolute end-0 top-0">
                                <button class="btn btn-link px-0 text-body-secondary opacity-0 sidebar-row-actions" style="width:28px;height:32px" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= h($nodePage['title']) ?> options" title="<?= h($nodePage['title']) ?> options">
                                    <i class="bi bi-three-dots" aria-hidden="true"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <?php if (!empty($workspacePermissions['edit'])): ?>
                                        <li><button class="dropdown-item" type="button" data-sidebar-action="rename-page" data-action-url="/wikis/<?= $wikiId ?>/pages/<?= (int)$nodePage['id'] ?>/rename" data-name="<?= h($nodePage['title']) ?>"><i class="bi bi-pencil me-2"></i>Rename</button></li>
                                    <?php endif ?>
                                    <?php if (!empty($workspacePermissions['delete'])): ?>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <?= $this->Form->create(null, ['url' => '/wikis/' . $wikiId . '/pages/' . $nodePage['id'] . '/delete']) ?>
                                            <button class="dropdown-item text-danger" type="submit" onclick="return confirm('Delete this page?')"><i class="bi bi-trash me-2"></i>Delete</button>
                                            <?= $this->Form->end() ?>
                                        </li>
                                    <?php endif ?>
                                </ul>
                            </div>
                        <?php endif ?>
                    </div>
                <?php endif ?>
            <?php else: ?>
                <?php if ($nodeChildren): ?>
                    <div class="d-flex align-items-start wiki-tree-row position-relative" data-sidebar-hover-row>
                        <details class="wiki-tree-branch w-100" open>
                            <summary class="tree-folder d-flex align-items-center gap-2 text-nowrap" style="height:32px">
                                <i class="bi bi-folder text-body-secondary wiki-folder-closed" aria-hidden="true"></i>
                                <i class="bi bi-folder2-open text-body-secondary wiki-folder-open" aria-hidden="true"></i>
                                <span class="flex-grow-1"><?= h($nodeName) ?></span>
                            </summary>
                            <div class="ms-4 ps-2 border-start mt-0">
                                <?= $this->element('wiki_tree', ['nodes' => $nodeChildren, 'wikiId' => $wikiId]) ?>
                            </div>
                        </details>
                        <?php if (!empty($workspacePermissions['create'])): ?>
                            <div class="dropdown position-absolute end-0 top-0">
                                <button class="btn btn-link px-0 text-body-secondary opacity-0 sidebar-row-actions" style="width:28px;height:32px" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= h($nodeName) ?> options" title="<?= h($nodeName) ?> options">
                                    <i class="bi bi-three-dots" aria-hidden="true"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <?php if (!empty($workspacePermissions['create'])): ?>
                                        <li><button class="dropdown-item" type="button" data-sidebar-action="page" data-action-url="/wikis/<?= $wikiId ?>/pages/add" data-path="<?= h($nodePath) ?>"><i class="bi bi-file-earmark-plus me-2"></i>Add page</button></li>
                                        <li><button class="dropdown-item" type="button" data-sidebar-action="folder" data-action-url="/wikis/<?= $wikiId ?>/folders/add" data-parent="<?= h($nodePath) ?>"><i class="bi bi-folder-plus me-2"></i>Add subgroup</button></li>
                                    <?php endif ?>
                                    <?php if (!empty($workspacePermissions['edit']) && $nodeFolderId): ?>
                                        <li><button class="dropdown-item" type="button" data-sidebar-action="rename-folder" data-action-url="/wikis/<?= $wikiId ?>/folders/<?= $nodeFolderId ?>/rename" data-name="<?= h($nodeName) ?>"><i class="bi bi-pencil me-2"></i>Rename</button></li>
                                    <?php endif ?>
                                    <?php if ($nodeFolderId && !empty($workspacePermissions['delete'])): ?>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <?= $this->Form->create(null, ['url' => '/wikis/' . $wikiId . '/folders/' . $nodeFolderId . '/delete']) ?>
                                                <button class="dropdown-item text-danger" type="submit" onclick="return confirm('Delete this folder and all descendant pages?')">
                                                    <i class="bi bi-trash me-2"></i>Delete
                                                </button>
                                            <?= $this->Form->end() ?>
                                        </li>
                                    <?php endif ?>
                                </ul>
                            </div>
                        <?php endif ?>
                    </div>
                <?php else: ?>
                    <div class="d-flex align-items-start wiki-tree-row position-relative" data-sidebar-hover-row>
                        <details class="wiki-tree-branch w-100">
                            <summary class="tree-folder d-flex align-items-center gap-2 text-nowrap" style="height:32px">
                                <i class="bi bi-folder text-body-secondary wiki-folder-closed" aria-hidden="true"></i>
                                <i class="bi bi-folder2-open text-body-secondary wiki-folder-open d-none" aria-hidden="true"></i>
                                <span class="flex-grow-1"><?= h($nodeName) ?></span>
                            </summary>
                        </details>
                        <?php if (!empty($workspacePermissions['create']) || (!empty($workspacePermissions['edit']) && $nodeFolderId) || (!empty($workspacePermissions['delete']) && $nodeFolderId)): ?>
                            <div class="dropdown position-absolute end-0 top-0">
                                <button class="btn btn-link px-0 text-body-secondary opacity-0 sidebar-row-actions" style="width:28px;height:32px" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= h($nodeName) ?> options" title="<?= h($nodeName) ?> options">
                                    <i class="bi bi-three-dots" aria-hidden="true"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <?php if (!empty($workspacePermissions['create'])): ?>
                                        <li><button class="dropdown-item" type="button" data-sidebar-action="page" data-action-url="/wikis/<?= $wikiId ?>/pages/add" data-path="<?= h($nodePath) ?>"><i class="bi bi-file-earmark-plus me-2"></i>Add page</button></li>
                                        <li><button class="dropdown-item" type="button" data-sidebar-action="folder" data-action-url="/wikis/<?= $wikiId ?>/folders/add" data-parent="<?= h($nodePath) ?>"><i class="bi bi-folder-plus me-2"></i>Add subgroup</button></li>
                                    <?php endif ?>
                                    <?php if (!empty($workspacePermissions['edit']) && $nodeFolderId): ?>
                                        <li><button class="dropdown-item" type="button" data-sidebar-action="rename-folder" data-action-url="/wikis/<?= $wikiId ?>/folders/<?= $nodeFolderId ?>/rename" data-name="<?= h($nodeName) ?>"><i class="bi bi-pencil me-2"></i>Rename</button></li>
                                    <?php endif ?>
                                    <?php if ($nodeFolderId && !empty($workspacePermissions['delete'])): ?>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <?= $this->Form->create(null, ['url' => '/wikis/' . $wikiId . '/folders/' . $nodeFolderId . '/delete']) ?>
                                                <button class="dropdown-item text-danger" type="submit" onclick="return confirm('Delete this folder and all descendant pages?')"><i class="bi bi-trash me-2"></i>Delete</button>
                                            <?= $this->Form->end() ?>
                                        </li>
                                    <?php endif ?>
                                </ul>
                            </div>
                        <?php endif ?>
                    </div>
                <?php endif ?>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ul>
