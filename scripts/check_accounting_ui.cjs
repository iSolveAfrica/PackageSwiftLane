/* Run only against a disposable local application database. */
'use strict';
const assert = require('node:assert/strict');
const { chromium } = require('playwright');
const base = process.env.SL_ACCOUNTING_TEST_URL;
const password = process.env.SL_ACCOUNTING_TEST_PASSWORD;
assert(base && password, 'Set SL_ACCOUNTING_TEST_URL and SL_ACCOUNTING_TEST_PASSWORD for a disposable local app.');
assert(['127.0.0.1', 'localhost'].includes(new URL(base).hostname), 'Accounting fixtures require a local test server.');
(async () => {
  const browser = await chromium.launch({ executablePath: process.env.CHROMIUM_PATH || '/usr/bin/chromium', headless: true, args: ['--no-sandbox'] });
  try {
    const context = await browser.newContext({ reducedMotion: 'reduce' });
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', e => errors.push(e.message));
    page.on('dialog', d => d.accept());
    const open = async route => {
      const response = await page.goto(new URL(route, base).href);
      assert.equal(response.status(), 200, route);
      assert(!/Fatal error|SQLSTATE|Warning:/.test(await page.locator('body').innerText()), route + ' runtime error');
    };
    await open('login.php');
    await page.locator('[name=username]').fill(process.env.SL_ACCOUNTING_TEST_USER || 'admin');
    await page.locator('[name=password]').fill(password);
    await Promise.all([page.waitForURL(url => !url.pathname.endsWith('/login.php')), page.locator('#login-form button[type=submit]').click()]);
    const submit = async (action, fields) => {
      const form = page.locator('form.ac-form').filter({ has: page.locator(`input[name=action][value="${action}"]`) }).first();
      await form.evaluate(f => { for (let p = f.parentElement; p; p = p.parentElement) if (p.tagName === 'DETAILS') p.open = true; });
      for (const [name, value] of Object.entries(fields)) {
        const input = form.locator(`[name="${name}"]`).last();
        if (await input.evaluate(el => el.tagName === 'SELECT')) await input.selectOption(String(value));
        else await input.fill(String(value));
      }
      await Promise.all([page.waitForNavigation(), form.locator('button[type=submit]').click()]);
      assert.equal(await page.locator('.ac-notice.error').count(), 0, await page.locator('.ac-notice.error').allTextContents());
      assert(await page.locator('.ac-notice[role=status]').count(), action + ' did not produce a success result');
    };
    const row = text => page.locator('.ac-table tbody tr').filter({ hasText: text }).first();
    const idFor = async text => (await row(text).locator('td').first().innerText()).trim();
    const key = String(Date.now());
    const today = new Date().toISOString().slice(0, 10);
    await open('accounting_accounts.php');
    await submit('account', { code: 'ui-' + key, name: 'UI bank ' + key, type: 'asset', detail_type: 'bank', bank_name: 'Ghana test bank' });
    const bank = await idFor('UI bank ' + key);
    const income = await idFor('Shipment revenue');
    const expense = await idFor('Operating expenses');
    await open('accounting_register.php');
    await submit('register', { bank, account: income, direction: 'receive', amount: '100.00', date: today, description: 'UI receipt ' + key });
    await open('accounting_banking.php');
    await submit('bank_add', { bank, date: today, reference: 'UI-deposit-' + key, description: 'UI deposit ' + key, amount: '100.00' });
    const bankLine = await idFor('UI-deposit-' + key);
    const ledgerLine = await idFor('UI receipt ' + key);
    await submit('bank_match', { id: bankLine, line: ledgerLine });
    await open('accounting_reconcile.php');
    await submit('statement', { bank, start: today, end: today, opening: '0', closing: '100' });
    const statement = await idFor('UI bank ' + key);
    await submit('reconcile', { id: statement });
    assert.match(await row('UI bank ' + key).innerText(), /completed/);
    await open('accounting_bills.php');
    await submit('document', { party: 'UI supplier ' + key, description: 'UI bill ' + key, date: today, due: today, amount: '25', currency: 'GHS', account: expense });
    const document = await idFor('UI bill ' + key);
    await submit('approve', { id: document });
    await submit('pay', { id: document, bank, amount: '10', date: today });
    assert.match(await row('UI bill ' + key).innerText(), /GH₵ 15\.00/);
    // A forged request without CSRF must fail without creating a transaction.
    const csrf = await context.request.post(new URL('accounting_banking.php', base).href, { form: { action: 'bank_add', request_key: 'a'.repeat(32), bank, date: today, reference: 'FORGED-' + key, description: 'forged', amount: '1' } });
    assert.match(await csrf.text(), /form expired/i);
    const pages = ['', '_banking', '_transactions', '_bills', '_checks', '_register', '_rules', '_journals', '_transfers', '_accounts', '_reconcile', '_budgets', '_reports', '_expenses', '_settings'];
    for (const width of [1440, 390]) {
      await page.setViewportSize({ width, height: 960 });
      for (const view of pages) {
        await open('accounting' + view + '.php');
        await page.locator('.ac-workspace').waitFor();
        assert(await page.locator('#sl-ai').count(), view + ' missing page AI');
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 2), view + ' overflows at ' + width);
      }
    }
    await open('accounting_reports.php?report=trial_balance');
    const download = await context.request.get(new URL('accounting_reports.php?report=trial_balance&export=1', base).href);
    assert.match(download.headers()['content-type'], /text\/csv/);
    assert.match(await download.text(), /Debit,Credit/);
    if (process.env.SL_ACCOUNTING_VIEWER_PASSWORD) {
      const viewer = await browser.newContext({ reducedMotion: 'reduce' });
      const vp = await viewer.newPage();
      await vp.goto(new URL('login.php', base).href);
      await vp.locator('[name=username]').fill(process.env.SL_ACCOUNTING_VIEWER_USER || 'accounting-view-test');
      await vp.locator('[name=password]').fill(process.env.SL_ACCOUNTING_VIEWER_PASSWORD);
      await Promise.all([vp.waitForURL(url => !url.pathname.endsWith('/login.php')), vp.locator('#login-form button[type=submit]').click()]);
      await vp.goto(new URL('accounting.php', base).href);
      await vp.locator('.ac-workspace').waitFor();
      assert.equal(await vp.locator('form.ac-form').count(), 0, 'Viewer saw a write form');
      const token = await vp.locator('meta[name=csrf-token]').getAttribute('content');
      const forbidden = await viewer.request.post(new URL('accounting.php', base).href, { form: { _csrf_token: token, action: 'register', request_key: 'b'.repeat(32), bank, account: income, direction: 'receive', amount: '1', date: today, description: 'forbidden viewer posting' } });
      assert.equal(forbidden.status(), 403, 'Viewer was allowed to post');
      await viewer.close();
    }
    const anonymous = await browser.newContext({ reducedMotion: 'reduce' });
    const denied = await anonymous.request.get(new URL('accounting_reports.php?export=1', base).href, { maxRedirects: 0 });
    assert([302,403].includes(denied.status()), 'Anonymous export was allowed');
    assert(!String(denied.headers()['content-type']).includes('text/csv'), 'Anonymous received a CSV');
    await anonymous.close();
    assert.deepEqual(errors, [], 'Browser errors');
    console.log('Accounting browser checks passed: posting, partial bill payment, bank import/match/reconciliation, CSRF, exports, login persistence and 30 desktop/mobile pages.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
