<?php $this->assign('title', 'Create wiki'); ?>
<section class="card shadow-sm col-12 col-md-8 col-lg-6 mx-auto">
    <div class="card-body">
    <h1 class="card-title">Create a wiki</h1>
    <?= $this->Form->create(null) ?>
    <?= $this->Form->control('name', ['required' => true, 'maxlength' => 150]) ?>
    <?= $this->Form->control('slug', ['required' => true]) ?>
    <p class="form-text">Use lowercase letters, numbers and hyphens. The slug cannot be changed later.</p>
    <?= $this->Form->control('is_public', ['type' => 'checkbox', 'label' => 'Allow public reading']) ?>
    <p>Private wiki content is also stored in the shared Git repository.</p>
    <?= $this->Form->button('Create wiki') ?>
    <?= $this->Form->end() ?>
    </div>
</section>
