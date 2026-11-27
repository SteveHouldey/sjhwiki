import CodeBlockLowlight from '@tiptap/extension-code-block-lowlight';

export function createCodeBlock(lowlight) {
  const languages = lowlight.listLanguages().filter((language) => language !== 'plaintext').sort();
  return CodeBlockLowlight.extend({
    addNodeView() {
      return ({ node, editor, getPos }) => {
        const dom = document.createElement('div');
        dom.className = 'editor-code-block';
        const header = document.createElement('div');
        header.className = 'editor-code-block-header';
        header.contentEditable = 'false';
        const select = document.createElement('select');
        select.setAttribute('aria-label', 'Code language');
        select.add(new Option('Plain text', 'plaintext'));
        languages.forEach((language) => select.add(new Option(language, language)));
        header.append(select);
        const pre = document.createElement('pre');
        const contentDOM = document.createElement('code');
        pre.append(contentDOM);
        dom.append(header, pre);
        let current = node;
        const render = () => {
          const language = current.attrs.language || 'plaintext';
          if (![...select.options].some((option) => option.value === language)) {
            select.add(new Option(language, language));
          }
          select.value = language;
          contentDOM.className = `language-${language}`;
        };
        select.addEventListener('change', () => {
          const pos = getPos();
          if (pos === undefined) return;
          editor.view.dispatch(editor.state.tr.setNodeMarkup(pos, undefined, {
            ...current.attrs, language: select.value,
          }));
        });
        render();
        return {
          dom,
          contentDOM,
          update(updatedNode) {
            if (updatedNode.type !== current.type) return false;
            current = updatedNode;
            render();
            return true;
          },
          stopEvent(event) { return header.contains(event.target); },
          ignoreMutation(mutation) { return header.contains(mutation.target); },
        };
      };
    },
  }).configure({ lowlight, defaultLanguage: 'plaintext' });
}
