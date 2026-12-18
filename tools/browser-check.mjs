// Cross-browser UI check for the Testing Document (docs/3-Testing/TESTING.docx §7).
//
//   node tools/browser-check.mjs [baseUrl]
//
// Opens the main pages of every role in Google Chrome and Microsoft Edge at desktop
// (1366 px), tablet (768 px) and phone (375 px) widths and records:
//   - horizontal page overflow (the page must not scroll sideways),
//   - console errors and Content-Security-Policy violations,
//   - that the front-end behaviours in js/app.js and js/home.js work.
// Read-only: it signs in with the seed demo accounts and never submits a change.
// Writes docs/3-Testing/test-results/browser-check.md.

import puppeteer from 'puppeteer';
import { writeFileSync, mkdirSync, existsSync, mkdtempSync, rmSync } from 'node:fs';
import os from 'node:os';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const base = (process.argv[2] ?? 'http://localhost/HomeFix').replace(/\/$/, '');
const browsers = [
    ['Google Chrome', 'C:/Program Files/Google/Chrome/Application/chrome.exe'],
    ['Microsoft Edge', 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe'],
].filter(([, exe]) => existsSync(exe));
const widths = [['Desktop', 1366, 768], ['Tablet', 768, 1024], ['Phone', 375, 812]];

const roles = {
    guest: { pages: ['/', '/select-role', '/customer/login', '/customer/signup', '/technician/signup', '/admin/login'] },
    customer: { login: ['customer', 'sara.ahmed@example.com', 'Demo@1234'], pages: ['/customer/dashboard', '/customer/requests', '/customer/requests/new', '/customer/requests/9', '/notifications', '/profile'] },
    technician: { login: ['technician', 'ahmed.hassan@example.com', 'Demo@1234'], pages: ['/technician/dashboard', '/technician/requests', '/technician/offers', '/technician/jobs', '/technician/reviews'] },
    admin: { login: ['admin', 'admin@homefix.com', 'Admin@1234'], pages: ['/admin/dashboard', '/admin/technicians', '/admin/requests', '/admin/reviews', '/admin/categories', '/admin/menu', '/admin/audit-log'] },
};

// Behaviour checks: [name, role, page, function run in the page returning true/false].
const behaviours = [
    ['Landing search hides cards that do not match', 'guest', '/', async (page) => {
        await page.type('[data-service-search]', 'plumb');
        return page.evaluate(() => [...document.querySelectorAll('#servicesGrid .service-card[data-category]')].filter((c) => getComputedStyle(c).display !== 'none').length === 1);
    }],
    ['Phone menu button opens the landing navigation', 'guest', '/', async (page) => {
        await page.setViewport({ width: 375, height: 812 });
        await page.click('#mobileNavToggle');
        return page.evaluate(() => getComputedStyle(document.getElementById('siteNavMenu')).display !== 'none');
    }],
    ['Password show/hide button switches the field type', 'guest', '/customer/login', async (page) => {
        await page.click('[data-toggle-password]');
        return page.evaluate(() => document.querySelector('input[name=password]').type === 'text');
    }],
    ['Request history search filters the list', 'customer', '/customer/requests', async (page) => {
        await page.type('[data-filter-input]', 'zzzz-no-match');
        return page.evaluate(() => {
            const items = document.querySelectorAll(document.querySelector('[data-filter-input]').getAttribute('data-filter-input'));
            return items.length > 0 && [...items].every((i) => i.hidden || i.style.display === 'none');
        });
    }],
    ['Notification bell opens its dropdown', 'customer', '/customer/dashboard', async (page) => {
        await page.click('[data-notif-poll] [data-dropdown-toggle]');
        return page.evaluate(() => {
            const menu = document.querySelector('[data-notif-poll] .notif-dropdown');
            return menu !== null && getComputedStyle(menu).display !== 'none' && menu.getBoundingClientRect().height > 0;
        });
    }],
    ['Menu dropdown opens from the dynamic navigation', 'technician', '/technician/dashboard', async (page) => {
        const toggles = await page.$$('nav [data-dropdown] [data-dropdown-toggle]');
        if (toggles.length === 0) return false;
        await toggles[0].click();
        return page.evaluate(() => [...document.querySelectorAll('nav [data-dropdown]')].some((d) => d.classList.contains('open') || d.querySelector('[aria-expanded="true"]')));
    }],
    ['Negotiate button opens the offer panel', 'technician', '/technician/requests', async (page) => {
        const button = await page.$('[data-panel-toggle^="negotiate-"]');
        if (!button) return false;
        await button.click();
        return page.evaluate(() => [...document.querySelectorAll('[data-panel][id^="negotiate-"]')].some((p) => !p.hidden));
    }],
    ['Admin reason panel opens from the row button', 'admin', '/admin/requests', async (page) => {
        const button = await page.$('[data-panel-toggle]');
        if (!button) return false;
        await button.click();
        return page.evaluate(() => [...document.querySelectorAll('[data-panel]')].some((p) => !p.hidden));
    }],
];

async function signIn(page, [role, email, password]) {
    await page.goto(`${base}/${role}/login`, { waitUntil: 'networkidle0' });
    await page.type('input[name=email]', email);
    await page.type('input[name=password]', password);
    await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle0' }), page.click('button[type=submit]')]);
}

const layout = [];
const skipped = [];
process.on('unhandledRejection', () => {});
const behaviourRows = [];

for (const [browserName, exe] of browsers) {
    // A fresh profile, so a browser the user already has open does not block the launch.
    const profile = mkdtempSync(path.join(os.tmpdir(), 'hf-browser-'));
    let browser;
    let version;
    try {
        browser = await puppeteer.launch({ executablePath: exe, headless: true, userDataDir: profile, args: ['--no-sandbox', '--no-first-run'], protocolTimeout: 60000 });
        version = (await browser.version()).replace(/^HeadlessChrome\//, 'Chromium ');
        await (await browser.newPage()).close();
    } catch (e) {
        skipped.push(`${browserName}: could not be started headless on this machine (${String(e.message ?? e).split('\n')[0].slice(0, 120)})`);
        console.log(`SKIP ${browserName}: ${skipped.at(-1)}`);
        try { await browser?.close(); } catch { /* already gone */ }
        continue;
    }
    for (const [role, spec] of Object.entries(roles)) {
        const context = await browser.createBrowserContext();
        const page = await context.newPage();
        const problems = [];
        page.on('console', (msg) => { if (msg.type() === 'error') problems.push(msg.text()); });
        page.on('pageerror', (err) => problems.push(err.message));
        if (spec.login) await signIn(page, spec.login);

        for (const [label, width, height] of widths) {
            await page.setViewport({ width, height, isMobile: width < 768, hasTouch: width < 768 });
            let overflow = [];
            let errors = 0;
            for (const url of spec.pages) {
                problems.length = 0;
                const response = await page.goto(base + url, { waitUntil: 'networkidle0' });
                const scroll = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
                if (scroll > 1 || response.status() !== 200) overflow.push(`${url} (${response.status()}, +${scroll}px)`);
                errors += problems.length;
                if (problems.length) console.log(`  ${browserName} ${label} ${url}: ${problems.join(' | ')}`);
            }
            layout.push({ browser: browserName, version, role, label, width, pages: spec.pages.length, overflow, errors });
            console.log(`${overflow.length === 0 && errors === 0 ? 'ok  ' : 'FAIL'} ${browserName} ${role} ${label} ${width}px: ${spec.pages.length} pages, overflow ${overflow.length}, console errors ${errors}`);
        }
        await context.close();
    }

    for (const [name, role, url, check] of behaviours) {
        const context = await browser.createBrowserContext();
        const page = await context.newPage();
        await page.setViewport({ width: 1366, height: 768 });
        if (roles[role].login) await signIn(page, roles[role].login);
        await page.goto(base + url, { waitUntil: 'networkidle0' });
        let ok = false;
        try { ok = await check(page); } catch (e) { ok = false; }
        behaviourRows.push({ browser: browserName, name, ok });
        console.log(`${ok ? 'ok  ' : 'FAIL'} ${browserName}: ${name}`);
        await context.close();
    }
    await browser.close();
    rmSync(profile, { recursive: true, force: true });
}

const failed = layout.filter((r) => r.overflow.length || r.errors).length + behaviourRows.filter((r) => !r.ok).length;
let md = `# Browser and responsive check\n\nRun on ${new Date().toISOString().slice(0, 16).replace('T', ' ')} by \`tools/browser-check.mjs\` against ${base}.\n\n`;
md += `**${failed === 0 ? 'All checks passed' : failed + ' check(s) failed'}.**\n\n`;
if (skipped.length) md += 'Not run: ' + skipped.join('; ') + '. See the Testing Document for the manual check.\n\n';
md += '## Layout: no sideways scrolling, no console or CSP errors\n\n| Browser | Version | Role | Width | Pages | Pages with overflow | Console errors | Status |\n|---|---|---|---|---|---|---|---|\n';
for (const r of layout) {
    md += `| ${r.browser} | ${r.version} | ${r.role} | ${r.label} ${r.width} px | ${r.pages} | ${r.overflow.length ? r.overflow.join(', ') : 0} | ${r.errors} | ${r.overflow.length || r.errors ? '**Fail**' : 'Pass'} |\n`;
}
const ran = browsers.filter(([n]) => behaviourRows.some((r) => r.browser === n));
md += '\n## Front-end behaviour\n\n| Behaviour | ' + ran.map(([n]) => n).join(' | ') + ' |\n|---|' + ran.map(() => '---|').join('') + '\n';
for (const [name] of behaviours) {
    md += `| ${name} | ` + ran.map(([n]) => (behaviourRows.find((r) => r.browser === n && r.name === name)?.ok ? 'Pass' : '**Fail**')).join(' | ') + ' |\n';
}
mkdirSync(path.join(root, '..', 'documentation', '3-Testing', 'test-results'), { recursive: true });
writeFileSync(path.join(root, '..', 'documentation', '3-Testing', 'test-results', 'browser-check.md'), md);
console.log(failed === 0 ? 'All checks passed.' : `${failed} check(s) failed.`);
process.exit(failed === 0 ? 0 : 1);
