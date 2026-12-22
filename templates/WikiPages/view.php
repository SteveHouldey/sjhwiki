<?php $this->assign('title', $page['title']); ?>
<?= $this->Html->css(['highlight.min', 'wiki-code', 'wiki-content', 'wiki-reader'], ['block' => true]) ?>
<?= $this->Html->script('wiki-highlight', ['block' => true, 'defer' => true]) ?>
<?= $this->Html->script('wiki-download', ['block' => true, 'defer' => true]) ?>
<?= $this->Html->script('wiki-reader', ['block' => true, 'defer' => true]) ?>
<nav class="wiki-page-toolbar navbar bg-body border-bottom py-2 sticky-top" aria-label="Page breadcrumb">
    <div class="container-fluid px-4">
        <ol class="breadcrumb mb-0 small">
            <li class="breadcrumb-item"><?= $this->Html->link('<i class="bi bi-house" aria-hidden="true"></i><span class="visually-hidden">Wikis</span>', '/', ['escape' => false]) ?></li>
            <li class="breadcrumb-item"><?= $this->Html->link($wiki['name'], '/wikis/' . $wiki['id']) ?></li>
            <li class="breadcrumb-item active" aria-current="page"><?= h($page['path']) ?></li>
        </ol>
        <div class="dropdown ms-auto" data-page-download>
            <button class="btn btn-outline-primary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-download me-1" aria-hidden="true"></i>Download
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><button class="dropdown-item" type="button" data-download-format="pdf">PDF</button></li>
                <li><button class="dropdown-item" type="button" data-download-format="docx">DOCX</button></li>
                <li><button class="dropdown-item" type="button" data-download-format="rtf">RTF</button></li>
                <li><button class="dropdown-item" type="button" data-download-format="html">HTML</button></li>
                <li><button class="dropdown-item" type="button" data-download-format="txt">TXT</button></li>
            </ul>
        </div>
    </div>
</nav>
<div class="wiki-reader-grid">
    <main class="wiki-article-column" aria-label="Page content">
        <article class="wiki-article">
            <div class="wiki-article-inner">
                <header class="wiki-article-header">
                    <div>
                        <p class="wiki-article-kicker"><?= h($wiki['name']) ?></p>
                        <h1 data-page-title><?= h($page['title']) ?></h1>
                        <p class="wiki-article-summary mb-0"><?= h($page['path']) ?></p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <?php if ($canHistory) : ?>
                            <?= $this->Html->link('<i class="bi bi-clock-history me-1"></i>History', '/wikis/' . $wiki['id'] . '/pages/' . $page['id'] . '/history', ['class' => 'btn btn-outline-secondary btn-sm', 'escape' => false]) ?>
                        <?php endif; ?>
                        <?php if ($canEdit) : ?>
                            <?= $this->Html->link('<i class="bi bi-pencil-square me-1"></i>Edit', '/wikis/' . $wiki['id'] . '/pages/' . $page['id'] . '/edit', ['class' => 'btn btn-primary btn-sm', 'escape' => false]) ?>
                        <?php endif; ?>
                    </div>
                </header>
                <div class="markdown-body" data-page-content><?= $rendered ?></div>
                <?php if (($page['editor_type'] ?? '') === 'feedback') : ?>
                    <section class="wiki-feedback-board mt-5" aria-labelledby="feedback-heading">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h2 id="feedback-heading" class="h4 mb-0">Community feedback</h2>
                            <span class="badge text-bg-primary"><?= count($feedback) ?></span>
                        </div>
                        <?= $this->Form->create(null, [
                            'url' => '/wikis/' . $wiki['id'] . '/pages/' . $page['id'] . '/feedback',
                            'class' => 'card card-body mb-4',
                        ]) ?>
                            <?= $this->Form->control('title', ['label' => 'Suggestion title', 'required' => true, 'maxlength' => 160]) ?>
                            <?= $this->Form->control('body', ['type' => 'textarea', 'label' => 'Details', 'required' => true, 'rows' => 3, 'maxlength' => 2000]) ?>
                            <?= $this->Form->button('Submit feedback', ['class' => 'btn btn-primary align-self-start']) ?>
                        <?= $this->Form->end() ?>
                        <div class="vstack gap-3">
                            <?php foreach ($feedback as $item) : ?>
                                <article class="card">
                                    <div class="card-body d-flex gap-3">
                                        <?= $this->Form->create(null, [
                                            'url' => '/wikis/' . $wiki['id'] . '/pages/' . $page['id'] . '/feedback',
                                        ]) ?>
                                            <input type="hidden" name="vote_id" value="<?= (int)$item['id'] ?>">
                                            <button class="btn btn-outline-primary" type="submit" aria-label="Vote for this suggestion">
                                                <i class="bi bi-caret-up-fill d-block"></i><?= (int)$item['votes'] ?>
                                            </button>
                                        <?= $this->Form->end() ?>
                                        <div>
                                            <h3 class="h5"><?= h($item['title']) ?></h3>
                                            <p class="mb-2"><?= nl2br(h($item['body'])) ?></p>
                                            <small class="text-body-secondary">
                                                <?= h($item['username'] ?? 'Guest') ?> · <?= h($item['created']) ?> UTC
                                            </small>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach ?>
                        </div>
                    </section>
                <?php endif ?>
            </div>
        </article>
    </main>
    <aside class="wiki-inspector" aria-label="Page information">
        <div class="wiki-inspector-section">
            <h2><i class="bi bi-list-ul me-2" aria-hidden="true"></i>Contents</h2>
            <nav class="wiki-toc-nav" data-wiki-toc aria-label="On this page"></nav>
        </div>
        <div class="wiki-inspector-section">
            <h2><i class="bi bi-info-circle me-2" aria-hidden="true"></i>Page details</h2>
            <dl class="wiki-page-details">
                <div><dt>Last updated</dt><dd><?= h($page['modified']) ?> UTC</dd></div>
                <div><dt>Path</dt><dd class="text-break"><code><?= h($page['path']) ?></code></dd></div>
                <div><dt>Visibility</dt><dd><?= $wiki['is_public'] ? 'Public wiki' : 'Private wiki' ?></dd></div>
                <div><dt>Status</dt><dd><?= $page['is_draft'] ? 'Draft' : 'Published' ?></dd></div>
            </dl>
        </div>
        <?php if ($canEdit || $canHistory || $canDelete) : ?>
            <div class="wiki-inspector-section">
                <h2><i class="bi bi-lightning me-2" aria-hidden="true"></i>Actions</h2>
                <div class="d-grid gap-2">
                    <?php if ($canEdit) : ?>
                        <?= $this->Html->link('Edit page', '/wikis/' . $wiki['id'] . '/pages/' . $page['id'] . '/edit', ['class' => 'btn btn-outline-primary btn-sm']) ?>
                    <?php endif ?>
                    <?php if ($canHistory) : ?>
                        <?= $this->Html->link('Revision history', '/wikis/' . $wiki['id'] . '/pages/' . $page['id'] . '/history', ['class' => 'btn btn-outline-secondary btn-sm']) ?>
                    <?php endif ?>
                    <?php if ($canDelete) : ?>
                        <?= $this->Form->create(null, ['url' => '/wikis/' . $wiki['id'] . '/pages/' . $page['id'] . '/delete']) ?>
                        <?= $this->Form->hidden('version', ['value' => $page['version']]) ?>
                        <?= $this->Form->button('Delete page', ['class' => 'btn btn-outline-danger btn-sm w-100', 'onclick' => "return confirm('Delete this page?')"]) ?>
                        <?= $this->Form->end() ?>
                    <?php endif ?>
                </div>
            </div>
        <?php endif ?>
    </aside>
</div>
