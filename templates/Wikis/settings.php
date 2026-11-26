<?php $this->assign('title', 'Wiki settings'); ?>
<section class="card shadow-sm col-12 col-md-8 col-lg-6 mx-auto">
    <div class="card-body">
    <h1 class="card-title">Wiki settings</h1>
    <p>The Git repository includes this wiki even when it is private.</p>
    <?= $this->Form->create(null) ?>
    <?= $this->Form->control('name', ['required' => true, 'value' => $wiki['name']]) ?>
    <?= $this->Form->control('is_public', ['type' => 'checkbox', 'checked' => (bool)$wiki['is_public'], 'label' => 'Allow public reading']) ?>
    <?= $this->Form->button('Save settings') ?>
    <?= $this->Form->end() ?>
    </div>
</section>
