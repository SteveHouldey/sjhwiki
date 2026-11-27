import assert from 'node:assert/strict';
import { test } from 'node:test';
import { JSDOM } from 'jsdom';

test('adding a page carries the selected group in the GET form and resets it for the root', async () => {
  const dom = new JSDOM(`<!doctype html><body>
    <button data-sidebar-action="page" data-action-url="/wikis/1/pages/add" data-path="guides/setup"></button>
    <button data-sidebar-action="page" data-action-url="/wikis/1/pages/add"></button>
    <div id="workspaceActionModal">
      <h2 class="modal-title"></h2>
      <form id="workspace-action-form">
        <input id="workspace-action-folder" type="hidden" name="folder" disabled>
        <div data-workspace-name-field><input id="workspace-action-name" name="name"></div>
        <div data-workspace-title-field><input id="workspace-action-title" name="title">
          <label data-workspace-path-label></label><span data-workspace-path-prefix></span>
          <input id="workspace-action-path" name="path"></div>
        <div data-workspace-error class="d-none"></div>
        <button data-workspace-submit></button>
      </form>
    </div></body>`, { url: 'https://wiki.example/' });
  globalThis.window = dom.window;
  globalThis.document = dom.window.document;
  globalThis.MutationObserver = dom.window.MutationObserver;
  dom.window.bootstrap = { Modal: { getOrCreateInstance: () => ({ show() {} }) } };
  await import('../../assets/js/wiki.js');

  const [group, root] = document.querySelectorAll('[data-sidebar-action]');
  const form = document.querySelector('#workspace-action-form');
  group.click();
  document.querySelector('#workspace-action-title').value = 'Introduction';
  document.querySelector('#workspace-action-path').value = 'intro';
  let data = new dom.window.FormData(form);
  assert.equal(form.method, 'get');
  assert.equal(data.get('folder'), 'guides/setup');
  assert.equal(data.get('path'), 'intro');
  assert.equal(document.querySelector('[data-workspace-path-prefix]').textContent, 'guides/setup/');

  root.click();
  data = new dom.window.FormData(form);
  assert.equal(data.has('folder'), false);
  assert.equal(document.querySelector('[data-workspace-path-prefix]').classList.contains('d-none'), true);
  dom.window.close();
});
