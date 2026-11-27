import Image from '@tiptap/extension-image';

export const ResizableImage = Image.extend({
  addNodeView() {
    return ({ node, editor, getPos }) => {
      const container = document.createElement('div');
      container.className = 'editor-image';
      container.contentEditable = 'false';
      const wrapper = document.createElement('div');
      wrapper.className = 'editor-image-wrapper';
      const image = document.createElement('img');
      image.draggable = false;
      const handle = document.createElement('button');
      handle.type = 'button';
      handle.className = 'editor-image-resize';
      handle.setAttribute('aria-label', 'Resize image with left and right arrow keys');
      handle.title = 'Drag to resize image';
      wrapper.append(image, handle);
      container.append(wrapper);
      let current = node;
      let drag = null;

      const render = () => {
        for (const name of ['src', 'alt', 'title']) {
          if (current.attrs[name] == null) image.removeAttribute(name);
          else image.setAttribute(name, current.attrs[name]);
        }
        image.style.width = current.attrs.width ? `${current.attrs.width}px` : '';
      };
      const limitWidth = (width) => {
        const available = container.clientWidth;
        if (!available) return null;
        return Math.max(Math.min(32, available), Math.min(available, Math.round(width)));
      };
      const commit = (width) => {
        const pos = getPos();
        if (width === null || pos === undefined) return;
        editor.chain().setNodeSelection(pos).updateAttributes('image', { width, height: null }).run();
      };
      const endDrag = () => {
        drag = null;
        document.removeEventListener('pointermove', move);
        document.removeEventListener('pointerup', finish);
        document.removeEventListener('pointercancel', cancel);
        window.removeEventListener('blur', cancel);
      };
      const move = (event) => {
        if (!drag || drag.pointerId !== event.pointerId) return;
        const width = limitWidth(drag.width + event.clientX - drag.startX);
        if (width !== null) image.style.width = `${width}px`;
      };
      const finish = (event) => {
        if (!drag || drag.pointerId !== event.pointerId) return;
        const width = limitWidth(drag.width + event.clientX - drag.startX);
        endDrag();
        commit(width);
      };
      const cancel = (event) => {
        if (!drag || (event.type === 'pointercancel' && drag.pointerId !== event.pointerId)) return;
        endDrag();
        render();
      };
      handle.addEventListener('pointerdown', (event) => {
        if (event.button !== 0) return;
        const width = image.getBoundingClientRect().width;
        if (!width || !container.clientWidth) return;
        event.preventDefault();
        event.stopPropagation();
        drag = { pointerId: event.pointerId, startX: event.clientX, width };
        document.addEventListener('pointermove', move);
        document.addEventListener('pointerup', finish);
        document.addEventListener('pointercancel', cancel);
        window.addEventListener('blur', cancel);
      });
      handle.addEventListener('keydown', (event) => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        event.stopPropagation();
        const step = event.shiftKey ? 50 : 10;
        const change = event.key === 'ArrowRight' ? step : -step;
        commit(limitWidth(image.getBoundingClientRect().width + change));
      });
      render();
      return {
        dom: container,
        update(updatedNode) {
          if (updatedNode.type !== current.type) return false;
          current = updatedNode;
          render();
          return true;
        },
        selectNode() { container.classList.add('ProseMirror-selectednode'); },
        deselectNode() { container.classList.remove('ProseMirror-selectednode'); },
        stopEvent(event) { return handle.contains(event.target); },
        ignoreMutation() { return true; },
        destroy() { endDrag(); },
      };
    };
  },
});
