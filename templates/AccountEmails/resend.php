<?php $this->assign('title', 'Resend verification'); ?>
<section class="card shadow-sm mx-auto col-12 col-md-8 col-lg-5">
    <div class="card-body p-4">
    <h1>Resend verification</h1>
    <p>Enter your email address to request another verification link.</p>
    <?= $this->Form->create(null) ?>
    <div class="form-floating mb-3">
        <input type="email" class="form-control" id="resend-email" name="email" placeholder="Email" required autocomplete="email">
        <label for="resend-email">Email</label>
    </div>
    <?= $this->Form->button('Send verification link') ?>
    <?= $this->Form->end() ?>
    <p><?= $this->Html->link('Back to sign in', '/login') ?></p>
    </div>
</section>
