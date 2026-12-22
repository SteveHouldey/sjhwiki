import { Editor } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import { Table, TableKit } from '@tiptap/extension-table';
import { all, createLowlight } from 'lowlight';
import TextAlign from '@tiptap/extension-text-align';
import { BackgroundColor, Color, FontFamily, FontSize, TextStyle } from '@tiptap/extension-text-style';
import Subscript from '@tiptap/extension-subscript';
import Superscript from '@tiptap/extension-superscript';
import { FooterRow, mergeWithinSection, prepareTableContent, serializeTableContent, toggleFooter } from './table.js';
import { installBlockControls } from './blocks.js';
import { ResizableImage } from './image.js';
import { createCodeBlock } from './code-block.js';
import { alertStyles, findWikiAlert, updateWikiAlert, WikiAlert, WikiTableOfContents } from './callouts.js';

export function createWikiEditor(container, textarea) {
  const form = textarea.form;
  const status = container.querySelector('#editor-status');
  const fileInput = container.querySelector('#editor-image');
  const toolbar = container.querySelector('.editor-toolbar');
  const tableTools = toolbar.querySelector('.editor-table-tools');
  const tableButton = toolbar.querySelector('[data-command="table"]');
  const linkPanel = container.querySelector('#editor-link-panel');
  const imagePanel = container.querySelector('#editor-image-panel');
  const tablePanel = container.querySelector('#editor-table-panel');
  const notificationPanel = container.querySelector('#editor-notification-panel');
  const notificationType = container.querySelector('#editor-notification-type');
  const notificationText = container.querySelector('#editor-notification-text');
  const linkInput = container.querySelector('#editor-link-url');
  const imageInput = container.querySelector('#editor-image-url');
  const lowlight = createLowlight(all);
  const updateToolbar = (current) => {
    tableTools.hidden = !current.isActive('table');
    const textStyle = current.getAttributes('textStyle');
    toolbar.querySelector('[data-command="fontFamily"]').value = textStyle.fontFamily || '';
    toolbar.querySelector('[data-command="fontSize"]').value = textStyle.fontSize || '';
    toolbar.querySelector('[data-command="heading"]').value = current.isActive('heading')
      ? String(current.getAttributes('heading').level) : '0';
    toolbar.querySelectorAll('button[data-command]').forEach((button) => {
      const command = button.dataset.command;
      if (['bold', 'italic', 'underline', 'strike', 'subscript', 'superscript', 'bulletList',
        'orderedList', 'blockquote', 'code', 'codeBlock'].includes(command)) {
        button.setAttribute('aria-pressed', String(current.isActive(command)));
      }
    });
  };
  const editor = new Editor({
    element: container.querySelector('#editor-content'),
    extensions: [
      StarterKit.configure({ link: { openOnClick: false }, codeBlock: false }),
      createCodeBlock(lowlight),
      ResizableImage,
      TableKit.configure({ table: false, tableRow: false }),
      Table.configure({ resizable: true, handleWidth: 8, cellMinWidth: 80 }),
      FooterRow,
      WikiTableOfContents,
      WikiAlert,
      TextAlign.configure({ types: ['heading', 'paragraph'] }),
      TextStyle, Color, BackgroundColor, FontFamily, FontSize, Subscript, Superscript,
    ],
    content: prepareTableContent(textarea.value),
    editorProps: { attributes: { 'aria-label': 'Page content', role: 'textbox', 'aria-multiline': 'true' } },
    onUpdate: ({ editor: current }) => { textarea.value = serializeTableContent(current); updateToolbar(current); },
    onSelectionUpdate: ({ editor: current }) => updateToolbar(current),
  });
  updateToolbar(editor);
  textarea.value = serializeTableContent(editor);
  const textareaWrapper = textarea.closest('.mb-3') || textarea.parentElement;
  if (textareaWrapper) textareaWrapper.hidden = true;
  container.hidden = false;

  const safeUrl = (value, image = false) => {
    try {
      if (!value.trim()) return false;
      const url = new URL(value, window.location.href);
      return (image ? ['http:', 'https:'] : ['http:', 'https:', 'mailto:']).includes(url.protocol);
    } catch {
      return false;
    }
  };
  const report = (message) => { status.textContent = message; };
  const tableCommand = (command) => report(command() ? '' : 'Select a table first.');
  let colorSelection = null;
  editor.on('transaction', ({ transaction }) => {
    if (colorSelection) colorSelection = colorSelection.map(transaction.mapping);
  });
  const applyColor = (command, value, selection = null) => {
    if (editor.isActive('codeBlock')) return report('Select text outside a code block to apply color.');
    const chain = editor.chain().focus();
    if (selection) chain.command(({ tr }) => { tr.setSelection(selection.resolve(tr.doc)); return true; });
    const applied = command === 'color' ? chain.setColor(value).run() : chain.setBackgroundColor(value).run();
    report(applied ? '' : 'Select text outside a code block to apply color.');
  };
  const commands = {
    bold: () => editor.chain().focus().toggleBold().run(),
    italic: () => editor.chain().focus().toggleItalic().run(),
    underline: () => editor.chain().focus().toggleUnderline().run(),
    strike: () => editor.chain().focus().toggleStrike().run(),
    subscript: () => editor.chain().focus().toggleSubscript().run(),
    superscript: () => editor.chain().focus().toggleSuperscript().run(),
    clear: () => editor.chain().focus().unsetAllMarks().clearNodes().run(),
    bulletList: () => editor.chain().focus().toggleBulletList().run(),
    orderedList: () => editor.chain().focus().toggleOrderedList().run(),
    blockquote: () => editor.chain().focus().toggleBlockquote().run(),
    code: () => editor.chain().focus().toggleCode().run(),
    codeBlock: () => editor.chain().focus().toggleCodeBlock().run(),
    horizontalRule: () => editor.chain().focus().setHorizontalRule().run(),
    tableOfContents: () => editor.chain().focus().insertWikiTableOfContents().run(),
    notification: () => {
      linkPanel.classList.add('d-none');
      linkPanel.classList.remove('d-flex');
      imagePanel.classList.add('d-none');
      imagePanel.classList.remove('d-flex');
      tablePanel.classList.add('d-none');
      tablePanel.classList.remove('d-flex');
      const alert = findWikiAlert(editor);
      notificationType.value = alert?.node.attrs.variant || 'info';
      notificationText.value = alert?.node.textContent || '';
      notificationPanel.classList.remove('d-none');
      notificationPanel.classList.add('d-flex', 'flex-wrap', 'align-items-end', 'gap-2');
      notificationText.focus();
    },
    left: () => editor.chain().focus().setTextAlign('left').run(),
    center: () => editor.chain().focus().setTextAlign('center').run(),
    right: () => editor.chain().focus().setTextAlign('right').run(),
    applyColor: () => applyColor('color', toolbar.querySelector('[data-command="color"]').value),
    applyBackgroundColor: () => applyColor('backgroundColor', toolbar.querySelector('[data-command="backgroundColor"]').value),
    link: () => {
      imagePanel.classList.add('d-none');
      imagePanel.classList.remove('d-flex');
      tablePanel.classList.add('d-none');
      tablePanel.classList.remove('d-flex');
      tableButton.setAttribute('aria-expanded', 'false');
      notificationPanel.classList.add('d-none');
      notificationPanel.classList.remove('d-flex');
      linkInput.value = editor.getAttributes('link').href || '';
      linkPanel.classList.remove('d-none');
      linkPanel.classList.add('d-flex', 'flex-wrap', 'align-items-end', 'gap-2');
      linkInput.focus();
    },
    unlink: () => editor.chain().focus().extendMarkRange('link').unsetLink().run(),
    upload: () => fileInput.click(),
    image: () => {
      linkPanel.classList.add('d-none');
      linkPanel.classList.remove('d-flex');
      tablePanel.classList.add('d-none');
      tablePanel.classList.remove('d-flex');
      tableButton.setAttribute('aria-expanded', 'false');
      notificationPanel.classList.add('d-none');
      notificationPanel.classList.remove('d-flex');
      imageInput.value = editor.getAttributes('image').src || '';
      imagePanel.classList.remove('d-none');
      imagePanel.classList.add('d-flex', 'flex-wrap', 'align-items-end', 'gap-2');
      imageInput.focus();
    },
    table: () => {
      if (!tablePanel.classList.contains('d-none')) {
        container.querySelector('[data-panel-action="cancel-table"]').click();
        return;
      }
      linkPanel.classList.add('d-none');
      linkPanel.classList.remove('d-flex');
      imagePanel.classList.add('d-none');
      imagePanel.classList.remove('d-flex');
      notificationPanel.classList.add('d-none');
      notificationPanel.classList.remove('d-flex');
      tablePanel.classList.remove('d-none');
      tablePanel.style.transform = '';
      const bounds = tablePanel.getBoundingClientRect();
      const shift = Math.max(8 - bounds.left, Math.min(0, window.innerWidth - 8 - bounds.right));
      tablePanel.style.transform = `translateX(${shift}px)`;
      tableButton.setAttribute('aria-expanded', 'true');
      container.querySelector('[data-table-row="1"][data-table-column="1"]').focus();
    },
    addRow: () => {
      if (editor.getAttributes('tableRow').footer) return report('Select a body row to add a row above the footer.');
      tableCommand(() => editor.chain().focus().addRowAfter().run());
    },
    deleteRow: () => tableCommand(() => editor.chain().focus().deleteRow().run()),
    addColumn: () => tableCommand(() => editor.chain().focus().addColumnAfter().run()),
    deleteColumn: () => tableCommand(() => editor.chain().focus().deleteColumn().run()),
    headerRow: () => tableCommand(() => editor.chain().focus().toggleHeaderRow().run()),
    headerColumn: () => tableCommand(() => editor.chain().focus().toggleHeaderColumn().run()),
    footer: () => report(toggleFooter(editor)),
    mergeCells: () => report(mergeWithinSection(editor)),
    splitCell: () => report(editor.chain().focus().splitCell().run() ? '' : 'Select a merged table cell to split.'),
    deleteTable: () => tableCommand(() => editor.chain().focus().deleteTable().run()),
    undo: () => editor.chain().focus().undo().run(),
    redo: () => editor.chain().focus().redo().run(),
  };
  installBlockControls(editor, container.querySelector('#editor-content'), () => {
    if (editor.isActive('image')) commands.image();
    else if (findWikiAlert(editor)) commands.notification();
  }, (type) => {
    if (type === 'image') commands.image();
    else if (type === 'table') {
      if (tablePanel.classList.contains('d-none')) commands.table();
    }
    else if (type === 'notification') commands.notification();
    else container.querySelector('[data-table-row="1"][data-table-column="1"]').focus();
  });
  const rememberColorSelection = (event) => {
    if (event.target.matches('input[type="color"]') && (event.type === 'pointerdown' || !colorSelection)) {
      colorSelection = editor.state.selection.getBookmark();
    }
  };
  toolbar.addEventListener('pointerdown', rememberColorSelection);
  toolbar.addEventListener('focusin', rememberColorSelection);
  editor.on('focus', () => { colorSelection = null; });
  toolbar.addEventListener('mousedown', (event) => {
    if (event.target.closest('button[data-command]')) event.preventDefault();
  });
  toolbar.addEventListener('click', (event) => {
    const button = event.target.closest('button[data-command]');
    if (button && commands[button.dataset.command]) {
      commands[button.dataset.command]();
      updateToolbar(editor);
    }
  });
  toolbar.addEventListener('change', (event) => {
    const value = event.target.value;
    switch (event.target.dataset.command) {
      case 'heading':
        if (value === '0') editor.chain().focus().setParagraph().run();
        else editor.chain().focus().toggleHeading({ level: Number(value) }).run();
        break;
      case 'fontFamily':
        if (value) editor.chain().focus().setFontFamily(value).run();
        else editor.chain().focus().unsetFontFamily().run();
        break;
      case 'fontSize':
        if (value) editor.chain().focus().setFontSize(value).run();
        else editor.chain().focus().unsetFontSize().run();
        break;
      case 'color':
      case 'backgroundColor': {
        const selection = colorSelection;
        colorSelection = null;
        applyColor(event.target.dataset.command, value, selection);
        break;
      }
    }
    updateToolbar(editor);
  });
  const rowsInput = container.querySelector('#editor-table-rows');
  const columnsInput = container.querySelector('#editor-table-columns');
  const updateGrid = (rows, columns) => {
    container.querySelector('#editor-table-size').textContent = `${rows} rows by ${columns} columns`;
    tablePanel.querySelectorAll('[data-table-row]').forEach((cell) => {
      cell.classList.toggle('is-selected',
        Number(cell.dataset.tableRow) <= rows && Number(cell.dataset.tableColumn) <= columns);
    });
  };
  updateGrid(Number(rowsInput.value), Number(columnsInput.value));
  tablePanel.addEventListener('pointerover', (event) => {
    const cell = event.target.closest('[data-table-row]');
    if (cell) updateGrid(Number(cell.dataset.tableRow), Number(cell.dataset.tableColumn));
  });
  tablePanel.addEventListener('focusin', (event) => {
    const cell = event.target.closest('[data-table-row]');
    if (cell) {
      tablePanel.querySelectorAll('[data-table-row]').forEach((item) => { item.tabIndex = item === cell ? 0 : -1; });
      updateGrid(Number(cell.dataset.tableRow), Number(cell.dataset.tableColumn));
    }
  });
  tablePanel.addEventListener('keydown', (event) => {
    const cell = event.target.closest('[data-table-row]');
    if (event.key === 'Escape') {
      event.preventDefault();
      container.querySelector('[data-panel-action="cancel-table"]').click();
    } else if (cell && ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(event.key)) {
      event.preventDefault();
      const row = Math.min(8, Math.max(1, Number(cell.dataset.tableRow) +
        (event.key === 'ArrowDown' ? 1 : event.key === 'ArrowUp' ? -1 : 0)));
      const column = Math.min(8, Math.max(1, Number(cell.dataset.tableColumn) +
        (event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0)));
      tablePanel.querySelector(`[data-table-row="${row}"][data-table-column="${column}"]`).focus();
    }
  });
  tablePanel.addEventListener('pointerleave', () => updateGrid(Number(rowsInput.value), Number(columnsInput.value)));
  const dismissTablePanel = (event) => {
    if (!tablePanel.classList.contains('d-none') &&
        !tablePanel.contains(event.target) && !tableButton.contains(event.target)) {
      tablePanel.classList.add('d-none');
      tableButton.setAttribute('aria-expanded', 'false');
    }
  };
  document.addEventListener('pointerdown', dismissTablePanel);
  editor.on('destroy', () => document.removeEventListener('pointerdown', dismissTablePanel));
  [rowsInput, columnsInput].forEach((input) => input.addEventListener('input', () => {
    updateGrid(Number(rowsInput.value), Number(columnsInput.value));
  }));
  container.addEventListener('click', (event) => {
    const cell = event.target.closest('[data-table-row]');
    if (cell) {
      rowsInput.value = cell.dataset.tableRow;
      columnsInput.value = cell.dataset.tableColumn;
      container.querySelector('[data-panel-action="insert-table"]').click();
      return;
    }
    const action = event.target.closest('[data-panel-action]')?.dataset.panelAction;
    if (['cancel-link', 'cancel-image', 'cancel-table', 'cancel-notification'].includes(action)) {
      linkPanel.classList.add('d-none');
      linkPanel.classList.remove('d-flex');
      imagePanel.classList.add('d-none');
      imagePanel.classList.remove('d-flex');
      tablePanel.classList.add('d-none');
      tablePanel.classList.remove('d-flex');
      notificationPanel.classList.add('d-none');
      notificationPanel.classList.remove('d-flex');
      tableButton.setAttribute('aria-expanded', 'false');
      editor.commands.focus();
    } else if (action === 'apply-link') {
      const value = linkInput.value.trim();
      if (value && !safeUrl(value)) return report('Enter a valid http, https or mailto link.');
      if (value) editor.chain().focus().extendMarkRange('link').setLink({ href: value }).run();
      else editor.chain().focus().extendMarkRange('link').unsetLink().run();
      linkPanel.classList.add('d-none');
      linkPanel.classList.remove('d-flex');
      report('');
    } else if (action === 'apply-image') {
      const value = imageInput.value.trim();
      if (!safeUrl(value, true)) return report('Enter a valid http or https image URL.');
      if (editor.isActive('image')) editor.chain().focus().updateAttributes('image', { src: value }).run();
      else editor.chain().focus().setImage({ src: value }).run();
      imagePanel.classList.add('d-none');
      imagePanel.classList.remove('d-flex');
      report('');
    } else if (action === 'insert-table') {
      const rows = Number(container.querySelector('#editor-table-rows').value);
      const cols = Number(container.querySelector('#editor-table-columns').value);
      if (!Number.isInteger(rows) || !Number.isInteger(cols) || rows < 1 || cols < 1 ||
          rows > 20 || cols > 20 || rows * cols > 200) {
        return report('Choose 1–20 rows and columns, with at most 200 cells.');
      }
      const withHeaderRow = container.querySelector('#editor-table-header').checked;
      if (!editor.chain().focus().insertTable({ rows, cols, withHeaderRow }).run()) {
        return report('A table cannot be inserted at the current position.');
      }
      tablePanel.classList.add('d-none');
      tablePanel.classList.remove('d-flex');
      tableButton.setAttribute('aria-expanded', 'false');
      updateToolbar(editor);
      report('');
    } else if (action === 'apply-notification') {
      const variant = notificationType.value;
      const text = notificationText.value.trim();
      if (!alertStyles[variant]) return report('Choose a valid notification style.');
      if (!text) return report('Enter notification text.');
      const applied = findWikiAlert(editor)
        ? updateWikiAlert(editor, variant, text)
        : editor.chain().focus().insertWikiAlert({ variant }, text).run();
      if (!applied) return report('A notification cannot be inserted at the current position.');
      notificationPanel.classList.add('d-none');
      notificationPanel.classList.remove('d-flex');
      report('');
    }
  });
  [linkInput, imageInput].forEach((input) => input.addEventListener('keydown', (event) => {
    if (event.key === 'Enter') {
      event.preventDefault();
      input.parentElement.querySelector('[data-panel-action^="apply-"]').click();
    } else if (event.key === 'Escape') {
      event.preventDefault();
      input.parentElement.querySelector('[data-panel-action^="cancel-"]').click();
    }
  }));
  fileInput.addEventListener('change', async () => {
    const file = fileInput.files[0];
    if (!file) return;
    if (file.size > 20 * 1024 * 1024) {
      report('Images must be no larger than 20 MiB.');
      fileInput.value = '';
      return;
    }
    const token = form.querySelector('input[name="_csrfToken"]')?.value;
    const data = new FormData();
    data.append('image', file);
    const saveButtons = [...document.querySelectorAll('button[type="submit"], input[type="submit"]')]
      .filter((button) => button.form === form && !button.disabled);
    saveButtons.forEach((button) => { button.disabled = true; });
    report('Uploading image...');
    try {
      const response = await fetch(container.dataset.uploadUrl, {
        method: 'POST', body: data, headers: { 'X-CSRF-Token': token || '' },
      });
      if (!response.ok) {
        const result = response.headers.get('content-type')?.includes('application/json') ? await response.json() : null;
        throw new Error(result?.error || `Upload failed (HTTP ${response.status}). Check PHP upload limits.`);
      }
      const result = await response.json();
      editor.chain().focus().setImage({ src: result.url, alt: file.name }).run();
      report(result.synced ? 'Image uploaded.' : 'Image uploaded; Git synchronization is pending.');
    } catch (error) {
      report(error instanceof Error ? error.message : 'Image upload failed.');
    } finally {
      saveButtons.forEach((button) => { button.disabled = false; });
      fileInput.value = '';
    }
  });
  form.addEventListener('submit', (event) => {
    const selectedMode = form.querySelector('[data-editor-mode]')?.value || 'visual';
    if (!['visual', 'blog', 'feedback'].includes(selectedMode)) return;
    textarea.value = serializeTableContent(editor);
    if (new TextEncoder().encode(textarea.value).length > 60000) {
      event.preventDefault();
      report('Page content must be at most 60,000 bytes. Images are stored separately.');
    }
  });
  return editor;
}

const container = document.querySelector('#visual-editor');
const form = document.querySelector('#wiki-page-form, #admin-settings-form');
const textarea = form?.querySelector('textarea[name="body"], textarea[name="about_content"]');
let visualEditor;
if (container && form && textarea && form.querySelector('[data-editor-mode]')?.value !== 'drawing') {
  const mode = form.querySelector('[data-editor-mode]')?.value || 'visual';
  if (['visual', 'blog', 'feedback'].includes(mode)) visualEditor = createWikiEditor(container, textarea);
}

const modeSelect = form?.querySelector('[data-editor-mode]');
const drawing = form?.querySelector('[data-drawing-editor]');
if (modeSelect && textarea && form) {
  const help = form.querySelector('#editor-mode-help');
  const drawingCanvas = drawing?.querySelector('canvas');
  const context = drawingCanvas?.getContext('2d');
  const modeDescriptions = {
    visual: 'Rich text, tables, media, callouts, links, and code blocks.',
    markdown: 'Write GitHub-flavored Markdown source. It is rendered safely when viewed.',
    asciidoc: 'Write headings, paragraphs, and lists using AsciiDoc syntax.',
    redirect: 'Enter one internal path beginning with / or one HTTP/HTTPS URL.',
    blog: 'Create a dated article using the visual editor.',
    feedback: 'Describe the board; readers can submit ideas and vote on this page.',
    drawing: 'Draw a PNG illustration directly in the browser.',
  };
  const drawPointer = (event) => {
    if (!drawingCanvas || !context || !drawingCanvas.dataset.drawing) return;
    const point = drawingCanvas.getBoundingClientRect();
    const scaleX = drawingCanvas.width / point.width;
    const scaleY = drawingCanvas.height / point.height;
    context.lineCap = 'round';
    context.lineJoin = 'round';
    context.strokeStyle = drawing.querySelector('#drawing-color').value;
    context.lineWidth = Number(drawing.querySelector('#drawing-size').value);
    context.lineTo((event.clientX - point.left) * scaleX, (event.clientY - point.top) * scaleY);
    context.stroke();
    textarea.value = drawingCanvas.toDataURL('image/png');
  };
  if (drawingCanvas && context) {
    context.fillStyle = '#fff';
    context.fillRect(0, 0, drawingCanvas.width, drawingCanvas.height);
    if (textarea.value.startsWith('data:image/png;base64,')) {
      const image = new Image();
      image.onload = () => context.drawImage(image, 0, 0, drawingCanvas.width, drawingCanvas.height);
      image.src = textarea.value;
    }
    drawingCanvas.addEventListener('pointerdown', (event) => {
      drawingCanvas.setPointerCapture(event.pointerId);
      drawingCanvas.dataset.drawing = '1';
      context.beginPath();
      drawPointer(event);
    });
    drawingCanvas.addEventListener('pointermove', drawPointer);
    drawingCanvas.addEventListener('pointerup', () => {
      delete drawingCanvas.dataset.drawing;
      context.closePath();
    });
    drawing.querySelector('[data-drawing-clear]').addEventListener('click', () => {
      context.fillStyle = '#fff';
      context.fillRect(0, 0, drawingCanvas.width, drawingCanvas.height);
      textarea.value = drawingCanvas.toDataURL('image/png');
    });
  }
  const activate = () => {
    const mode = modeSelect.value;
    help.textContent = modeDescriptions[mode] || '';
    const rich = ['visual', 'blog', 'feedback'].includes(mode);
    drawing.classList.toggle('d-none', mode !== 'drawing');
    if (container) container.hidden = !rich || !visualEditor;
    const wrapper = textarea.closest('.mb-3') || textarea.parentElement;
    if (wrapper) wrapper.hidden = rich || mode === 'drawing';
    textarea.dataset.originalLabel ||= wrapper?.querySelector('label')?.textContent || '';
    const label = wrapper?.querySelector('label');
    if (label) {
      label.textContent = mode === 'redirect' ? 'Redirect destination'
        : mode === 'markdown' ? 'Markdown source'
          : mode === 'asciidoc' ? 'AsciiDoc source' : textarea.dataset.originalLabel;
    }
  };
  modeSelect.addEventListener('change', activate);
  activate();
  form.addEventListener('submit', () => {
    if (modeSelect.value === 'drawing') textarea.value = drawingCanvas.toDataURL('image/png');
  });
}
