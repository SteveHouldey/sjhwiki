const navbar = document.querySelector('[data-wiki-navbar]');

if (navbar) {
  const updateNavbar = () => {
    if (navbar.dataset.navbarStatic === 'true') {
      navbar.style.backgroundColor = 'var(--bs-primary)';
      navbar.classList.add('bg-primary');
      return;
    }

    const useBlue = window.scrollY > 0;

    navbar.style.backgroundColor = useBlue ? 'var(--bs-primary)' : 'transparent';
    navbar.classList.toggle('bg-primary', useBlue);
  };

  window.addEventListener('scroll', updateNavbar, { passive: true });
  updateNavbar();
}

const updateWikiFolders = (details) => {
  const closed = details.querySelector(':scope > summary .wiki-folder-closed');
  const open = details.querySelector(':scope > summary .wiki-folder-open');

  if (closed) {
    closed.classList.toggle('d-none', details.open);
  }
  if (open) {
    open.classList.toggle('d-none', !details.open);
  }
};

document.querySelectorAll('details.wiki-tree-branch').forEach((details) => {
  updateWikiFolders(details);
  details.addEventListener('toggle', () => updateWikiFolders(details));
});

document.querySelectorAll('details.wiki-workspace-item').forEach((details) => {
  updateWikiFolders(details);
  details.addEventListener('toggle', () => updateWikiFolders(details));
});

const bindSidebarHoverRows = (root = document) => {
  root.querySelectorAll('.sidebar-row-actions').forEach((actions) => {
    actions.classList.add('opacity-0');
    actions.style.visibility = '';
  });
  root.querySelectorAll('[data-sidebar-hover-row]').forEach((row) => {
    if (row.dataset.sidebarHoverBound === 'true') return;
    row.dataset.sidebarHoverBound = 'true';
    row.addEventListener('mouseenter', () => {
      row.querySelectorAll('.sidebar-row-actions').forEach((actions) => {
        actions.classList.remove('opacity-0');
        actions.classList.add('opacity-100');
      });
    });
    row.addEventListener('mouseleave', () => {
      row.querySelectorAll('.sidebar-row-actions').forEach((actions) => {
        actions.classList.remove('opacity-100');
        actions.classList.add('opacity-0');
      });
    });
  });
};

bindSidebarHoverRows();

if (window.MutationObserver) {
  new MutationObserver(() => bindSidebarHoverRows()).observe(document.body, {
    childList: true,
    subtree: true,
  });
}

const workspaceModalElement = document.querySelector('#workspaceActionModal');
const workspaceForm = document.querySelector('#workspace-action-form');

if (workspaceModalElement && workspaceForm && window.bootstrap) {
  const workspaceModal = window.bootstrap.Modal.getOrCreateInstance(workspaceModalElement);
  const titleElement = workspaceModalElement.querySelector('.modal-title');
  const nameField = workspaceModalElement.querySelector('[data-workspace-name-field]');
  const titleField = workspaceModalElement.querySelector('[data-workspace-title-field]');
  const nameInput = workspaceModalElement.querySelector('#workspace-action-name');
  const pageTitleInput = workspaceModalElement.querySelector('#workspace-action-title');
  const pathInput = workspaceModalElement.querySelector('#workspace-action-path');
  const folderInput = workspaceModalElement.querySelector('#workspace-action-folder');
  const pathLabel = workspaceModalElement.querySelector('[data-workspace-path-label]');
  const pathPrefix = workspaceModalElement.querySelector('[data-workspace-path-prefix]');
  const submit = workspaceModalElement.querySelector('[data-workspace-submit]');
  const errorElement = workspaceModalElement.querySelector('[data-workspace-error]');

  workspaceForm.addEventListener('submit', (event) => {
    const activeName = nameField.hidden ? null : nameInput;
    const activeTitle = titleField.hidden ? null : pageTitleInput;
    const activePath = titleField.hidden ? null : pathInput;
    const fields = [activeName, activeTitle, activePath].filter(Boolean);

    fields.forEach((field) => field.classList.remove('is-invalid'));
    const invalid = fields.find((field) => field.required && !field.value.trim());
    if (invalid) {
      event.preventDefault();
      invalid.classList.add('is-invalid');
      errorElement.classList.remove('d-none');
      invalid.focus();
    } else {
      errorElement.classList.add('d-none');
    }
  });

  document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-sidebar-action]');
    if (!button) return;
    event.preventDefault();
      [nameInput, pageTitleInput, pathInput].forEach((field) => field.classList.remove('is-invalid'));
      errorElement.classList.add('d-none');
      const action = button.dataset.sidebarAction;
      const isPage = action === 'page';
      const isRenamePage = action === 'rename-page';
      const isRenameFolder = action === 'rename-folder';
      const isFolder = action === 'folder';

      nameField.hidden = isPage || isRenamePage;
      titleField.hidden = !(isPage || isRenamePage);
      nameInput.required = isFolder || isRenameFolder;
      pageTitleInput.required = isPage || isRenamePage;
      pathInput.required = isPage;
      pathPrefix.classList.toggle('d-none', !isPage || !button.dataset.path);
      if (isPage && button.dataset.path) {
        pathPrefix.textContent = `${button.dataset.path}/`;
        pathLabel.textContent = 'Page slug';
        pathInput.placeholder = 'how-to';
      } else if (isPage) {
        pathLabel.textContent = 'Page path';
        pathInput.placeholder = 'guides/getting-started';
      }

      let actionUrl = button.dataset.actionUrl;
      if (isFolder && button.dataset.parent) {
        actionUrl += `?parent=${encodeURIComponent(button.dataset.parent)}`;
      }
      folderInput.disabled = !isPage || !button.dataset.path;
      folderInput.value = isPage ? button.dataset.path || '' : '';
      workspaceForm.action = actionUrl;
      workspaceForm.method = isPage ? 'get' : 'post';
      nameInput.value = isRenameFolder ? button.dataset.name || '' : '';
      pageTitleInput.value = isRenamePage ? button.dataset.name || '' : '';
      pathInput.value = '';

      if (isPage) {
        titleElement.textContent = 'Add page';
        submit.textContent = 'Continue';
      } else if (isFolder) {
        titleElement.textContent = 'Add subgroup';
        submit.textContent = 'Create';
      } else if (isRenameFolder) {
        titleElement.textContent = 'Rename folder';
        submit.textContent = 'Rename';
      } else {
        titleElement.textContent = 'Rename page';
        submit.textContent = 'Rename';
      }

      workspaceModal.show();
  });
}

document.querySelectorAll('[data-wiki-resizable]').forEach((layout) => {
  const sidebar = layout.querySelector('[data-wiki-sidebar]');
  const resizer = layout.querySelector('[data-wiki-resizer]');
  const content = layout.querySelector('[data-wiki-content]');

  if (!sidebar || !resizer || !content || window.innerWidth < 992) return;

  const storageKey = 'sjhwiki-wiki-sidebar-width';
  const savedWidth = Number(localStorage.getItem(storageKey));
  if (savedWidth >= 15 && savedWidth <= 30) {
    sidebar.style.width = `${savedWidth}%`;
    sidebar.style.flexBasis = `${savedWidth}%`;
  }

  const setWidth = (percentage) => {
    const width = Math.min(30, Math.max(15, percentage));
    sidebar.style.width = `${width}%`;
    sidebar.style.flexBasis = `${width}%`;
  };

  resizer.addEventListener('pointerdown', (event) => {
    event.preventDefault();
    resizer.setPointerCapture(event.pointerId);
    document.body.classList.add('user-select-none');
  });

  resizer.addEventListener('pointermove', (event) => {
    if (!resizer.hasPointerCapture(event.pointerId)) return;
    const rect = layout.getBoundingClientRect();
    setWidth(((event.clientX - rect.left) / rect.width) * 100);
  });

  resizer.addEventListener('pointerup', (event) => {
    if (resizer.hasPointerCapture(event.pointerId)) {
      resizer.releasePointerCapture(event.pointerId);
    }
    document.body.classList.remove('user-select-none');
    const width = (sidebar.getBoundingClientRect().width / layout.getBoundingClientRect().width) * 100;
    localStorage.setItem(storageKey, String(width));
  });

  resizer.addEventListener('keydown', (event) => {
    if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
    event.preventDefault();
    const width = (sidebar.getBoundingClientRect().width / layout.getBoundingClientRect().width) * 100;
    const next = width + (event.key === 'ArrowRight' ? 1 : -1);
    setWidth(next);
    localStorage.setItem(storageKey, String(Math.min(30, Math.max(15, next))));
  });
});
