import {
  Document,
  HeadingLevel,
  Packer,
  Paragraph,
  TextRun,
} from 'docx';

const dropdown = document.querySelector('[data-page-download]');

if (dropdown) {
  const titleElement = document.querySelector('[data-page-title]');
  const contentElement = document.querySelector('[data-page-content]');
  const title = titleElement?.textContent.trim() || document.title || 'document';
  const filename = title
    .toLowerCase()
    .replace(/[^a-z0-9]+/gi, '-')
    .replace(/^-|-$/g, '') || 'document';

  const downloadBlob = (blob, extension) => {
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `${filename}.${extension}`;
    document.body.append(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);
  };

  const escapeHtml = (value) => value
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;');

  const escapeRtf = (value) => value
    .replaceAll('\\', '\\\\')
    .replaceAll('{', '\\{')
    .replaceAll('}', '\\}')
    .replace(/[^\x20-\x7E]/g, (character) => `\\u${character.codePointAt(0)}?`);

  const downloadPdf = () => {
    const iframe = document.createElement('iframe');
    iframe.hidden = true;
    document.body.append(iframe);
    const doc = iframe.contentWindow.document;
    doc.open();
    doc.write(`<!doctype html><html><head><title>${escapeHtml(title)}</title><style>
      @page { size: A4; margin: 20mm; }
      body { color: #212529; font-family: Arial, sans-serif; line-height: 1.5; }
      h1, h2, h3 { break-after: avoid; }
      img, table { max-width: 100%; }
      pre { white-space: pre-wrap; }
    </style></head><body><h1>${escapeHtml(title)}</h1>${contentElement?.innerHTML || ''}</body></html>`);
    doc.close();
    iframe.contentWindow.addEventListener('afterprint', () => iframe.remove(), { once: true });
    iframe.contentWindow.focus();
    iframe.contentWindow.print();
  };

  const downloadDocx = async () => {
    const paragraphs = [];
    paragraphs.push(new Paragraph({
      text: title,
      heading: HeadingLevel.TITLE,
    }));

    const nodes = contentElement ? [...contentElement.children] : [];
    for (const node of nodes) {
      const text = node.textContent.trim();
      if (!text) continue;

      const headingMatch = node.tagName.match(/^H([1-6])$/);
      if (headingMatch) {
        const headingLevels = [
          HeadingLevel.HEADING_1,
          HeadingLevel.HEADING_2,
          HeadingLevel.HEADING_3,
          HeadingLevel.HEADING_4,
          HeadingLevel.HEADING_5,
          HeadingLevel.HEADING_6,
        ];
        paragraphs.push(new Paragraph({
          text,
          heading: headingLevels[Number(headingMatch[1]) - 1],
        }));
      } else if (node.tagName === 'UL' || node.tagName === 'OL') {
        for (const item of node.querySelectorAll(':scope > li')) {
          paragraphs.push(new Paragraph({
            children: [new TextRun({ text: `• ${item.textContent.trim()}` })],
          }));
        }
      } else {
        paragraphs.push(new Paragraph({
          children: [new TextRun({ text })],
        }));
      }
    }

    const documentFile = new Document({
      sections: [{ properties: {}, children: paragraphs }],
    });
    const blob = await Packer.toBlob(documentFile);
    downloadBlob(blob, 'docx');
  };

  const downloadRtf = () => {
    const text = contentElement?.innerText.trim() || '';
    const rtf = `{\\rtf1\\ansi\\deff0\n{\\fonttbl{\\f0 Calibri;}}\n\\f0\\fs24\n\\b\\fs32 ${escapeRtf(title)}\\b0\\fs24\\par\n${escapeRtf(text).replaceAll('\n', '\\par\n')}\n}`;
    downloadBlob(new Blob([rtf], { type: 'application/rtf;charset=utf-8' }), 'rtf');
  };

  const downloadHtml = () => {
    const html = `<!doctype html><html><head><meta charset="utf-8"><title>${escapeHtml(title)}</title></head><body><h1>${escapeHtml(title)}</h1>${contentElement?.innerHTML || ''}</body></html>`;
    downloadBlob(new Blob([html], { type: 'text/html;charset=utf-8' }), 'html');
  };

  const downloadText = () => {
    const text = `${title}\n\n${contentElement?.innerText.trim() || ''}\n`;
    downloadBlob(new Blob([text], { type: 'text/plain;charset=utf-8' }), 'txt');
  };

  dropdown.addEventListener('click', (event) => {
    const format = event.target.closest('[data-download-format]')?.dataset.downloadFormat;
    if (!format) return;

    if (format === 'pdf') downloadPdf();
    if (format === 'docx') void downloadDocx();
    if (format === 'rtf') downloadRtf();
    if (format === 'html') downloadHtml();
    if (format === 'txt') downloadText();
  });
}
