<?php $this->assign('title', 'Edit user'); ?>
<section class="card shadow-sm col-12 col-md-8 col-lg-6 mx-auto">
    <div class="card-body">
    <h1 class="card-title">Edit <?= h($user['username']) ?></h1>
    <?= $this->Form->create(null) ?>
    <div class="row g-3 mb-3">
        <div class="col-md-6"><?= $this->Form->control('first_name', ['label' => 'First name', 'required' => true, 'maxlength' => 100, 'value' => $user['first_name']]) ?></div>
        <div class="col-md-6"><?= $this->Form->control('last_name', ['label' => 'Last name', 'required' => true, 'maxlength' => 100, 'value' => $user['last_name']]) ?></div>
    </div>
    <?= $this->Form->control('email', ['type' => 'email', 'label' => 'Email', 'value' => $user['email'], 'autocomplete' => 'email']) ?>
    <p class="form-text"><?= $user['email'] ? ($user['email_verified'] ? 'Email verified.' : 'Email verification pending.') : 'A verified email is required for password recovery.' ?></p>
    <?= $this->Form->control('active', ['type' => 'checkbox', 'checked' => (bool)$user['active']]) ?>
    <?= $this->Form->control('is_admin', ['type' => 'checkbox', 'label' => 'Application administrator', 'checked' => (bool)$user['is_admin']]) ?>
    <?= $this->Form->control('password', ['label' => 'New password (leave blank to keep current)', 'type' => 'password', 'autocomplete' => 'new-password']) ?>
    <?= $this->Form->control('password_confirm', ['label' => 'Confirm new password', 'type' => 'password']) ?>
    <?= $this->Form->button('Save') ?>
    <?= $this->Form->end() ?>
    </div>
</section>
