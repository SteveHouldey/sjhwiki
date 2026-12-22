<?php $this->assign('title', 'Create an account'); ?>
<section class="card shadow-sm overflow-hidden mx-auto col-12 col-md-10 col-lg-9">
    <div class="row g-0">
        <div class="col-lg-5 d-none d-lg-block">
            <img src="<?= h($this->Url->build(\Cake\Core\Configure::read('Account.registerImage', '/img/knowledge-hero.webp'))) ?>" class="w-100 h-100 object-fit-cover" alt="" aria-hidden="true">
        </div>
        <div class="col-lg-7 d-flex align-items-center">
    <div class="card-body p-4 w-100">
    <h1>Create an account</h1>
    <p>Verify your email before signing in. Private wiki access requires an assigned role.</p>
    <?= $this->Form->create(null) ?>
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <div class="form-floating">
                <input type="text" class="form-control" id="register-first-name" name="first_name" placeholder="First name" required maxlength="100" autocomplete="given-name">
                <label for="register-first-name">First name</label>
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-floating">
                <input type="text" class="form-control" id="register-last-name" name="last_name" placeholder="Last name" required maxlength="100" autocomplete="family-name">
                <label for="register-last-name">Last name</label>
            </div>
        </div>
    </div>
    <div class="form-floating mb-3">
        <input type="email" class="form-control" id="register-email" name="email" placeholder="Email" required autocomplete="email">
        <label for="register-email">Email</label>
    </div>
    <div class="form-floating mb-3">
        <input type="password" class="form-control" id="register-password" name="password" placeholder="Password" required autocomplete="new-password">
        <label for="register-password">Password</label>
    </div>
    <div class="form-floating mb-3">
        <input type="password" class="form-control" id="register-password-confirm" name="password_confirm" placeholder="Confirm password" required autocomplete="new-password">
        <label for="register-password-confirm">Confirm password</label>
    </div>
    <?= $this->Form->button('Create account') ?>
    <?= $this->Form->end() ?>
    <p><?= $this->Html->link('Sign in', '/login') ?></p>
    </div>
        </div>
    </div>
</section>
