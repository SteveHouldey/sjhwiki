<?php $this->assign('title', 'Editors'); ?>
<div class="admin-dashboard">
    <header class="admin-dashboard-header">
        <div class="admin-dashboard-title-icon"><i class="bi bi-pencil-square"></i></div>
        <div>
            <h1>Editors</h1>
            <p>Manage the editor and content types available in wikis.</p>
        </div>
    </header>
    <?= $this->Form->create(null) ?>
    <div class="admin-editor-list">
        <?php foreach ($modes as $key => $mode) : ?>
            <div class="admin-editor-row">
                <div class="admin-editor-icon"><i class="bi <?= h(match ($key) {
                    'asciidoc' => 'bi-filetype-adoc',
                    'blog' => 'bi-journal-richtext',
                    'feedback' => 'bi-chat-left-heart',
                    'drawing' => 'bi-pencil',
                    'markdown' => 'bi-markdown',
                    'redirect' => 'bi-sign-turn-right',
                    default => 'bi-layout-text-window',
                                                            }) ?>"></i></div>
                <div class="flex-grow-1">
                    <h2><?= h($mode['label']) ?></h2>
                    <p><?= h($mode['description']) ?></p>
                </div>
                <div class="form-check form-switch">
                    <?= $this->Form->checkbox(
                        'editor_' . $key . '_enabled',
                        ['class' => 'form-check-input', 'checked' => $mode['enabled'], 'id' => 'editor-' . $key],
                    ) ?>
                    <label class="form-check-label" for="editor-<?= h($key) ?>">
                        <?= $mode['enabled'] ? 'Active' : 'Inactive' ?>
                    </label>
                </div>
            </div>
        <?php endforeach ?>
    </div>
    <div class="d-flex justify-content-end mt-3">
        <?= $this->Form->button('Apply editor availability', ['class' => 'btn btn-primary']) ?>
    </div>
    <?= $this->Form->end() ?>
</div>
