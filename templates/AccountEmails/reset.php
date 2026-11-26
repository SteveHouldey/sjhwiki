<?php $this->assign('title', 'Reset password'); ?>
<section class="card shadow-sm mx-auto col-12 col-md-8 col-lg-5">
    <div class="card-body p-4">
    <h1>Reset password</h1>
    <?php if ($valid): ?>
        <?= $this->Form->create(null) ?>
        <div class="form-floating mb-3">
            <input type="password" class="form-control" id="reset-password" name="password" placeholder="New password" required autocomplete="new-password">
            <label for="reset-password">New password</label>
        </div>
        <div class="form-floating mb-3">
            <input type="password" class="form-control" id="reset-password-confirm" name="password_confirm" placeholder="Confirm password" required autocomplete="new-password">
            <label for="reset-password-confirm">Confirm password</label>
        </div>
        <?= $this->Form->button('Change password') ?>
        <?= $this->Form->end() ?>
    <?php else: ?>
        <p>This link is invalid, expired or has already been used.</p>
        <p><?= $this->Html->link('Request another reset link', '/forgot-password') ?></p>
    <?php endif; ?>
    </div>
</section>
