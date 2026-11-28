// Read-only page checks; login only changes the local session/login audit.
const { chromium } = require('@playwright/test');
const fs = require('node:fs');
const assert = require('node:assert/strict');

(async () => {
  const env = Object.fromEntries(fs.readFileSync('backend/.env', 'utf8')
    .split(/\r?\n/).filter(line => line.includes('=') && !line.startsWith('#'))
    .map(line => { const i = line.indexOf('='); return [line.slice(0, i), line.slice(i + 1).replace(/^["']|["']$/g, '')]; }));
  const browser = await chromium.launch({
    executablePath: process.env.CHROMIUM_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe',
    headless: true,
  });
  try {
    const page = await browser.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('response', response => {
      if (response.status() >= 500) errors.push(response.status() + ' ' + response.url());
    });
    const base = process.env.LOCAL_BASE_URL || 'http://localhost:8000';
    const results = [];
    async function measure(url) {
      for (let visit = 1; visit <= 3; visit++) {
        const response = await page.goto(base + url, { waitUntil: 'load', timeout: 90000 });
        assert.equal(response.status(), 200, url);
        assert.equal(new URL(page.url()).pathname, new URL(base + url).pathname, 'Unexpected redirect: ' + url);
        const brokenImages = await page.locator('img').evaluateAll(images => images
          .filter(img => img.loading !== 'lazy' && (!img.complete || img.naturalWidth === 0))
          .map(img => img.getAttribute('src')));
        assert.deepEqual(brokenImages, [], 'Broken images: ' + url);
        const timing = await page.evaluate(() => {
          const n = performance.getEntriesByType('navigation')[0];
          return { ttfbMs: Math.round(n.responseStart - n.startTime), loadMs: Math.round(n.loadEventEnd - n.startTime) };
        });
        results.push({ url, visit, status: response.status(), ...timing });
      }
    }
    await measure('/login');
    await measure('/');
    await page.goto(base + '/login', { waitUntil: 'load' });
    const token = await page.locator('input[name=_token]').inputValue();
    const login = await page.request.post(base + '/login', {
      form: { _token: token, email: process.env.LOCAL_TEST_EMAIL || 'demo.admin@airline.test', password: env.LOCAL_DEMO_PASSWORD },
      maxRedirects: 0,
    });
    assert.equal(login.status(), 302);
    assert(!login.headers().location.endsWith('/login'), 'Login failed');
    for (const url of ['/staff', '/workspace/catalog?flow=airports',
      '/workspace/catalog/airports/HAN', '/workspace/planning', '/workspace/operations/flights']) {
      await measure(url);
    }
    assert.deepEqual(errors, [], 'Browser errors');
    const report = { at: new Date().toISOString(), base, results, errors };
    fs.mkdirSync('backend/storage/app/private/performance', { recursive: true });
    fs.writeFileSync('backend/storage/app/private/performance/local-fast-browser.json', JSON.stringify(report, null, 2));
    console.table(results);
  } finally {
    await browser.close();
  }
})().catch(error => { console.error(error.message); process.exitCode = 1; });
