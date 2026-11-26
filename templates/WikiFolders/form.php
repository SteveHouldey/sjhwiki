<?php $this->assign('title', 'Add folder'); ?>
<section class="card shadow-sm mx-auto" style="max-width:600px">
    <div class="card-body p-4">
        <h1 class="h4 mb-3">Add folder</h1>
        <?= $this->Form->create(null) ?>
        <div class="form-floating mb-3">
            <?= $this->Form->control('name', [
                'type' => 'text',
                'label' => 'Folder name',
                'required' => true,
                'maxlength' => 255,
                'class' => 'form-control',
            ]) ?>
        </div>
        <?php if (!empty($parent)): ?>
            <p class="text-body-secondary small">Inside: <code><?= h($parent) ?></code></p>
        <?php endif ?>
        <div class="d-flex gap-2">
            <?= $this->Form->button('Create folder', ['class' => 'btn btn-primary']) ?>
            <?= $this->Html->link('Cancel', '/wikis/' . $wiki['id'], ['class' => 'btn btn-outline-secondary']) ?>
        </div>
        <?= $this->Form->end() ?>
    </div>
</section>
