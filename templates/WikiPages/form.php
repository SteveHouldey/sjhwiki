<?php
$this->assign('title', $page ? 'Edit page' : 'New page');
$posted = $this->request->is(['post', 'put']);
$formatTools = [
    ['bold', 'Bold', 'type-bold'], ['italic', 'Italic', 'type-italic'],
    ['underline', 'Underline', 'type-underline'], ['strike', 'Strikethrough', 'type-strikethrough'],
    ['subscript', 'Subscript', 'subscript'], ['superscript', 'Superscript', 'superscript'],
];
$contentTools = [
    ['clear', 'Clear formatting', 'eraser'], ['bulletList', 'Bullet list', 'list-ul'],
    ['orderedList', 'Numbered list', 'list-ol'], ['blockquote', 'Block quote', 'blockquote-left'],
    ['code', 'Inline code', 'code-slash'], ['codeBlock', 'Code block', 'file-code'],
    ['horizontalRule', 'Horizontal line', 'hr'], ['left', 'Align left', 'text-left'],
    ['center', 'Align center', 'text-center'], ['right', 'Align right', 'text-right'],
    ['link', 'Insert or edit link', 'link-45deg'], ['unlink', 'Remove link', 'link'],
    ['upload', 'Upload an image', 'cloud-upload'], ['image', 'Insert an image URL', 'image'],
    ['tableOfContents', 'Insert table of contents', 'list-columns'], ['notification', 'Insert notification', 'bell'],
];
$tableTools = [
    ['addRow', 'Add table row', 'border-middle', 'plus-circle-fill'],
    ['deleteRow', 'Delete table row', 'border-middle', 'dash-circle-fill'],
    ['addColumn', 'Add table column', 'border-center', 'plus-circle-fill'],
    ['deleteColumn', 'Delete table column', 'border-center', 'dash-circle-fill'],
    ['headerRow', 'Toggle header row', 'border-top', ''],
    ['headerColumn', 'Toggle header column', 'border-left', ''],
    ['footer', 'Toggle footer row', 'border-bottom', ''],
    ['mergeCells', 'Merge selected cells', 'arrows-angle-contract', ''],
    ['splitCell', 'Split cell', 'arrows-angle-expand', ''],
    ['deleteTable', 'Delete table', 'table', 'dash-circle-fill'],
];
?>
<?= $this->Html->css(['bootstrap-icons.min', 'highlight.min', 'wiki-code', 'wiki-content', 'wiki-editor'], ['block' => true]) ?>
<section class="card shadow-sm">
    <div class="card-body">
    <h1><?= $page ? 'Edit page' : 'Create a page' ?></h1>
    <p>Format your page with the toolbar. Images are stored with this wiki.</p>
    <?= $this->Form->create(null, ['id' => 'wiki-page-form']) ?>
    <input type="hidden" name="submit_action" id="wiki-submit-action" value="publish">
    <?php $selectedEditor = $posted
        ? (string)$this->request->getData('editor_type', 'visual')
        : (string)($page['editor_type'] ?? 'visual'); ?>
    <div class="mb-3">
        <label class="form-label" for="editor-type">Editor</label>
        <select class="form-select" id="editor-type" name="editor_type" data-editor-mode>
            <?php foreach ($editorModes as $editorKey => $editor) : ?>
                <?php if (!$editor['enabled']) {
                    continue;
                } ?>
                <option value="<?= h($editorKey) ?>"<?= $selectedEditor === $editorKey ? ' selected' : '' ?>>
                    <?= h($editor['label']) ?>
                </option>
            <?php endforeach ?>
        </select>
        <div class="form-text" id="editor-mode-help"></div>
    </div>
    <?php if ($page) : ?>
        <?= $this->Form->hidden('version', ['value' => $posted ? $this->request->getData('version') : $page['version']]) ?>
    <?php else : ?>
        <?= $this->Form->hidden('folder', ['value' => $defaultFolder]) ?>
        <?php if ($defaultFolder !== '') : ?>
            <p>Group: <?= h($defaultFolder) ?></p>
        <?php endif; ?>
        <?php if ($hasExplicitPath) : ?>
            <?= $this->Form->control('path', ['label' => $defaultFolder !== '' ? 'Page slug' : 'Page path', 'required' => true, 'maxlength' => 190, 'value' => $defaultPath]) ?>
        <?php endif; ?>
    <?php endif; ?>
    <?= $this->Form->control('title', ['required' => true, 'maxlength' => 255, 'value' => $posted ? $this->request->getData('title') : ($page['title'] ?? ($defaultTitle ?? ''))]) ?>
    <?= $this->Form->control('body', ['type' => 'textarea', 'label' => 'Page content (HTML if JavaScript is unavailable)', 'rows' => 20, 'value' => $posted ? $this->request->getData('body') : ($page['body'] ?? '')]) ?>
    <div id="drawing-editor" class="d-none" data-drawing-editor>
        <label class="form-label" for="drawing-canvas">Drawing canvas</label>
        <canvas id="drawing-canvas" class="w-100 border rounded bg-white" width="1100" height="600"
            aria-label="Freehand drawing canvas"></canvas>
        <div class="d-flex gap-2 mt-2 align-items-center">
            <input type="color" id="drawing-color" class="form-control form-control-color" value="#263445" title="Pen color">
            <input type="range" id="drawing-size" min="1" max="24" value="3" aria-label="Pen width">
            <button type="button" class="btn btn-outline-secondary" data-drawing-clear>Clear</button>
            <span class="form-text mb-0">Draw with a pointer, mouse, or touch screen.</span>
        </div>
    </div>
    <div id="visual-editor" data-upload-url="<?= h($this->Url->build('/wikis/' . $wiki['id'] . '/media')) ?>" hidden>
        <div class="editor-toolbar d-flex flex-wrap gap-2 p-2 border rounded bg-body-tertiary" role="toolbar" aria-label="Text formatting">
            <select class="form-select form-select-sm w-auto" data-command="heading" aria-label="Text style">
                <option value="0">Paragraph</option><option value="1">Heading 1</option>
                <option value="2">Heading 2</option><option value="3">Heading 3</option>
                <option value="4">Heading 4</option><option value="5">Heading 5</option><option value="6">Heading 6</option>
            </select>
            <select class="form-select form-select-sm w-auto" data-command="fontFamily" aria-label="Font">
                <option value="">Default font</option><option value="Arial">Arial</option>
                <option value="Georgia">Georgia</option><option value="Tahoma">Tahoma</option>
                <option value="Times New Roman">Times New Roman</option><option value="Verdana">Verdana</option>
            </select>
            <select class="form-select form-select-sm w-auto" data-command="fontSize" aria-label="Font size">
                <option value="">Default size</option><option value="12px">12</option><option value="14px">14</option>
                <option value="16px">16</option><option value="18px">18</option><option value="24px">24</option>
                <option value="32px">32</option><option value="48px">48</option>
            </select>
            <?php foreach (array_merge($formatTools, $contentTools) as [$command, $label, $icon]) : ?>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-command="<?= h($command) ?>" title="<?= h($label) ?>" aria-label="<?= h($label) ?>">
                    <i class="bi bi-<?= h($icon) ?>" aria-hidden="true"></i>
                </button>
            <?php endforeach; ?>
            <div class="editor-color" role="group" aria-label="Text color">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-command="applyColor" title="Apply text color" aria-label="Apply text color"><i class="bi bi-palette" aria-hidden="true"></i></button>
                <input type="color" data-command="color" value="#263445" aria-label="Choose text color">
            </div>
            <div class="editor-color" role="group" aria-label="Highlight color">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-command="applyBackgroundColor" title="Apply highlight color" aria-label="Apply highlight color"><i class="bi bi-highlighter" aria-hidden="true"></i></button>
                <input type="color" data-command="backgroundColor" value="#fff59d" aria-label="Choose highlight color">
            </div>
            <input type="file" id="editor-image" accept="image/jpeg,image/png,image/gif,image/webp" hidden>
            <div class="editor-table-picker">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-command="table" title="Insert table" aria-label="Insert table" aria-expanded="false" aria-controls="editor-table-panel"><i class="bi bi-table" aria-hidden="true"></i></button>
                <div id="editor-table-panel" class="editor-table-popup d-none border rounded p-2 shadow" role="group" aria-label="Insert table">
                    <div class="form-label">Choose table size</div>
                    <div class="editor-table-grid" role="group" aria-label="Choose table size">
                        <?php for ($row = 1; $row <= 8; $row++) : ?>
                            <?php for ($column = 1; $column <= 8; $column++) : ?>
                                <button type="button" data-table-row="<?= $row ?>" data-table-column="<?= $column ?>" aria-label="<?= $row ?> rows by <?= $column ?> columns" tabindex="<?= $row === 1 && $column === 1 ? '0' : '-1' ?>"></button>
                            <?php endfor; ?>
                        <?php endfor; ?>
                    </div>
                    <div id="editor-table-size" class="form-text" aria-live="polite">3 rows by 3 columns</div>
                    <details class="mt-2">
                        <summary>Custom size and header</summary>
                        <div class="d-flex gap-2 mt-2">
                            <div><label class="form-label" for="editor-table-rows">Rows</label>
                            <input id="editor-table-rows" class="form-control form-control-sm" type="number" min="1" max="20" value="3"></div>
                            <div><label class="form-label" for="editor-table-columns">Columns</label>
                            <input id="editor-table-columns" class="form-control form-control-sm" type="number" min="1" max="20" value="3"></div>
                        </div>
                        <div class="form-check my-2"><input class="form-check-input" id="editor-table-header" type="checkbox" checked><label class="form-check-label" for="editor-table-header">Header row</label></div>
                        <button type="button" class="btn btn-primary btn-sm" data-panel-action="insert-table">Insert table</button>
                    </details>
                    <button type="button" class="btn btn-outline-secondary btn-sm mt-2" data-panel-action="cancel-table">Cancel</button>
                </div>
            </div>
            <div class="editor-table-tools d-flex flex-wrap gap-2" role="group" aria-label="Edit table" hidden>
                <?php foreach ($tableTools as [$command, $label, $icon, $modifier]) : ?>
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-command="<?= h($command) ?>" title="<?= h($label) ?>" aria-label="<?= h($label) ?>">
                        <i class="bi bi-<?= h($icon) ?>" aria-hidden="true"></i>
                        <?php if ($modifier) :
                            ?><i class="bi bi-<?= h($modifier) ?> editor-icon-modifier" aria-hidden="true"></i><?php
                        endif; ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-command="undo" title="Undo" aria-label="Undo"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i></button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-command="redo" title="Redo" aria-label="Redo"><i class="bi bi-arrow-clockwise" aria-hidden="true"></i></button>
        </div>
        <div id="editor-link-panel" class="d-none border rounded p-2 mt-2">
            <div class="flex-grow-1"><label class="form-label" for="editor-link-url">Link URL</label>
            <input id="editor-link-url" class="form-control" type="text" placeholder="https://example.com"></div>
            <button type="button" class="btn btn-primary btn-sm" data-panel-action="apply-link">Apply link</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-panel-action="cancel-link">Cancel</button>
        </div>
        <div id="editor-image-panel" class="d-none border rounded p-2 mt-2">
            <div class="flex-grow-1"><label class="form-label" for="editor-image-url">Image URL</label>
            <input id="editor-image-url" class="form-control" type="text" placeholder="https://example.com/image.png"></div>
            <button type="button" class="btn btn-primary btn-sm" data-panel-action="apply-image">Insert image</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-panel-action="cancel-image">Cancel</button>
        </div>
        <div id="editor-notification-panel" class="d-none border rounded p-2 mt-2">
            <div>
                <label class="form-label" for="editor-notification-type">Notification style</label>
                <select id="editor-notification-type" class="form-select">
                    <option value="info">Information — info icon</option>
                    <option value="warning">Warning — triangle icon</option>
                    <option value="success">Success — check icon</option>
                    <option value="danger">Danger — stop icon</option>
                    <option value="primary">Primary — info icon</option>
                    <option value="secondary">Secondary — question icon</option>
                    <option value="light">Light — lightbulb icon</option>
                    <option value="dark">Dark — moon icon</option>
                </select>
            </div>
            <div class="flex-grow-1">
                <label class="form-label" for="editor-notification-text">Notification text</label>
                <textarea id="editor-notification-text" class="form-control" rows="2" placeholder="Enter the notification text"></textarea>
            </div>
            <button type="button" class="btn btn-primary btn-sm" data-panel-action="apply-notification">Apply notification</button>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-panel-action="cancel-notification">Cancel</button>
        </div>
        <div id="editor-content" class="editor-content py-3 pe-3"></div>
        <p id="editor-status" class="form-text" role="status" aria-live="polite"></p>
    </div>
    <?= $this->Form->end() ?>
</div>
</section>
<?= $this->Html->script('wiki-editor', ['block' => true, 'defer' => true]) ?>
