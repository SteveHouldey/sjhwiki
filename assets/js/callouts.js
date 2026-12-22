import { Node, mergeAttributes } from '@tiptap/core';
import { TextSelection } from '@tiptap/pm/state';

export const alertStyles = Object.freeze({
  primary: { label: 'Primary', icon: 'info-circle-fill' },
  secondary: { label: 'Secondary', icon: 'question-circle-fill' },
  success: { label: 'Success', icon: 'check-circle-fill' },
  danger: { label: 'Danger', icon: 'exclamation-octagon-fill' },
  warning: { label: 'Warning', icon: 'exclamation-triangle-fill' },
  info: { label: 'Information', icon: 'info-circle-fill' },
  light: { label: 'Light', icon: 'lightbulb-fill' },
  dark: { label: 'Dark', icon: 'moon-stars-fill' },
});

export const WikiTableOfContents = Node.create({
  name: 'wikiTableOfContents',
  group: 'block',
  atom: true,
  draggable: true,
  selectable: true,

  parseHTML() {
    return [{ tag: 'div.wiki-toc' }];
  },

  renderHTML({ HTMLAttributes }) {
    return [
      'div',
      mergeAttributes(HTMLAttributes, { class: 'wiki-toc', 'aria-label': 'Table of contents' }),
      ['p', {}, ['strong', {}, 'Contents']],
    ];
  },

  addNodeView() {
    return ({ editor }) => {
      const dom = document.createElement('div');
      dom.className = 'wiki-toc';
      dom.contentEditable = 'false';
      dom.setAttribute('aria-label', 'Table of contents');
      const render = () => {
        const headings = [];
        editor.state.doc.descendants((node) => {
          if (node.type.name === 'heading') {
            headings.push({ level: node.attrs.level, text: node.textContent.trim() || 'Untitled section' });
          }
        });
        dom.replaceChildren();
        const title = document.createElement('strong');
        title.textContent = 'Contents';
        dom.append(title);
        if (!headings.length) {
          const empty = document.createElement('p');
          empty.className = 'wiki-toc-empty mb-0';
          empty.textContent = 'Add headings to populate this table of contents.';
          dom.append(empty);
          return;
        }
        const list = document.createElement('ol');
        headings.forEach((heading) => {
          const item = document.createElement('li');
          item.className = `wiki-toc-level-${heading.level}`;
          item.textContent = heading.text;
          list.append(item);
        });
        dom.append(list);
      };
      render();
      editor.on('transaction', render);
      return {
        dom,
        update: () => true,
        destroy: () => editor.off('transaction', render),
      };
    };
  },

  addCommands() {
    return {
      insertWikiTableOfContents: () => ({ commands }) => commands.insertContent({ type: this.name }),
    };
  },
});

function parseAlertStyle(element) {
  const variant = [...element.classList].find((name) =>
    name.startsWith('alert-') && alertStyles[name.slice(6)]);
  return variant ? variant.slice(6) : 'info';
}

export const WikiAlert = Node.create({
  name: 'wikiAlert',
  group: 'block',
  content: 'block+',
  defining: true,
  isolating: true,

  addAttributes() {
    return {
      variant: {
        default: 'info',
        parseHTML: parseAlertStyle,
        renderHTML: (attributes) => ({
          'data-wiki-alert': alertStyles[attributes.variant] ? attributes.variant : 'info',
        }),
      },
    };
  },

  parseHTML() {
    return [{ tag: 'div.wiki-alert' }, { tag: 'div[data-wiki-alert]' }];
  },

  renderHTML({ node, HTMLAttributes }) {
    const variant = alertStyles[node.attrs.variant] ? node.attrs.variant : 'info';
    return [
      'div',
      mergeAttributes(HTMLAttributes, {
        class: `alert alert-${variant} wiki-alert d-flex align-items-start`,
        role: 'alert',
        'data-wiki-alert': variant,
      }),
      ['i', { class: `bi bi-${alertStyles[variant].icon} flex-shrink-0 me-2`, 'aria-hidden': 'true' }],
      ['div', { class: 'wiki-alert-content flex-grow-1' }, 0],
    ];
  },

  addNodeView() {
    return ({ node, editor }) => {
      const dom = document.createElement('div');
      const icon = document.createElement('i');
      icon.setAttribute('aria-hidden', 'true');
      const contentDOM = document.createElement('div');
      contentDOM.className = 'wiki-alert-content flex-grow-1';
      const update = (currentNode) => {
        if (currentNode.type !== node.type) return false;
        const variant = alertStyles[currentNode.attrs.variant] ? currentNode.attrs.variant : 'info';
        dom.className = `alert alert-${variant} wiki-alert d-flex align-items-start`;
        dom.setAttribute('role', 'alert');
        icon.className = `bi bi-${alertStyles[variant].icon} flex-shrink-0 me-2`;
        node = currentNode;
        return true;
      };
      update(node);
      dom.append(icon, contentDOM);
      return {
        dom,
        contentDOM,
        update,
        stopEvent: (event) => Boolean(event.target.closest?.('.editor-block-controls')),
      };
    };
  },

  addCommands() {
    return {
      insertWikiAlert: (attributes = { variant: 'info' }, text = 'Notification text.') => ({ commands }) => {
        const variant = alertStyles[attributes.variant] ? attributes.variant : 'info';
        return commands.insertContent({
          type: this.name,
          attrs: { variant },
          content: [{ type: 'paragraph', content: text ? [{ type: 'text', text }] : [] }],
        });
      },
    };
  },
});

export function findWikiAlert(editor) {
  const { selection } = editor.state;
  if (selection.node?.type.name === 'wikiAlert') {
    return { node: selection.node, position: selection.from };
  }
  const { $from } = selection;
  for (let depth = $from.depth; depth > 0; depth--) {
    if ($from.node(depth).type.name === 'wikiAlert') {
      return { node: $from.node(depth), position: $from.before(depth) };
    }
  }
  return null;
}

export function updateWikiAlert(editor, variant, text) {
  const alert = findWikiAlert(editor);
  if (!alert) return false;
  const paragraph = editor.schema.nodes.paragraph.create(
    null,
    text.trim() ? editor.schema.text(text.trim()) : undefined,
  );
  const attributes = { ...alert.node.attrs, variant };
  const transaction = editor.state.tr
    .replaceWith(alert.position + 1, alert.position + alert.node.nodeSize - 1, paragraph)
    .setNodeMarkup(alert.position, undefined, attributes);
  transaction.setSelection(TextSelection.near(transaction.doc.resolve(alert.position + 1)));
  editor.view.dispatch(transaction);
  return true;
}
