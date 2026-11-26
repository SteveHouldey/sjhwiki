<?php $this->assign('title', 'Admin center'); ?>
<header class="mb-4">
    <p class="text-primary text-uppercase small fw-semibold mb-1">GLOBAL ADMINISTRATION</p>
    <h1 class="h2">Admin center</h1>
    <p class="text-body-secondary">Configure the site, account access, email, and public-facing details.</p>
</header>

<ul class="nav nav-tabs mb-3" id="adminSettingsTabs" role="tablist">
    <li class="nav-item" role="presentation"><button class="nav-link active" id="site-tab" data-bs-toggle="tab" data-bs-target="#site-pane" type="button" role="tab">Site</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="landing-tab" data-bs-toggle="tab" data-bs-target="#landing-pane" type="button" role="tab">Landing</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="about-tab" data-bs-toggle="tab" data-bs-target="#about-pane" type="button" role="tab">About</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="accounts-tab" data-bs-toggle="tab" data-bs-target="#accounts-pane" type="button" role="tab">Accounts</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="email-tab" data-bs-toggle="tab" data-bs-target="#email-pane" type="button" role="tab">Email</button></li>
</ul>

<?= $this->Form->create(null, ['id' => 'admin-settings-form']) ?>
<div class="tab-content">
    <div class="tab-pane fade show active" id="site-pane" role="tabpanel">
        <div class="card shadow-sm"><div class="card-body">
            <h2 class="h5 card-title">Site</h2>
            <?= $this->Form->control('site_name', ['label' => 'Site name', 'value' => $settings['site_name'] ?? 'SJHWiki', 'maxlength' => 100, 'required' => true]) ?>
            <?= $this->Form->control('site_tagline', ['label' => 'Site tagline', 'value' => $settings['site_tagline'] ?? '', 'maxlength' => 180]) ?>
            <?= $this->Form->control('footer_text', ['label' => 'Footer text', 'value' => $settings['footer_text'] ?? '', 'maxlength' => 180]) ?>
            <?= $this->Form->control('full_base_url', ['label' => 'Public URL', 'value' => $settings['full_base_url'] ?? \Cake\Core\Configure::read('App.fullBaseUrl'), 'maxlength' => 1024]) ?>
        </div></div>
    </div>
    <div class="tab-pane fade" id="landing-pane" role="tabpanel">
        <div class="card shadow-sm"><div class="card-body">
            <h2 class="h5 card-title">Landing page banner</h2>
            <?= $this->Form->control('landing_eyebrow', ['label' => 'Eyebrow', 'value' => $settings['landing_eyebrow'], 'maxlength' => 100]) ?>
            <?= $this->Form->control('landing_title', ['label' => 'Banner title', 'value' => $settings['landing_title'], 'maxlength' => 180]) ?>
            <?= $this->Form->control('landing_message', ['label' => 'Banner message', 'type' => 'textarea', 'rows' => 3, 'value' => $settings['landing_message'], 'maxlength' => 500]) ?>
            <?= $this->Form->control('landing_primary_label', ['label' => 'Primary button label', 'value' => $settings['landing_primary_label'], 'maxlength' => 50]) ?>
            <?= $this->Form->control('landing_primary_url', ['label' => 'Primary button URL', 'value' => $settings['landing_primary_url'], 'maxlength' => 1024]) ?>
            <?= $this->Form->control('landing_secondary_label', ['label' => 'Secondary button label', 'value' => $settings['landing_secondary_label'], 'maxlength' => 50]) ?>
            <?= $this->Form->control('landing_secondary_url', ['label' => 'Secondary button URL', 'value' => $settings['landing_secondary_url'], 'maxlength' => 1024]) ?>
            <?= $this->Form->control('landing_image', ['label' => 'Landing background image', 'value' => $settings['landing_image'], 'maxlength' => 1024, 'placeholder' => '/img/knowledge-hero.webp']) ?>
            <h3 class="h6 mt-4">Feature cards</h3>
            <?php for ($index = 1; $index <= 3; $index++): ?>
                <?php $number = ['one', 'two', 'three'][$index - 1]; ?>
                <?= $this->Form->control('feature_' . $number . '_title', ['label' => 'Feature ' . $index . ' title', 'value' => $settings['feature_' . $number . '_title'], 'maxlength' => 100]) ?>
                <?= $this->Form->control('feature_' . $number . '_message', ['label' => 'Feature ' . $index . ' message', 'type' => 'textarea', 'rows' => 2, 'value' => $settings['feature_' . $number . '_message'], 'maxlength' => 300]) ?>
            <?php endfor ?>
        </div></div>
    </div>
    <div class="tab-pane fade" id="about-pane" role="tabpanel">
        <div class="card shadow-sm"><div class="card-body">
            <h2 class="h5 card-title">About page</h2>
            <?= $this->Form->control('about_eyebrow', ['label' => 'Eyebrow', 'value' => $settings['about_eyebrow'], 'maxlength' => 100]) ?>
            <?= $this->Form->control('about_title', ['label' => 'Banner title', 'value' => $settings['about_title'], 'maxlength' => 180]) ?>
            <?= $this->Form->control('about_message', ['label' => 'Banner message', 'type' => 'textarea', 'rows' => 3, 'value' => $settings['about_message'], 'maxlength' => 500]) ?>
            <?= $this->Form->control('about_image', ['label' => 'About background image', 'value' => $settings['about_image'], 'maxlength' => 1024, 'placeholder' => '/img/knowledge-hero.webp']) ?>
            <?= $this->Form->control('about_content', ['type' => 'textarea', 'label' => 'About page content', 'rows' => 12, 'value' => $settings['about_content'], 'class' => 'form-control']) ?>
        </div></div>
    </div>
    <div class="tab-pane fade" id="accounts-pane" role="tabpanel">
        <div class="card shadow-sm"><div class="card-body">
            <h2 class="h5 card-title">Accounts and registration</h2>
            <?= $this->Form->control('registration_enabled', ['type' => 'checkbox', 'label' => 'Allow public account registration', 'checked' => ($settings['registration_enabled'] ?? '1') === '1']) ?>
            <?= $this->Form->control('require_verified_email', ['type' => 'checkbox', 'label' => 'Require a verified email for account sign-in', 'checked' => ($settings['require_verified_email'] ?? '1') === '1']) ?>
            <?= $this->Form->control('login_image', ['label' => 'Login page image', 'value' => $settings['login_image'], 'maxlength' => 1024, 'placeholder' => '/img/knowledge-hero.webp']) ?>
            <?= $this->Form->control('register_image', ['label' => 'Registration page image', 'value' => $settings['register_image'], 'maxlength' => 1024, 'placeholder' => '/img/knowledge-hero.webp']) ?>
        </div></div>
    </div>
    <div class="tab-pane fade" id="email-pane" role="tabpanel">
        <div class="card shadow-sm"><div class="card-body">
            <h2 class="h5 card-title">Email delivery</h2>
            <?= $this->Form->control('mail_from', ['label' => 'Sender email address', 'type' => 'email', 'value' => $settings['mail_from'] ?? '', 'maxlength' => 254]) ?>
            <?= $this->Form->control('smtp_host', ['label' => 'SMTP host', 'value' => $settings['smtp_host'] ?? '', 'maxlength' => 253]) ?>
            <?= $this->Form->control('smtp_port', ['label' => 'SMTP port', 'type' => 'number', 'min' => 1, 'max' => 65535, 'value' => $settings['smtp_port'] ?? '587']) ?>
            <?= $this->Form->control('smtp_encryption', ['label' => 'SMTP security', 'options' => ['tls' => 'STARTTLS', 'ssl' => 'SSL/TLS', 'none' => 'None (local testing only)'], 'value' => $settings['smtp_encryption'] ?? 'tls']) ?>
            <?= $this->Form->control('smtp_username', ['label' => 'SMTP username', 'value' => $settings['smtp_username'] ?? '', 'autocomplete' => 'username']) ?>
            <?= $this->Form->control('smtp_password', ['label' => $smtpPasswordSet ? 'SMTP password (leave blank to keep current)' : 'SMTP password', 'type' => 'password', 'autocomplete' => 'new-password']) ?>
            <hr>
            <h3 class="h6">Send test email</h3>
            <label class="form-label" for="test-email-address">Recipient</label>
            <input class="form-control mb-3" type="email" id="test-email-address" name="test_email_address" value="<?= h($settings['test_email_address'] ?? '') ?>">
            <button type="button" class="btn btn-outline-primary" id="send-test-email">Send test email</button>
            <p class="form-text" id="test-email-status" role="status" aria-live="polite"></p>
        </div></div>
    </div>
</div>
<div class="mt-3">
    <?= $this->Form->button('Save site settings', ['class' => 'btn btn-primary']) ?>
</div>
<?= $this->Form->end() ?>
<script>
    const testEmailButton = document.querySelector('#send-test-email');
    const testEmailAddress = document.querySelector('#test-email-address');
    const testEmailStatus = document.querySelector('#test-email-status');
    testEmailButton?.addEventListener('click', async () => {
        const address = testEmailAddress?.value.trim();
        if (!address) {
            testEmailStatus.textContent = 'Enter a test email recipient.';
            return;
        }
        const csrf = document.querySelector('#admin-settings-form input[name="_csrfToken"]');
        const formData = new FormData();
        formData.append('test_email_address', address);
        if (csrf) formData.append('_csrfToken', csrf.value);
        testEmailStatus.textContent = 'Sending test email...';
        testEmailButton.disabled = true;
        try {
            const response = await fetch('/admin/settings/test-email', {
                method: 'POST',
                body: formData,
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
            });
            const result = await response.json().catch(() => null);
            testEmailStatus.textContent = result?.message || (response.ok ? 'Test email sent.' : 'Test email could not be sent.');
        } catch {
            testEmailStatus.textContent = 'Test email could not be sent.';
        } finally {
            testEmailButton.disabled = false;
        }
    });
</script>
