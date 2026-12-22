<?php $this->assign('title', 'Add user'); ?>
<section class="card shadow-sm col-12 col-md-8 col-lg-6 mx-auto">
    <div class="card-body">
    <h1 class="card-title">Add user</h1>
    <?= $this->Form->create(null) ?>
    <div class="row g-3 mb-3">
        <div class="col-md-6"><?= $this->Form->control('first_name', ['label' => 'First name', 'required' => true, 'maxlength' => 100]) ?></div>
        <div class="col-md-6"><?= $this->Form->control('last_name', ['label' => 'Last name', 'required' => true, 'maxlength' => 100]) ?></div>
    </div>
    <?= $this->Form->control('username', ['required' => true, 'autocomplete' => 'off']) ?>
    <?= $this->Form->control('email', ['type' => 'email', 'label' => 'Email (optional)', 'autocomplete' => 'email']) ?>
    <?= $this->Form->control('password', ['type' => 'password', 'required' => true, 'autocomplete' => 'new-password']) ?>
    <?= $this->Form->control('password_confirm', ['label' => 'Confirm password', 'type' => 'password', 'required' => true]) ?>
    <?= $this->Form->control('is_admin', ['type' => 'checkbox', 'label' => 'Application administrator']) ?>
    <?= $this->Form->button('Create user') ?>
    <?= $this->Form->end() ?>
    </div>
</section>
