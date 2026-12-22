<?php $this->assign('title', 'Sign in'); ?>
<section class="card shadow-sm overflow-hidden mx-auto col-12 col-md-10 col-lg-8">
    <div class="row g-0">
        <div class="col-lg-5 d-none d-lg-block">
            <img src="<?= h($this->Url->build(\Cake\Core\Configure::read('Account.loginImage', '/img/knowledge-hero.webp'))) ?>" class="w-100 h-100 object-fit-cover" alt="" aria-hidden="true">
        </div>
        <div class="col-lg-7 d-flex align-items-center">
    <div class="card-body p-4 w-100">
    <?php if ($this->request->getQuery('registration') === 'disabled'): ?>
        <div class="alert alert-warning d-flex align-items-start" role="alert">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0 me-2" aria-hidden="true"></i>
            <div>Public registration is currently disabled. Contact an administrator for account access.</div>
        </div>
    <?php endif ?>
    <?php if (in_array($this->request->getQuery('setup'), ['complete', 'remove-token'], true)): ?>
        <p>Setup complete. Sign in, then request an email verification link for your administrator address.</p>
        <?php if ($this->request->getQuery('setup') === 'remove-token'): ?>
            <p>Remove config/setup-token.txt using your hosting file manager.</p>
        <?php endif; ?>
    <?php endif; ?>
    <h1>Sign in</h1>
    <?= $this->Flash->render() ?>
    <?= $this->Form->create(null) ?>
    <div class="form-floating mb-3">
        <input type="text" class="form-control" id="login-email" name="email" placeholder="Email address or username" required autocomplete="username" maxlength="254">
        <label for="login-email">Email address or username</label>
    </div>
    <div class="form-floating mb-3">
        <input type="password" class="form-control" id="login-password" name="password" placeholder="Password" required autocomplete="current-password">
        <label for="login-password">Password</label>
    </div>
    <?= $this->Form->button('Sign in', ['class' => 'btn btn-primary']) ?>
    <?= $this->Form->end() ?>
    <?php if (!empty($registrationEnabled)): ?>
        <p><?= $this->Html->link('Create an account', '/register') ?></p>
    <?php endif ?>
    </div>
        </div>
    </div>
    <footer class="card-footer bg-body-tertiary border-top d-flex justify-content-center flex-wrap gap-3 py-3">
        <?= $this->Html->link('Forgot password?', '/forgot-password', ['class' => 'text-decoration-none']) ?>
        <span class="text-body-secondary" aria-hidden="true">·</span>
        <?= $this->Html->link('Resend verification', '/resend-verification', ['class' => 'text-decoration-none']) ?>
    </footer>
</section>
