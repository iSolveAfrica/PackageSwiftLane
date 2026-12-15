/* npm-provided Playwright + Chromium. Tests telemetry behavior using isolated HTTP fixtures. */
const {chromium}=require('playwright');
const path=require('path');
const assert=require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({headless:true,...(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH}:{}),args:['--no-sandbox']});
 const page=await browser.newPage();
 let code=200,requests=0;
 const initial='<div class="dvx-body"><section data-workspace-region="kpi"><b>1</b></section><section data-workspace-region="form"><form><input value="draft"></form></section><section data-workspace-region="outer"><a data-dvx-range>24h</a><div data-workspace-region="chart">old chart</div></section></div>';
 const updated='<section data-workspace-region="kpi"><b>2</b></section><section data-workspace-region="form"><form><input value="discarded"></form></section><section data-workspace-region="outer"><a data-dvx-range>wrong range</a><div data-workspace-region="chart">new chart</div></section>';
 await page.route('https://workspace.test/**',async route=>{
  if(route.request().url().includes('ajax/')){requests++;await route.fulfill({status:code,contentType:'application/json',body:JSON.stringify({success:code===200,html:updated,at:new Date().toISOString()})});}
  else await route.fulfill({contentType:'text/html',body:initial});
 });
 await page.goto('https://workspace.test/dev_overview.php?range=7d');
 await page.addScriptTag({path:path.resolve(__dirname,'../../dataJs/sl/dev_workspace.js')});
 await page.locator('input').fill('unsaved value');
 await page.locator('[data-workspace-refresh]').click();
 await page.waitForFunction(()=>document.querySelector('[data-workspace-status]').textContent.startsWith('Live'));
 assert.equal(await page.locator('[data-workspace-region=kpi]').innerText(),'2');
 assert.equal(await page.locator('input').inputValue(),'unsaved value');
 assert.equal(await page.locator('[data-dvx-range]').innerText(),'24h');
 assert.equal(await page.locator('[data-workspace-region=chart]').innerText(),'new chart');
 await page.locator('[data-workspace-pause]').click();
 assert.equal(await page.locator('[data-workspace-pause]').getAttribute('aria-pressed'),'true');
 code=503;
 await page.locator('[data-workspace-refresh]').click();
 await page.waitForFunction(()=>document.querySelector('[data-workspace-status]').textContent.startsWith('Stale'));
 assert.equal(await page.locator('[data-workspace-region=kpi]').innerText(),'2');
 code=423;
 await page.locator('[data-workspace-refresh]').click();
 await page.waitForFunction(()=>document.querySelector('[data-workspace-status]').textContent.includes('locked'));
 const before=requests;
 await page.locator('[data-workspace-refresh]').click();
 assert.equal(requests,before,'Locked console must stop fetching');
 await browser.close();
 console.log('PASS: snapshots update metrics/charts, preserve forms/ranges, pause, retain stale values, stop on locked session');
})().catch(e=>{console.error(e);process.exit(1);});
