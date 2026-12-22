<div class="text-white py-5" style="background-color:#06182d">
    <div class="container-xl">
        <div class="row g-4">
            <div class="col-md-5">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <span class="badge bg-light text-primary rounded-circle p-2" aria-hidden="true">W</span>
                    <span class="fw-bold fs-5"><?= h(\Cake\Core\Configure::read('App.siteName', 'SJHWiki')) ?></span>
                </div>
                <p class="text-white-50 mb-0"><?= h(\Cake\Core\Configure::read('App.siteTagline', 'Knowledge for everyone')) ?></p>
            </div>
            <div class="col-md-3">
                <h2 class="h6 text-uppercase mb-3">Site links</h2>
                <ul class="list-unstyled mb-0 d-grid gap-2">
                    <li><?= $this->Html->link('Home', '/', ['class' => 'link-light link-offset-2 link-underline-opacity-0 link-underline-opacity-100-hover']) ?></li>
                    <li><?= $this->Html->link('About', '/about', ['class' => 'link-light link-offset-2 link-underline-opacity-0 link-underline-opacity-100-hover']) ?></li>
                    <li><?= $this->Html->link('Public wikis', '/#public-wikis', ['class' => 'link-light link-offset-2 link-underline-opacity-0 link-underline-opacity-100-hover']) ?></li>
                    <li><?= $this->Html->link('Search', '/search', ['class' => 'link-light link-offset-2 link-underline-opacity-0 link-underline-opacity-100-hover']) ?></li>
                </ul>
            </div>
            <div class="col-md-4">
                <h2 class="h6 text-uppercase mb-3">Account</h2>
                <ul class="list-unstyled mb-0 d-grid gap-2">
                    <li><?= $this->Html->link('Sign in', '/login', ['class' => 'link-light link-offset-2 link-underline-opacity-0 link-underline-opacity-100-hover']) ?></li>
                    <?php if (\Cake\Core\Configure::read('Wiki.registrationEnabled', true)): ?>
                        <li><?= $this->Html->link('Create an account', '/register', ['class' => 'link-light link-offset-2 link-underline-opacity-0 link-underline-opacity-100-hover']) ?></li>
                    <?php endif ?>
                    <li><?= $this->Html->link('Forgot password', '/forgot-password', ['class' => 'link-light link-offset-2 link-underline-opacity-0 link-underline-opacity-100-hover']) ?></li>
                    <li><?= $this->Html->link('Resend verification', '/resend-verification', ['class' => 'link-light link-offset-2 link-underline-opacity-0 link-underline-opacity-100-hover']) ?></li>
                </ul>
            </div>
        </div>
    </div>
</div>
