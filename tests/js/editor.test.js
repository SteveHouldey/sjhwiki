import assert from 'node:assert/strict';
import { test } from 'node:test';
import { JSDOM } from 'jsdom';

const dom = new JSDOM('<!doctype html><html><body></body></html>', {
  pretendToBeVisual: true, url: 'https://wiki.example/',
});
for (const name of ['window', 'document', 'DOMParser', 'Node', 'Element', 'HTMLElement', 'MutationObserver', 'Option']) {
  globalThis[name] = dom.window[name];
}
Object.defineProperty(globalThis, 'navigator', { value: dom.window.navigator, configurable: true });
globalThis.getComputedStyle = dom.window.getComputedStyle.bind(dom.window);
globalThis.requestAnimationFrame = dom.window.requestAnimationFrame.bind(dom.window);
globalThis.cancelAnimationFrame = dom.window.cancelAnimationFrame.bind(dom.window);
const { createWikiEditor } = await import('../../assets/js/editor.js');
const { CellSelection } = await import('@tiptap/pm/tables');

function setup(content = '') {
  document.body.innerHTML = `<form id="form"><div class="mb-3"><textarea name="body"></textarea></div></form>
    <div id="editor">
      <div class="editor-toolbar">
        <select data-command="heading"><option value="0">Paragraph</option><option value="1">Heading</option></select>
        <select data-command="fontFamily"><option value="">Default</option><option value="Arial">Arial</option></select>
        <select data-command="fontSize"><option value="">Default</option><option value="18px">18</option></select>
        <button type="button" data-command="applyColor">Apply color</button>
        <input type="color" data-command="color" value="#263445">
        <button type="button" data-command="applyBackgroundColor">Apply highlight</button>
        <input type="color" data-command="backgroundColor" value="#fff59d">
        <div class="editor-table-picker">
          <button type="button" data-command="table"></button>
          <div id="editor-table-panel" class="d-none">
            <div id="editor-table-size"></div>
            <button type="button" data-table-row="1" data-table-column="1"></button>
            <button type="button" data-table-row="1" data-table-column="2"></button>
            <button type="button" data-table-row="2" data-table-column="3"></button>
            <input id="editor-table-rows" value="3"><input id="editor-table-columns" value="3">
            <input id="editor-table-header" type="checkbox" checked>
            <button type="button" data-panel-action="insert-table"></button>
            <button type="button" data-panel-action="cancel-table"></button>
          </div>
        </div>
        <div class="editor-table-tools" hidden><button type="button" data-command="footer"></button></div>
      </div>
      <input id="editor-image" type="file">
      <div id="editor-link-panel" class="d-none"><input id="editor-link-url"></div>
      <div id="editor-image-panel" class="d-none"><input id="editor-image-url"></div>
      <div id="editor-notification-panel" class="d-none">
        <select id="editor-notification-type">
          <option value="info">Information</option><option value="warning">Warning</option>
          <option value="success">Success</option><option value="danger">Danger</option>
          <option value="primary">Primary</option><option value="secondary">Secondary</option>
          <option value="light">Light</option><option value="dark">Dark</option>
        </select>
        <textarea id="editor-notification-text"></textarea>
        <button type="button" data-panel-action="apply-notification">Apply</button>
        <button type="button" data-panel-action="cancel-notification">Cancel</button>
      </div>
      <div id="editor-content"></div><p id="editor-status"></p>
    </div>`;
  const textarea = document.querySelector('textarea');
  textarea.value = content;
  const container = document.querySelector('#editor');
  return { container, textarea, editor: createWikiEditor(container, textarea) };
}

test('grid inserts a table and shows contextual table tools with a working footer', () => {
  const { container, textarea, editor } = setup();
  const tableButton = container.querySelector('[data-command="table"]');
  const tools = container.querySelector('.editor-table-tools');
  assert.equal(tools.hidden, true);
  tableButton.click();
  assert.equal(tableButton.getAttribute('aria-expanded'), 'true');
  assert.equal(container.querySelector('#editor-table-panel').classList.contains('d-none'), false);
  const firstCell = container.querySelector('[data-table-row="1"][data-table-column="1"]');
  firstCell.dispatchEvent(new dom.window.KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true }));
  assert.equal(document.activeElement.dataset.tableColumn, '2');
  assert.equal(container.querySelector('#editor-table-size').textContent, '1 rows by 2 columns');
  container.querySelector('[data-table-row="2"]').click();
  assert.equal(tableButton.getAttribute('aria-expanded'), 'false');
  assert.equal(tools.hidden, false);
  assert.equal(new DOMParser().parseFromString(textarea.value, 'text/html').querySelectorAll('tr').length, 2);
  container.querySelector('[data-command="footer"]').click();
  assert.equal(new DOMParser().parseFromString(textarea.value, 'text/html').querySelectorAll('tfoot tr').length, 1);
  editor.commands.setTextSelection(editor.state.doc.content.size - 1);
  assert.equal(tools.hidden, true);
  editor.destroy();
});

test('table picker closes on outside interaction without stealing focus', () => {
  const { container, editor } = setup();
  const tableButton = container.querySelector('[data-command="table"]');
  tableButton.click();
  document.body.dispatchEvent(new dom.window.Event('pointerdown', { bubbles: true }));
  assert.equal(container.querySelector('#editor-table-panel').classList.contains('d-none'), true);
  assert.equal(tableButton.getAttribute('aria-expanded'), 'false');
  editor.destroy();
});

test('rejects invalid table dimensions without closing the picker', () => {
  const { container, textarea, editor } = setup();
  container.querySelector('[data-command="table"]').click();
  container.querySelector('#editor-table-rows').value = '21';
  container.querySelector('[data-panel-action="insert-table"]').click();
  assert.match(container.querySelector('#editor-status').textContent, /1–20 rows/);
  assert.equal(container.querySelector('#editor-table-panel').classList.contains('d-none'), false);
  assert.doesNotMatch(textarea.value, /<table/);
  editor.destroy();
});

test('font controls format selected text and text typed at the cursor', () => {
  const { container, editor } = setup('<p>hello world</p>');
  const family = container.querySelector('[data-command="fontFamily"]');
  editor.commands.setTextSelection({ from: 1, to: 6 });
  family.value = 'Arial';
  family.dispatchEvent(new dom.window.Event('change', { bubbles: true }));
  assert.match(editor.getHTML(), /font-family: Arial[^"]*">hello/);
  editor.commands.setTextSelection(12);
  const size = container.querySelector('[data-command="fontSize"]');
  size.value = '18px';
  size.dispatchEvent(new dom.window.Event('change', { bubbles: true }));
  editor.commands.insertContent('!');
  assert.match(editor.getHTML(), /font-size: 18px[^"]*">!/);
  editor.destroy();
});

test('color controls apply current colors and preserve selected text while choosing colors', () => {
  const { container, textarea, editor } = setup('<p>hello world</p>');
  editor.commands.setTextSelection({ from: 1, to: 6 });
  container.querySelector('[data-command="applyColor"]').click();
  assert.match(textarea.value, /color: rgb\(38, 52, 69\)/);
  editor.commands.setTextSelection({ from: 7, to: 12 });
  const highlight = container.querySelector('[data-command="backgroundColor"]');
  highlight.focus();
  editor.commands.setTextSelection(1);
  highlight.value = '#ff0000';
  highlight.dispatchEvent(new dom.window.Event('change', { bubbles: true }));
  assert.match(textarea.value, /background-color: rgb\(255, 0, 0\)[^"]*">world/);
  editor.commands.setTextSelection(1);
  container.querySelector('[data-command="applyBackgroundColor"]').click();
  editor.commands.insertContent('!');
  const result = new DOMParser().parseFromString(textarea.value, 'text/html');
  assert.ok([...result.querySelectorAll('span[style*="background-color"]')]
    .some((span) => span.textContent.includes('!')));
  editor.destroy();
});

test('text color and highlight apply across selected table cells', () => {
  const { container, textarea, editor } = setup(
    '<table><tbody><tr><td><p>One</p></td><td><p>Two</p></td></tr></tbody></table>',
  );
  const second = 2 + editor.state.doc.firstChild.firstChild.firstChild.nodeSize;
  editor.view.dispatch(editor.state.tr.setSelection(CellSelection.create(editor.state.doc, 2, second)));
  container.querySelector('[data-command="applyColor"]').click();
  container.querySelector('[data-command="applyBackgroundColor"]').click();
  const doc = new DOMParser().parseFromString(textarea.value, 'text/html');
  for (const cell of doc.querySelectorAll('td')) {
    const span = cell.querySelector('span');
    assert.ok(span?.style.color);
    assert.ok(span?.style.backgroundColor);
  }
  editor.destroy();
});

test('block actions move a whole table, allow editing and undo the move', () => {
  const { container, textarea, editor } = setup(
    '<p>First</p><table><tbody><tr><td colwidth="120"><p>Cell</p></td></tr></tbody>' +
    '<tfoot><tr><td colwidth="120"><p>Footer</p></td></tr></tfoot></table><p>Last</p>',
  );
  const table = container.querySelector('.tableWrapper');
  table.dispatchEvent(new dom.window.Event('pointermove', { bubbles: true }));
  const controls = container.querySelector('.editor-block-controls');
  assert.equal(controls.hidden, false);
  controls.querySelector('.editor-block-handle').click();
  controls.querySelector('[data-block-action="up"]').click();
  let doc = new DOMParser().parseFromString(textarea.value, 'text/html');
  assert.deepEqual([...doc.body.children].map((node) => node.tagName), ['TABLE', 'P', 'P']);
  assert.equal(doc.querySelector('td').getAttribute('colwidth'), '120');
  assert.equal(doc.querySelector('tfoot').textContent, 'Footer');
  assert.equal(controls.querySelector('[data-block-action="up"]').disabled, true);
  controls.querySelector('.editor-block-handle').click();
  controls.querySelector('[data-block-action="edit"]').click();
  assert.equal(editor.isActive('table'), true);
  editor.commands.undo();
  doc = new DOMParser().parseFromString(textarea.value, 'text/html');
  assert.deepEqual([...doc.body.children].map((node) => node.tagName), ['P', 'TABLE', 'P']);
  editor.destroy();
});

test('empty lines offer block insertion without changing surrounding content', () => {
  const { container, textarea, editor } = setup('<p>Before</p><p></p><p>After</p>');
  const paragraphs = container.querySelectorAll('.tiptap > p');
  const insert = container.querySelector('.editor-block-insert');
  paragraphs[0].dispatchEvent(new dom.window.Event('pointermove', { bubbles: true }));
  assert.equal(insert.hidden, true);
  paragraphs[1].dispatchEvent(new dom.window.Event('pointermove', { bubbles: true }));
  assert.equal(insert.hidden, false);
  insert.click();
  assert.equal(insert.getAttribute('aria-expanded'), 'true');
  assert.equal(document.activeElement.dataset.insertBlock, 'paragraph');
  document.activeElement.dispatchEvent(new dom.window.KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));
  assert.equal(document.activeElement, insert);
  assert.equal(insert.getAttribute('aria-expanded'), 'false');
  insert.click();
  container.querySelector('[data-insert-block="heading2"]').click();
  editor.commands.insertContent('Title');
  const doc = new DOMParser().parseFromString(textarea.value, 'text/html');
  assert.deepEqual([...doc.body.children].map((node) => [node.tagName, node.textContent]), [
    ['P', 'Before'], ['H2', 'Title'], ['P', 'After'],
  ]);
  assert.equal(insert.getAttribute('aria-expanded'), 'false');
  editor.destroy();
});

test('pressing Enter exposes the inserter on the new empty line', () => {
  const { container, editor } = setup('<p>Before</p>');
  editor.view.dom.focus();
  editor.commands.setTextSelection(7);
  editor.view.dom.dispatchEvent(new dom.window.KeyboardEvent('keydown', { key: 'Enter', bubbles: true }));
  assert.equal(editor.state.doc.childCount, 2);
  assert.equal(container.querySelector('.editor-block-insert').hidden, false);
  editor.destroy();
});

test('block inserter creates lists, code blocks and horizontal lines', () => {
  for (const [type, selector] of [
    ['bulletList', 'ul li p'], ['orderedList', 'ol li p'], ['blockquote', 'blockquote p'],
    ['codeBlock', 'pre code'], ['horizontalRule', 'hr'],
  ]) {
    const { container, textarea, editor } = setup('<p>Before</p><p></p><p>After</p>');
    container.querySelectorAll('.tiptap > p')[1]
      .dispatchEvent(new dom.window.Event('pointermove', { bubbles: true }));
    container.querySelector('.editor-block-insert').click();
    container.querySelector(`[data-insert-block="${type}"]`).click();
    const doc = new DOMParser().parseFromString(textarea.value, 'text/html');
    assert.ok(doc.querySelector(selector), `${type} was not inserted`);
    if (type === 'codeBlock') {
      assert.equal(container.querySelector('.editor-code-block-header select').value, 'plaintext');
    }
    assert.equal(doc.body.firstElementChild.textContent, 'Before');
    assert.equal(doc.body.lastElementChild.textContent, 'After');
    editor.destroy();
  }
});

test('block inserter opens the existing table and image controls at the chosen line', () => {
  const { container, textarea, editor } = setup('<p>Before</p><p></p><p>After</p>');
  container.querySelectorAll('.tiptap > p')[1]
    .dispatchEvent(new dom.window.Event('pointermove', { bubbles: true }));
  container.querySelector('.editor-block-insert').click();
  container.querySelector('[data-insert-block="table"]').click();
  assert.equal(container.querySelector('#editor-table-panel').classList.contains('d-none'), false);
  container.querySelector('[data-table-row="2"]').click();
  let doc = new DOMParser().parseFromString(textarea.value, 'text/html');
  assert.deepEqual([...doc.body.children].map((node) => node.tagName), ['P', 'TABLE', 'P']);
  editor.commands.setContent('<p>Before</p><p></p><p>After</p>');
  container.querySelectorAll('.tiptap > p')[1]
    .dispatchEvent(new dom.window.Event('pointermove', { bubbles: true }));
  container.querySelector('.editor-block-insert').click();
  container.querySelector('[data-insert-block="image"]').click();
  assert.equal(container.querySelector('#editor-image-panel').classList.contains('d-none'), false);
  container.querySelector('#editor-image-url').value = 'https://wiki.example/image.png';
  const apply = document.createElement('button');
  apply.type = 'button';
  apply.dataset.panelAction = 'apply-image';
  container.querySelector('#editor-image-panel').append(apply);
  apply.click();
  doc = new DOMParser().parseFromString(textarea.value, 'text/html');
  assert.deepEqual([...doc.body.children].map((node) => node.tagName), ['P', 'IMG', 'P']);
  editor.destroy();
});

test('block inserter creates a table of contents placeholder with a live heading preview', () => {
  const { container, textarea, editor } = setup('<h2>Before</h2><p></p><p>After</p>');
  container.querySelectorAll('.tiptap > *')[1]
    .dispatchEvent(new dom.window.Event('pointermove', { bubbles: true }));
  container.querySelector('.editor-block-insert').click();
  container.querySelector('[data-insert-block="tableOfContents"]').click();
  const preview = container.querySelector('.tiptap > .wiki-toc');
  assert.ok(preview);
  assert.equal(preview.querySelector('li').textContent, 'Before');
  const saved = new DOMParser().parseFromString(textarea.value, 'text/html');
  assert.equal(saved.querySelectorAll('div.wiki-toc').length, 1);
  editor.destroy();
});

test('notification control associates text with Bootstrap style and icon', () => {
  const { container, textarea, editor } = setup('<p></p>');
  const button = document.createElement('button');
  button.type = 'button';
  button.dataset.command = 'notification';
  container.querySelector('.editor-toolbar').append(button);
  button.click();
  container.querySelector('#editor-notification-type').value = 'warning';
  container.querySelector('#editor-notification-text').value = 'Check this first.';
  container.querySelector('[data-panel-action="apply-notification"]').click();
  const saved = new DOMParser().parseFromString(textarea.value, 'text/html');
  const alert = saved.querySelector('.wiki-alert');
  assert.ok(alert.classList.contains('alert-warning'));
  assert.ok(alert.querySelector('.bi-exclamation-triangle-fill'));
  assert.equal(alert.textContent, 'Check this first.');
  assert.equal(container.querySelector('#editor-notification-panel').classList.contains('d-none'), true);
  editor.destroy();
});

test('existing notifications can be edited without creating another alert', () => {
  const { container, textarea, editor } = setup(
    '<div class="alert alert-info wiki-alert d-flex align-items-start" role="alert">' +
    '<i class="bi bi-info-circle-fill"></i><div class="wiki-alert-content"><p>Old text</p></div></div>',
  );
  editor.commands.setTextSelection(3);
  const button = document.createElement('button');
  button.type = 'button';
  button.dataset.command = 'notification';
  container.querySelector('.editor-toolbar').append(button);
  button.click();
  container.querySelector('#editor-notification-type').value = 'success';
  container.querySelector('#editor-notification-text').value = 'Saved successfully.';
  container.querySelector('[data-panel-action="apply-notification"]').click();
  const saved = new DOMParser().parseFromString(textarea.value, 'text/html');
  assert.equal(saved.querySelectorAll('.wiki-alert').length, 1);
  assert.ok(saved.querySelector('.alert-success .bi-check-circle-fill'));
  assert.equal(saved.querySelector('.wiki-alert-content').textContent, 'Saved successfully.');
  editor.destroy();
});

test('editing an image block updates the existing image instead of inserting another', () => {
  const { container, textarea, editor } = setup('<p>Before</p><img src="https://wiki.example/one.png"><p>After</p>');
  container.querySelector('.tiptap > .editor-image').dispatchEvent(new dom.window.Event('pointermove', { bubbles: true }));
  const controls = container.querySelector('.editor-block-controls');
  controls.querySelector('.editor-block-handle').click();
  controls.querySelector('[data-block-action="edit"]').click();
  const input = container.querySelector('#editor-image-url');
  assert.equal(input.value, 'https://wiki.example/one.png');
  input.value = 'https://wiki.example/two.png';
  const apply = document.createElement('button');
  apply.type = 'button';
  apply.dataset.panelAction = 'apply-image';
  container.querySelector('#editor-image-panel').append(apply);
  apply.click();
  const doc = new DOMParser().parseFromString(textarea.value, 'text/html');
  assert.equal(doc.querySelectorAll('img').length, 1);
  assert.equal(doc.querySelector('img').getAttribute('src'), 'https://wiki.example/two.png');
  editor.destroy();
});

test('image resizing is bounded, keyboard accessible and saved with undo', () => {
  const { container, textarea, editor } = setup('<img src="https://wiki.example/image.png" width="100" height="50">');
  const image = container.querySelector('.editor-image img');
  const imageContainer = container.querySelector('.editor-image');
  const handle = container.querySelector('.editor-image-resize');
  Object.defineProperty(imageContainer, 'clientWidth', { value: 300 });
  image.getBoundingClientRect = () => ({ width: Number.parseInt(image.style.width, 10) });
  handle.dispatchEvent(new dom.window.KeyboardEvent('keydown', { key: 'ArrowRight', bubbles: true }));
  let doc = new DOMParser().parseFromString(textarea.value, 'text/html');
  assert.equal(doc.querySelector('img').getAttribute('width'), '110');
  assert.equal(doc.querySelector('img').hasAttribute('height'), false);

  const pointer = (type, x) => {
    const event = new dom.window.MouseEvent(type, { bubbles: true, button: 0, clientX: x });
    Object.defineProperty(event, 'pointerId', { value: 1 });
    (type === 'pointerdown' ? handle : document).dispatchEvent(event);
  };
  pointer('pointerdown', 0);
  pointer('pointermove', 500);
  pointer('pointerup', 500);
  doc = new DOMParser().parseFromString(textarea.value, 'text/html');
  assert.equal(doc.querySelector('img').getAttribute('width'), '300');
  editor.commands.undo();
  assert.equal(new DOMParser().parseFromString(textarea.value, 'text/html').querySelector('img')
    .getAttribute('width'), '100');
  pointer('pointerdown', 0);
  pointer('pointermove', -500);
  pointer('pointercancel', -500);
  assert.equal(image.style.width, '100px');
  pointer('pointerdown', 0);
  pointer('pointerup', -500);
  assert.equal(new DOMParser().parseFromString(textarea.value, 'text/html').querySelector('img')
    .getAttribute('width'), '32');
  handle.dispatchEvent(new dom.window.KeyboardEvent('keydown', { key: 'ArrowRight', shiftKey: true, bubbles: true }));
  assert.equal(new DOMParser().parseFromString(textarea.value, 'text/html').querySelector('img')
    .getAttribute('width'), '82');
  editor.destroy();
});

test('code block headers change their own language and highlight code while editing', () => {
  const { container, textarea, editor } = setup(
    '<pre><code class="language-plaintext">const answer = 42;</code></pre>' +
    '<pre><code class="language-python">print(1)</code></pre>'
  );
  const blocks = container.querySelectorAll('.editor-code-block');
  const language = blocks[0].querySelector('.editor-code-block-header select');
  assert.equal(language.value, 'plaintext');
  assert.equal(blocks[1].querySelector('select').value, 'python');
  editor.commands.setTextSelection(editor.state.doc.content.size - 1);
  language.value = 'javascript';
  language.dispatchEvent(new dom.window.Event('change', { bubbles: true }));
  assert.equal(blocks[0].querySelector('.hljs-keyword')?.textContent, 'const');
  assert.equal(blocks[1].querySelector('select').value, 'python');
  assert.match(textarea.value, /language-javascript/);
  assert.doesNotMatch(textarea.value, /editor-code-block|<select/);
  editor.commands.undo();
  assert.equal(blocks[0].querySelector('select').value, 'plaintext');
  editor.commands.setContent('<pre><code class="language-javascript"></code></pre>');
  editor.commands.setTextSelection(1);
  editor.commands.insertContent('const value = 1;');
  assert.equal(container.querySelector('.hljs-keyword')?.textContent, 'const');
  assert.match(editor.getHTML(), /language-javascript/);
  editor.destroy();
});
