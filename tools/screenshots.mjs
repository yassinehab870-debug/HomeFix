// Captures a screenshot of every real page for the SDD (docs/screenshots/).
//
// Usage (Apache + MySQL running, seed data installed):
//   node tools/screenshots.mjs [baseUrl]
// Needs the puppeteer package that @mermaid-js/mermaid-cli installs into node_modules,
// and a local Chrome (path below or CHROME_PATH). Signs in with the seed demo accounts
// from database/seed.sql; it only opens pages (GET) and never submits a change.

import puppeteer from 'puppeteer';
import { mkdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import path from 'node:path';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const outDir = path.join(root, '..', 'documentation', 'screenshots');
const base = (process.argv[2] ?? 'http://localhost/HomeFix').replace(/\/$/, '');
const chrome = process.env.CHROME_PATH ?? 'C:/Program Files/Google/Chrome/Application/chrome.exe';

const DESKTOP = { width: 1366, height: 768 };
const MOBILE = { width: 375, height: 812, isMobile: true, hasTouch: true, deviceScaleFactor: 2 };

// [file name, path, viewport]
const pages = {
    guest: [
        ['01-landing', '/'],
        ['02-select-role', '/select-role'],
        ['03-customer-login', '/customer/login'],
        ['04-customer-signup', '/customer/signup'],
        ['05-technician-login', '/technician/login'],
        ['06-technician-signup', '/technician/signup'],
        ['07-admin-login', '/admin/login'],
        ['08-error-404', '/no-such-page'],
        ['09-landing-mobile', '/', MOBILE],
    ],
    customer: [
        ['10-customer-dashboard', '/customer/dashboard'],
        ['11-customer-requests', '/customer/requests'],
        ['12-customer-request-new', '/customer/requests/new'],
        ['13-customer-request-pending', '/customer/requests/6'],
        ['14-customer-request-edit', '/customer/requests/6/edit'],
        ['15-customer-request-accepted', '/customer/requests/9'],
        ['16-customer-request-completed-review', '/customer/requests/12'],
        ['17-customer-notifications', '/notifications'],
        ['18-customer-profile', '/profile'],
        ['19-customer-dashboard-mobile', '/customer/dashboard', MOBILE],
    ],
    customerWithOffers: [
        ['20-customer-compare-offers', '/customer/requests/1'],
        ['21-customer-compare-offers-by-rating', '/customer/requests/1?sort=rating'],
    ],
    technician: [
        ['30-technician-dashboard', '/technician/dashboard'],
        ['31-technician-feed', '/technician/requests'],
        ['32-technician-other-specialties', '/technician/requests/other'],
        ['33-technician-offers', '/technician/offers'],
        ['34-technician-jobs', '/technician/jobs'],
        ['35-technician-reviews', '/technician/reviews'],
        ['36-technician-profile', '/profile'],
        ['37-technician-feed-mobile', '/technician/requests', MOBILE],
    ],
    unverified: [
        ['38-technician-unverified-dashboard', '/technician/dashboard'],
    ],
    admin: [
        ['40-admin-dashboard', '/admin/dashboard'],
        ['41-admin-technicians', '/admin/technicians'],
        ['42-admin-customers', '/admin/customers'],
        ['43-admin-admins', '/admin/admins'],
        ['44-admin-admins-new', '/admin/admins/new'],
        ['45-admin-requests', '/admin/requests'],
        ['46-admin-reviews', '/admin/reviews'],
        ['47-admin-categories', '/admin/categories'],
        ['48-admin-menu-manager', '/admin/menu'],
        ['49-admin-audit-log', '/admin/audit-log'],
        ['50-admin-notifications', '/notifications'],
        ['51-admin-dashboard-mobile', '/admin/dashboard', MOBILE],
    ],
};

// Seed demo accounts (database/seed.sql).
const accounts = {
    customer: ['customer', 'sara.ahmed@example.com', 'Demo@1234'],
    customerWithOffers: ['customer', 'omar.youssef@example.com', 'Demo@1234'],
    technician: ['technician', 'ahmed.hassan@example.com', 'Demo@1234'],
    unverified: ['technician', 'karim.adel@example.com', 'Demo@1234'],
    admin: ['admin', 'admin@homefix.com', 'Admin@1234'],
};

mkdirSync(outDir, { recursive: true });
const browser = await puppeteer.launch({ executablePath: chrome, headless: true, args: ['--no-sandbox'] });
let failures = 0;

for (const [group, list] of Object.entries(pages)) {
    const context = await browser.createBrowserContext();
    const page = await context.newPage();
    await page.setViewport(DESKTOP);

    if (accounts[group]) {
        const [role, email, password] = accounts[group];
        await page.goto(`${base}/${role}/login`, { waitUntil: 'networkidle0' });
        await page.type('input[name=email]', email);
        await page.type('input[name=password]', password);
        await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle0' }), page.click('button[type=submit]')]);
        if (page.url().endsWith('/login')) {
            console.error(`FAIL sign-in for ${group} (${email})`);
            failures++;
            await context.close();
            continue;
        }
    }

    for (const [name, url, viewport = DESKTOP] of list) {
        await page.setViewport(viewport);
        const response = await page.goto(base + url, { waitUntil: 'networkidle0' });
        const status = response?.status() ?? 0;
        const expected = name.includes('404') ? 404 : 200;
        await page.screenshot({ path: path.join(outDir, `${name}.png`), fullPage: true });
        const ok = status === expected;
        if (!ok) failures++;
        console.log(`${ok ? 'ok  ' : 'FAIL'} ${status} ${name} ${url}`);
    }
    await context.close();
}

await browser.close();
console.log(failures === 0 ? 'All screenshots captured.' : `${failures} problem(s).`);
process.exit(failures === 0 ? 0 : 1);
