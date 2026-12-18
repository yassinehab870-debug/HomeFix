// Exports the Phase 2 documents to Word and PDF.
//
//   node tools/export-docs.mjs
//
// Needs pandoc (https://pandoc.org). Set PANDOC to its path when it is not on PATH:
//   $env:PANDOC = 'C:\path\to\pandoc.exe'; node tools/export-docs.mjs
//
// .docx: pandoc straight from the Markdown. A small Lua filter keeps the <br> line breaks
//        used inside table cells.
// .pdf:  pandoc renders a standalone HTML page (images embedded), then headless Chrome
//        prints it to A4 with page numbers. No LaTeX needed.
// Output: docs/<NAME>.docx and docs/<NAME>.pdf next to each source file.

import { execFileSync } from 'node:child_process';
import { writeFileSync, mkdtempSync, rmSync, statSync, existsSync } from 'node:fs';
import { fileURLToPath, pathToFileURL } from 'node:url';
import os from 'node:os';
import path from 'node:path';
import puppeteer from 'puppeteer';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const docs = path.join(root, '..', 'documentation');
const pandoc = process.env.PANDOC || 'pandoc';
const chrome = 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const documents = [
    ['SRS_v2', 'HomeFix — Software Requirements Specification v2.0'],
    ['SDD', 'HomeFix — Software Design Document'],
    ['TESTING', 'HomeFix — Testing Document', true], // landscape: 9-column test-case tables
    ['FINAL_REPORT', 'HomeFix — Final Report'],
];

const work = mkdtempSync(path.join(os.tmpdir(), 'hf-export-'));
const filter = path.join(work, 'br.lua');
writeFileSync(filter, `
function RawInline(el)
  if el.format:match('html') and el.text:match('^<br%s*/?>$') then
    return pandoc.LineBreak()
  end
end
`);
const css = path.join(work, 'print.css');
writeFileSync(css, `
body { font-family: "Segoe UI", Arial, sans-serif; font-size: 10.5pt; line-height: 1.45; color: #172B45; max-width: none; margin: 0; }
h1 { color: #123B65; font-size: 20pt; border-bottom: 2px solid #123B65; padding-bottom: 4px; }
h2 { color: #123B65; font-size: 15pt; margin-top: 22pt; page-break-after: avoid; }
h3 { color: #123B65; font-size: 12.5pt; page-break-after: avoid; }
h4 { font-size: 11pt; page-break-after: avoid; }
table { border-collapse: collapse; width: 100%; margin: 8pt 0; font-size: 9pt; page-break-inside: auto; }
tr { page-break-inside: avoid; }
th, td { border: 1px solid #C9D6E3; padding: 4px 6px; vertical-align: top; text-align: left; overflow-wrap: anywhere; }
th { background: #EFF4F9; }
th:first-child, td:first-child, th:last-child, td:last-child { overflow-wrap: normal; }
img { max-width: 100%; height: auto; page-break-inside: avoid; }
code { font-family: Consolas, monospace; font-size: 9pt; background: #F4F8FC; padding: 0 2px; }
pre { background: #F4F8FC; padding: 6px 8px; white-space: pre-wrap; font-size: 9pt; }
blockquote { border-left: 4px solid #F59E0B; margin: 8pt 0; padding: 2pt 10pt; background: #FFFBEB; }
a { color: #2563EB; text-decoration: none; }
`);

const run = (args) => execFileSync(pandoc, args, { cwd: docs, stdio: ['ignore', 'ignore', 'inherit'] });
const size = (file) => `${(statSync(file).size / 1024 / 1024).toFixed(1)} MB`;

try {
    execFileSync(pandoc, ['--version'], { stdio: 'ignore' });
} catch {
    console.error('pandoc was not found. Install it and set PANDOC to pandoc.exe (see the comment at the top of this file).');
    process.exit(2);
}

const browser = await puppeteer.launch({ executablePath: existsSync(chrome) ? chrome : undefined, headless: true, args: ['--no-sandbox'] });
try {
    for (const [name, title, landscape = false] of documents) {
        const source = `${name}.md`;
        const docx = path.join(docs, `${name}.docx`);
        run([source, '-f', 'gfm', '-t', 'docx', '--lua-filter', filter, '--resource-path', docs, '-M', `title=${title}`, '-o', docx]);

        const html = path.join(work, `${name}.html`);
        run([source, '-f', 'gfm', '-t', 'html5', '--standalone', '--embed-resources', '--lua-filter', filter,
            '--resource-path', docs, '--css', css, '-M', `pagetitle=${title}`, '-o', html]);
        const page = await browser.newPage();
        await page.goto(pathToFileURL(html).href, { waitUntil: 'load', timeout: 120000 });
        const pdf = path.join(docs, `${name}.pdf`);
        await page.pdf({
            path: pdf,
            format: 'A4',
            landscape,
            printBackground: true,
            margin: { top: '18mm', bottom: '18mm', left: '15mm', right: '15mm' },
            displayHeaderFooter: true,
            headerTemplate: `<div style="font-size:8px;width:100%;padding:0 15mm;color:#8E9FAD;">${title}</div>`,
            footerTemplate: '<div style="font-size:8px;width:100%;text-align:center;color:#8E9FAD;">Page <span class="pageNumber"></span> of <span class="totalPages"></span></div>',
        });
        await page.close();
        console.log(`${name}: ${size(docx)} .docx, ${size(pdf)} .pdf`);
    }
} finally {
    await browser.close();
    rmSync(work, { recursive: true, force: true });
}
