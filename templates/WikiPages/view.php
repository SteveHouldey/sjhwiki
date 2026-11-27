<?php $this->assign('title', $page['title']); ?>
<?= $this->Html->css(['highlight.min', 'wiki-code', 'wiki-content'], ['block' => true]) ?>
<?= $this->Html->script('wiki-highlight', ['block' => true, 'defer' => true]) ?>
<?= $this->Html->script('wiki-download', ['block' => true, 'defer' => true]) ?>
<nav class="navbar bg-body border-bottom py-2 sticky-top" style="top:98px" aria-label="Page breadcrumb">
    <div class="container-fluid px-4">
        <ol class="breadcrumb mb-0 small">
            <li class="breadcrumb-item"><?= $this->Html->link('Wikis', '/') ?></li>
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
<div class="row g-0 min-vh-100">
    <main class="col bg-body-tertiary p-4 p-lg-5" aria-label="Page content">
        <article class="card shadow-sm rounded-4 w-100 mx-auto">
            <div class="card-body p-4 p-md-5">
                <section class="d-flex align-items-start justify-content-between gap-3 mb-4">
                    <div><p class="text-primary text-uppercase small fw-semibold mb-1"><?= h($wiki['name']) ?></p><h1 data-page-title><?= h($page['title']) ?></h1></div>
                    <div class="d-flex flex-wrap gap-2">
                        <?php if ($canHistory): ?>
                            <?= $this->Html->link('History', '/wikis/' . $wiki['id'] . '/pages/' . $page['id'] . '/history', ['class' => 'btn btn-outline-primary']) ?>
                        <?php endif; ?>
                        <?php if ($canEdit): ?>
                            <?= $this->Html->link('Edit', '/wikis/' . $wiki['id'] . '/pages/' . $page['id'] . '/edit', ['class' => 'btn btn-primary']) ?>
                        <?php endif; ?>
                    </div>
                </section>
                <div class="markdown-body" data-page-content><?= $rendered ?></div>
            </div>
        </article>
    </main>
</div>
<?php if ($canDelete): ?>
    <?= $this->Form->create(null, ['url' => '/wikis/' . $wiki['id'] . '/pages/' . $page['id'] . '/delete']) ?>
    <?= $this->Form->hidden('version', ['value' => $page['version']]) ?>
    <?= $this->Form->button('Delete page', ['class' => 'danger-button', 'onclick' => "return confirm('Delete this page?')"]) ?>
    <?= $this->Form->end() ?>
<?php endif; ?>
