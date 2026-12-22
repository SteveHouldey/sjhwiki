import { Fragment } from '@tiptap/pm/model';
import { NodeSelection, Selection } from '@tiptap/pm/state';

export function installBlockControls(editor, host, onEdit, onInsert) {
  const controls = document.createElement('div');
  controls.className = 'editor-block-controls';
  controls.hidden = true;
  controls.innerHTML = `
    <button type="button" class="btn btn-outline-secondary btn-sm editor-block-insert"
      aria-label="Insert block" aria-expanded="false" title="Insert block" hidden>
      <i class="bi bi-plus-lg" aria-hidden="true"></i>
    </button>
    <button type="button" class="btn btn-outline-secondary btn-sm editor-block-handle"
      aria-label="Block actions" aria-expanded="false" title="Block actions">
      <i class="bi bi-grip-vertical" aria-hidden="true"></i>
    </button>
    <div class="editor-block-menu editor-block-actions border rounded shadow-sm" role="group" aria-label="Block actions" hidden>
      <button type="button" data-block-action="edit">Edit block</button>
      <button type="button" data-block-action="up">Move up</button>
      <button type="button" data-block-action="down">Move down</button>
    </div>
    <div class="editor-block-menu editor-block-insert-menu border rounded shadow-sm" role="group" aria-label="Insert block" hidden>
      <button type="button" data-insert-block="paragraph">Paragraph</button>
      <button type="button" data-insert-block="heading1">Heading 1</button>
      <button type="button" data-insert-block="heading2">Heading 2</button>
      <button type="button" data-insert-block="heading3">Heading 3</button>
      <button type="button" data-insert-block="bulletList">Bullet list</button>
      <button type="button" data-insert-block="orderedList">Numbered list</button>
      <button type="button" data-insert-block="blockquote">Block quote</button>
      <button type="button" data-insert-block="codeBlock">Code block</button>
      <button type="button" data-insert-block="tableOfContents">Table of contents</button>
      <button type="button" data-insert-block="notification">Notification</button>
      <button type="button" data-insert-block="table">Table</button>
      <button type="button" data-insert-block="image">Image</button>
      <button type="button" data-insert-block="horizontalRule">Horizontal line</button>
    </div>`;
  host.append(controls);
  const handle = controls.querySelector('.editor-block-handle');
  const insertButton = controls.querySelector('.editor-block-insert');
  const menu = controls.querySelector('.editor-block-actions');
  const insertMenu = controls.querySelector('.editor-block-insert-menu');
  const root = editor.view.dom;
  let blockIndex = -1;

  const closeMenu = () => {
    menu.hidden = true;
    insertMenu.hidden = true;
    handle.setAttribute('aria-expanded', 'false');
    insertButton.setAttribute('aria-expanded', 'false');
  };
  const showBlock = (index) => {
    if (index < 0 || index >= editor.state.doc.childCount) return;
    const element = root.children[index];
    if (!element) return;
    blockIndex = index;
    const rect = element.getBoundingClientRect();
    const hostRect = host.getBoundingClientRect();
    controls.style.top = `${rect.top - hostRect.top + host.scrollTop}px`;
    controls.hidden = false;
    const node = editor.state.doc.child(index);
    insertButton.hidden = node.type.name !== 'paragraph' || node.content.size !== 0;
    controls.querySelector('[data-block-action="up"]').disabled = index === 0;
    controls.querySelector('[data-block-action="down"]').disabled = index === editor.state.doc.childCount - 1;
  };
  const selectedBlock = () => {
    const { $from } = editor.state.selection;
    return $from.index(0);
  };
  root.addEventListener('pointermove', (event) => {
    let element = event.target;
    while (element && element.parentElement !== root) element = element.parentElement;
    if (!element || !menu.hidden || !insertMenu.hidden) return;
    showBlock(Array.prototype.indexOf.call(root.children, element));
  });
  root.addEventListener('focusin', () => showBlock(selectedBlock()));
  editor.on('selectionUpdate', () => {
    if (editor.isFocused && menu.hidden && insertMenu.hidden) showBlock(selectedBlock());
  });
  editor.on('transaction', ({ transaction }) => {
    if (!transaction.docChanged) return;
    closeMenu();
    controls.hidden = true;
    blockIndex = -1;
    if (editor.isFocused) showBlock(selectedBlock());
  });
  host.addEventListener('pointerleave', () => {
    if (menu.hidden && insertMenu.hidden && !controls.contains(document.activeElement)) controls.hidden = true;
  });
  controls.addEventListener('mousedown', (event) => {
    if (event.target.closest('button')) event.preventDefault();
  });
  handle.addEventListener('click', () => {
    if (!menu.hidden) {
      closeMenu();
      return;
    }
    closeMenu();
    menu.hidden = false;
    handle.setAttribute('aria-expanded', 'true');
    menu.querySelector('button:not(:disabled)').focus();
  });
  insertButton.addEventListener('click', () => {
    if (!insertMenu.hidden) {
      closeMenu();
      return;
    }
    closeMenu();
    insertMenu.hidden = false;
    insertButton.setAttribute('aria-expanded', 'true');
    insertMenu.querySelector('button').focus();
  });
  controls.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      event.preventDefault();
      const activeButton = insertMenu.hidden ? handle : insertButton;
      closeMenu();
      activeButton.focus();
    }
  });
  controls.addEventListener('click', (event) => {
    const type = event.target.closest('[data-insert-block]')?.dataset.insertBlock;
    if (type && blockIndex >= 0 && blockIndex < editor.state.doc.childCount) {
      const node = editor.state.doc.child(blockIndex);
      if (node.type.name !== 'paragraph' || node.content.size !== 0) return;
      let pos = 0;
      for (let index = 0; index < blockIndex; index++) pos += editor.state.doc.child(index).nodeSize;
      if (['table', 'image', 'notification'].includes(type)) {
        editor.commands.setTextSelection(pos + 1);
        closeMenu();
        onInsert(type);
        return;
      }
      if (type === 'tableOfContents') {
        editor.chain().focus().deleteRange({ from: pos, to: pos + node.nodeSize })
          .insertContentAt(pos, { type: 'wikiTableOfContents' }).run();
        closeMenu();
        return;
      }
      const chain = editor.chain().focus().setTextSelection(pos + 1);
      switch (type) {
        case 'paragraph': chain.setParagraph().run(); break;
        case 'heading1': chain.setHeading({ level: 1 }).run(); break;
        case 'heading2': chain.setHeading({ level: 2 }).run(); break;
        case 'heading3': chain.setHeading({ level: 3 }).run(); break;
        case 'bulletList': chain.toggleBulletList().run(); break;
        case 'orderedList': chain.toggleOrderedList().run(); break;
        case 'blockquote': chain.toggleBlockquote().run(); break;
        case 'codeBlock': chain.setCodeBlock().run(); break;
        case 'horizontalRule': chain.setHorizontalRule().run(); break;
      }
      closeMenu();
      return;
    }
    const action = event.target.closest('[data-block-action]')?.dataset.blockAction;
    if (!action || blockIndex < 0 || blockIndex >= editor.state.doc.childCount) return;
    const doc = editor.state.doc;
    const node = doc.child(blockIndex);
    let pos = 0;
    for (let index = 0; index < blockIndex; index++) pos += doc.child(index).nodeSize;
    if (action === 'edit') {
      const selection = NodeSelection.isSelectable(node) && node.isAtom
        ? NodeSelection.create(doc, pos)
        : Selection.near(doc.resolve(pos + 1));
      editor.view.dispatch(editor.state.tr.setSelection(selection));
      editor.commands.focus();
      closeMenu();
      onEdit();
      return;
    }
    const otherIndex = blockIndex + (action === 'up' ? -1 : 1);
    if (otherIndex < 0 || otherIndex >= doc.childCount) return;
    const other = doc.child(otherIndex);
    const start = action === 'up' ? pos - other.nodeSize : pos;
    const nodes = action === 'up' ? [node, other] : [other, node];
    const newPos = action === 'up' ? start : start + other.nodeSize;
    const tr = editor.state.tr.replaceWith(start, start + node.nodeSize + other.nodeSize, Fragment.fromArray(nodes));
    const selection = NodeSelection.isSelectable(node) && node.isAtom
      ? NodeSelection.create(tr.doc, newPos)
      : Selection.near(tr.doc.resolve(newPos + 1));
    editor.view.dispatch(tr.setSelection(selection).scrollIntoView());
    editor.commands.focus();
    blockIndex = otherIndex;
    closeMenu();
    showBlock(blockIndex);
  });
  const dismiss = (event) => {
    if (!controls.contains(event.target)) closeMenu();
  };
  document.addEventListener('pointerdown', dismiss);
  editor.on('destroy', () => {
    document.removeEventListener('pointerdown', dismiss);
    controls.remove();
  });
}
