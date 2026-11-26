<?php $this->assign('title', 'Welcome'); ?>
<section class="position-relative overflow-hidden text-white bg-dark vh-100" style="background-image:linear-gradient(90deg,#06182dec 0%,#06182dc7 50%,#06182d48 100%),url('<?= h($this->Url->build(\Cake\Core\Configure::read('Landing.image', '/img/library-hero.png'))) ?>');background-position:center;background-size:cover;background-attachment:fixed;">
    <div class="container-xl position-relative z-1 d-flex align-items-center py-5 h-100">
        <div class="col-12 col-lg-7">
            <p class="text-uppercase fw-semibold small text-light"><?= h(\Cake\Core\Configure::read('Landing.eyebrow', 'YOUR KNOWLEDGE, CONNECTED')) ?></p>
            <h1><?= h(\Cake\Core\Configure::read('Landing.title', 'A better home for everything you know.')) ?></h1>
            <p><?= h(\Cake\Core\Configure::read('Landing.message', 'Bring ideas, documentation and shared knowledge together in a wiki built for your team.')) ?></p>
            <div class="d-flex flex-wrap gap-2">
                <?php if (!$installed): ?>
                    <?= $this->Html->link('Set up your wiki', '/setup', ['class' => 'btn btn-primary']) ?>
                <?php else: ?>
                    <?= $this->Html->link(
                        \Cake\Core\Configure::read('Landing.primary.label', 'Sign in to your workspace'),
                        \Cake\Core\Configure::read('Landing.primary.url', '/login'),
                        ['class' => 'btn btn-primary'],
                    ) ?>
                <?php endif; ?>
                <a class="btn btn-outline-light" href="<?= h(\Cake\Core\Configure::read('Landing.secondary.url', '#public-wikis')) ?>">
                    <?= h(\Cake\Core\Configure::read('Landing.secondary.label', 'Explore public wikis')) ?>
                </a>
            </div>
        </div>
    </div>
</section>

<section class="container-xl py-5" aria-label="SJHWiki features">
    <div class="text-center mx-auto mb-5" style="max-width:720px">
        <p class="text-primary text-uppercase fw-semibold small mb-2">Everything in one place</p>
        <h2 class="display-6 fw-bold mb-3">Built to help knowledge grow</h2>
        <p class="lead text-body-secondary mb-0">Create, organize, share and protect documentation without giving up the tools your team needs.</p>
    </div>
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card h-100 shadow-sm transition-card">
                <div class="card-body">
                    <div class="fs-2 text-primary mb-3"><i class="bi bi-pencil-square"></i></div>
                    <h2 class="h5 card-title"><?= h(\Cake\Core\Configure::read('Features.one.title', 'Write naturally')) ?></h2>
                    <p class="card-text text-body-secondary"><?= h(\Cake\Core\Configure::read('Features.one.message', 'Create rich pages with formatting, tables and images.')) ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm transition-card">
                <div class="card-body">
                    <div class="fs-2 text-primary mb-3"><i class="bi bi-shield-lock"></i></div>
                    <h2 class="h5 card-title"><?= h(\Cake\Core\Configure::read('Features.two.title', 'Share securely')) ?></h2>
                    <p class="card-text text-body-secondary"><?= h(\Cake\Core\Configure::read('Features.two.message', 'Keep private knowledge protected with per-wiki permissions.')) ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm transition-card">
                <div class="card-body">
                    <div class="fs-2 text-primary mb-3"><i class="bi bi-clock-history"></i></div>
                    <h2 class="h5 card-title"><?= h(\Cake\Core\Configure::read('Features.three.title', 'Keep your history')) ?></h2>
                    <p class="card-text text-body-secondary"><?= h(\Cake\Core\Configure::read('Features.three.message', 'Review earlier versions and synchronize your work with Git.')) ?></p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm transition-card">
                <div class="card-body">
                    <div class="fs-2 text-primary mb-3"><i class="bi bi-file-earmark-arrow-down"></i></div>
                    <h2 class="h5 card-title">Export your knowledge</h2>
                    <p class="card-text text-body-secondary">Download wiki pages as PDF or DOCX, with RTF, HTML and plain-text options available.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm transition-card">
                <div class="card-body">
                    <div class="fs-2 text-primary mb-3"><i class="bi bi-fonts"></i></div>
                    <h2 class="h5 card-title">Rich-text editing</h2>
                    <p class="card-text text-body-secondary">Create structured pages with formatting, tables, images, code blocks and embedded knowledge.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm transition-card">
                <div class="card-body">
                    <div class="fs-2 text-primary mb-3"><i class="bi bi-person-lock"></i></div>
                    <h2 class="h5 card-title">Role-based access</h2>
                    <p class="card-text text-body-secondary">Control read, edit, delete and administration permissions with flexible role-based access.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm transition-card">
                <div class="card-body">
                    <div class="fs-2 text-primary mb-3"><i class="bi bi-search"></i></div>
                    <h2 class="h5 card-title">Powerful knowledge search</h2>
                    <p class="card-text text-body-secondary">Search across wikis and pages to find documentation quickly.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm transition-card">
                <div class="card-body">
                    <div class="fs-2 text-primary mb-3"><i class="bi bi-folder2-open"></i></div>
                    <h2 class="h5 card-title">Organized page hierarchy</h2>
                    <p class="card-text text-body-secondary">Create folders and subfolders, with collapsible navigation and contextual actions.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm transition-card">
                <div class="card-body">
                    <div class="fs-2 text-primary mb-3"><i class="bi bi-clock-history"></i></div>
                    <h2 class="h5 card-title">Page history and restore</h2>
                    <p class="card-text text-body-secondary">Review revisions and restore earlier page versions when knowledge changes.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm transition-card">
                <div class="card-body">
                    <div class="fs-2 text-primary mb-3"><i class="bi bi-images"></i></div>
                    <h2 class="h5 card-title">Media management</h2>
                    <p class="card-text text-body-secondary">Upload and insert images directly into pages and keep them organized with each wiki.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm transition-card">
                <div class="card-body">
                    <div class="fs-2 text-primary mb-3"><i class="bi bi-git"></i></div>
                    <h2 class="h5 card-title">Git synchronization</h2>
                    <p class="card-text text-body-secondary">Synchronize page content and revisions with Git-backed repositories.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm transition-card">
                <div class="card-body">
                    <div class="fs-2 text-primary mb-3"><i class="bi bi-gear"></i></div>
                    <h2 class="h5 card-title">Global Admin Center</h2>
                    <p class="card-text text-body-secondary">Manage site identity, email, registration, public pages and application settings.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm transition-card">
                <div class="card-body">
                    <div class="fs-2 text-primary mb-3"><i class="bi bi-arrow-repeat"></i></div>
                    <h2 class="h5 card-title">Application updates</h2>
                    <p class="card-text text-body-secondary">Check releases, review changelogs and apply supported application updates.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm transition-card">
                <div class="card-body">
                    <div class="fs-2 text-primary mb-3"><i class="bi bi-globe2"></i></div>
                    <h2 class="h5 card-title">Public and private wikis</h2>
                    <p class="card-text text-body-secondary">Publish public knowledge or protect private documentation with account permissions.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 shadow-sm transition-card">
                <div class="card-body">
                    <div class="fs-2 text-primary mb-3"><i class="bi bi-envelope-check"></i></div>
                    <h2 class="h5 card-title">Account verification</h2>
                    <p class="card-text text-body-secondary">Support registration, email verification, password recovery and secure sign-in.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="position-relative overflow-hidden text-white" style="min-height:520px;background-image:linear-gradient(90deg,rgba(6,24,45,.96) 0%,rgba(6,24,45,.82) 42%,rgba(6,24,45,.16) 76%,rgba(6,24,45,.05) 100%),url('/img/team-parallax.png');background-position:center;background-size:cover;background-attachment:fixed">
    <div class="container-xl position-relative z-1 d-flex align-items-center" style="min-height:520px">
        <div class="row w-100 align-items-center g-5">
            <div class="col-lg-7 py-5">
                <p class="text-uppercase text-white-50 fw-semibold small mb-2">Your knowledge, ready to grow</p>
                <h2 class="display-5 fw-bold mb-3">Turn shared knowledge into a workspace everyone can trust.</h2>
                <p class="lead text-white-75 mb-4">Create your first wiki, invite the right people and give every document a clear place to live.</p>
                <div class="d-flex flex-wrap gap-3">
                    <?php if (!$installed): ?>
                        <?= $this->Html->link('<i class="bi bi-rocket-takeoff me-2"></i>Set up your wiki', '/setup', ['class' => 'btn btn-light btn-lg', 'escape' => false]) ?>
                    <?php else: ?>
                        <?= $this->Html->link('<i class="bi bi-person-plus me-2"></i>Start with an account', '/login', ['class' => 'btn btn-light btn-lg', 'escape' => false]) ?>
                        <a class="btn btn-outline-light btn-lg" href="#public-wikis">
                            <i class="bi bi-book me-2" aria-hidden="true"></i>Explore public wikis
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="public-wikis" class="container-xl py-4">
    <div class="mb-3">
        <p class="text-primary text-uppercase fw-semibold small mb-1">DISCOVER</p>
        <h2 class="h4">Public wikis</h2>
    </div>
    <?php if (!$wikis): ?>
        <div class="card">
            <div class="card-body">
                <p class="mb-0">There are no public wikis yet.</p>
            </div>
        </div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
            <?php foreach ($wikis as $wiki): ?>
                <div class="col">
                    <a class="card h-100 text-decoration-none" href="<?= h($this->Url->build('/wikis/' . $wiki['id'])) ?>">
                        <div class="card-body d-flex align-items-center gap-3">
                            <span class="badge rounded-pill text-bg-primary p-3" aria-hidden="true"><i class="bi bi-book"></i></span>
                            <span class="d-flex flex-column"><strong><?= h($wiki['name']) ?></strong><small class="text-body-secondary"><?= h($wiki['slug']) ?></small></span>
                            <span class="badge text-bg-secondary ms-auto">Public</span>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
