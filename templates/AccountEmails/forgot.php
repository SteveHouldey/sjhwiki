<?php $this->assign('title', 'Forgot password'); ?>
<section class="card shadow-sm mx-auto col-12 col-md-8 col-lg-5">
    <div class="card-body p-4">
    <h1>Forgot password?</h1>
    <p>Enter your verified email address to request a password reset link.</p>
    <?= $this->Form->create(null) ?>
    <div class="form-floating mb-3">
        <input type="email" class="form-control" id="forgot-email" name="email" placeholder="Email" required autocomplete="email">
        <label for="forgot-email">Email</label>
    </div>
    <?= $this->Form->button('Send reset link') ?>
    <?= $this->Form->end() ?>
    <p><?= $this->Html->link('Back to sign in', '/login') ?></p>
    </div>
</section>
