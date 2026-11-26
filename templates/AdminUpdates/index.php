<?php $this->assign('title', 'Application updates'); ?>
<header class="mb-4">
    <p class="text-primary text-uppercase small fw-semibold mb-1">GLOBAL ADMINISTRATION</p>
    <h1 class="h2">Application updates</h1>
    <p class="text-body-secondary">Updates are checked through GitHub releases.</p>
</header>

<section class="card shadow-sm mb-4">
    <div class="card-body">
        <?php if ($error): ?>
            <div class="alert alert-warning mb-0" role="alert"><strong>Update check unavailable</strong><div><?= h($error) ?></div></div>
        <?php elseif (!$check): ?>
            <div class="alert alert-warning mb-0" role="alert"><strong>Update check unavailable</strong><div>Update information could not be retrieved.</div></div>
        <?php elseif ($check['available']): ?>
            <div class="alert alert-info" role="status">
                <strong>Update available: <?= h($check['name']) ?></strong>
                <div>Current version <strong><?= h($check['current']) ?></strong> · Available version <strong><?= h($check['version']) ?></strong></div>
            </div>
            <?php if (!empty($check['published_at'])): ?>
                <p><small class="text-body-secondary">Published <?= h(substr($check['published_at'], 0, 10)) ?></small></p>
            <?php endif ?>
            <?php if (!empty($check['notes'])): ?>
                <h2 class="h5">Release notes</h2>
                <p><?= h(mb_substr($check['notes'], 0, 3000)) ?></p>
            <?php endif ?>
            <div class="alert alert-warning">
                Before updating, create a full backup of the database and uploaded media. The updater backs up <code>config/app_local.php</code>, preserves uploaded media, runs migrations automatically, and restores available backups if an update fails.
            </div>
            <?= $this->Form->create(null, ['url' => '/admin/updates/apply', 'id' => 'apply-update-form']) ?>
            <?= $this->Form->button('Download and apply update', ['id' => 'start-update-button', 'type' => 'button', 'class' => 'btn btn-primary']) ?>
            <?= $this->Form->end() ?>
        <?php else: ?>
            <div class="alert alert-success mb-0" role="status">
                <strong><i class="bi bi-check-circle me-1"></i>You are up to date</strong>
                <div>Installed version <strong><?= h($check['current']) ?></strong></div>
            </div>
            <?php if (!empty($check['url'])): ?>
                <p class="mt-3 mb-0"><?= $this->Html->link('View latest GitHub release', $check['url'], ['target' => '_blank', 'rel' => 'noopener']) ?></p>
            <?php endif ?>
        <?php endif ?>
    </div>
</section>

<section class="card shadow-sm">
    <div class="card-header"><h2 class="h5 mb-0">Changelog</h2></div>
    <div class="card-body">
        <?php if (!$changelog): ?>
            <p class="mb-0">No published GitHub releases are available to display.</p>
        <?php else: ?>
            <div class="accordion" id="changelogAccordion">
                <?php foreach ($changelog as $index => $release): ?>
                    <?php $releaseId = 'release-' . $index; ?>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button<?= $index === 0 ? '' : ' collapsed' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#<?= h($releaseId) ?>">
                                <strong class="me-2"><?= h($release['name'] ?: $release['tag']) ?></strong>
                                <span class="badge text-bg-primary me-2"><?= h($release['version']) ?></span>
                                <?php if (!empty($release['published_at'])): ?>
                                    <small class="text-body-secondary"><?= h(substr($release['published_at'], 0, 10)) ?></small>
                                <?php endif ?>
                            </button>
                        </h2>
                        <div id="<?= h($releaseId) ?>" class="accordion-collapse collapse<?= $index === 0 ? ' show' : '' ?>" data-bs-parent="#changelogAccordion">
                            <div class="accordion-body">
                                <?php if (!empty($release['prerelease'])): ?><p><span class="badge text-bg-warning">Pre-release</span></p><?php endif ?>
                                <?php if (!empty($release['notes'])): ?>
                                    <pre class="mb-0 text-wrap"><?= h($release['notes']) ?></pre>
                                <?php else: ?>
                                    <p class="text-body-secondary mb-0">No release notes were provided.</p>
                                <?php endif ?>
                                <?php if (!empty($release['url'])): ?>
                                    <p class="mt-3 mb-0"><?= $this->Html->link('View on GitHub', $release['url'], ['target' => '_blank', 'rel' => 'noopener']) ?></p>
                                <?php endif ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>

<div class="modal fade" id="update-progress-modal" tabindex="-1" aria-labelledby="update-progress-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header"><h2 class="modal-title fs-5" id="update-progress-title">Applying update</h2></div>
            <div class="modal-body">
                <progress class="progress w-100" id="update-progress" max="100" value="0"></progress>
                <div class="d-flex justify-content-end mt-2"><strong id="update-progress-value">0%</strong></div>
                <p id="update-progress-status" class="mt-3 mb-0" role="status" aria-live="polite">Preparing update...</p>
            </div>

            <script>
                const updateForm = document.querySelector('#apply-update-form');
                const startUpdateButton = document.querySelector('#start-update-button');
                if (updateForm && startUpdateButton) {
                    const modalElement = document.querySelector('#update-progress-modal');
                    const progress = document.querySelector('#update-progress');
                    const progressValue = document.querySelector('#update-progress-value');
                    const progressStatus = document.querySelector('#update-progress-status');
                    const closeButton = document.querySelector('#update-progress-close');
                    const modalTitle = document.querySelector('#update-progress-title');
                    const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
                    let timer = null;
                    startUpdateButton.addEventListener('click', () => {
                        if (!window.confirm('Install the latest verified update now?')) return;
                        modal.show();
                        closeButton.disabled = true;
                        modalTitle.textContent = 'Applying update';
                        progress.value = 8;
                        progressValue.textContent = '8%';
                        progressStatus.textContent = 'Preparing update...';
                        let value = 8;
                        timer = window.setInterval(() => {
                            if (value < 82) {
                                value += value < 35 ? 4 : value < 65 ? 2 : 1;
                                progress.value = value;
                                progressValue.textContent = value + '%';
                                progressStatus.textContent = value < 35 ? 'Downloading verified package...' : value < 65 ? 'Checking package checksum...' : 'Installing update files...';
                            }
                        }, 500);
                        fetch(updateForm.action, {
                            method: 'POST',
                            body: new FormData(updateForm),
                            headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                        }).then(async (response) => {
                            const result = await response.json().catch(() => ({success: false, message: 'The server returned an unreadable update response.'}));
                            window.clearInterval(timer);
                            if (!response.ok || !result.success) throw new Error(result.message);
                            progress.value = 100;
                            progressValue.textContent = '100%';
                            modalTitle.textContent = 'Update complete';
                            progressStatus.textContent = result.message;
                            closeButton.disabled = false;
                            closeButton.textContent = 'Reload page';
                            closeButton.dataset.reload = 'true';
                        }).catch((error) => {
                            window.clearInterval(timer);
                            modalTitle.textContent = 'Update failed';
                            progressStatus.textContent = error.message;
                            closeButton.disabled = false;
                        });
                    });
                    closeButton.addEventListener('click', () => {
                        modal.hide();
                        if (closeButton.dataset.reload === 'true') window.location.reload();
                    });
                }
            </script>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="update-progress-close" disabled>Close</button>
            </div>
        </div>
    </div>
</div>
