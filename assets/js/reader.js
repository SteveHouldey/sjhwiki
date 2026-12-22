const article = document.querySelector('[data-page-content]');
const toc = document.querySelector('[data-wiki-toc]');

if (article && toc) {
  const headings = [...article.querySelectorAll('h2, h3, h4')];

  headings.forEach((heading, index) => {
    if (!heading.id) {
      const source = heading.textContent.trim().toLowerCase();
      const slug = source
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '') || `section-${index + 1}`;
      heading.id = `${slug}-${index + 1}`;
    }

    const link = document.createElement('a');
    link.href = `#${heading.id}`;
    link.textContent = heading.textContent.trim();
    link.dataset.level = heading.tagName.slice(1);
    toc.append(link);
  });

  if (!headings.length) {
    toc.innerHTML = '<span class="text-body-secondary small">No sections on this page.</span>';
  }

  const links = [...toc.querySelectorAll('a')];
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
      const visible = entries
        .filter((entry) => entry.isIntersecting)
        .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top)[0];
      if (!visible) return;

      links.forEach((link) => {
        link.classList.toggle('active', link.hash === `#${visible.target.id}`);
      });
    }, {
      rootMargin: '-110px 0px -70% 0px',
      threshold: [0, 1],
    });
    headings.forEach((heading) => observer.observe(heading));
  }
}
