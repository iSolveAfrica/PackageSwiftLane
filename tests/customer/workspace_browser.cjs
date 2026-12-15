const {chromium}=require('playwright');
const assert=require('node:assert/strict');
(async()=>{const browser=await chromium.launch({headless:true,...(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH}:{}),args:['--no-sandbox']});const page=await browser.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));const base=process.env.CUSTOMER_FIXTURE_URL||'http://127.0.0.1:8125';
for(const width of [1440,390]){
 await page.setViewportSize({width,height:900});
 for(const who of ['client','staff']){
 await page.goto(`${base}/workspace-${who}-populated.html`);assert.equal(await page.locator('h1').innerText(),'Account details');
 assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true);
 await page.locator('summary').first().click();assert.equal(await page.locator('[name=email]').first().inputValue(),'ada@example.test');
 assert.equal(await page.locator('a[href="delivery_request.php?location=1"]').count(),who==='client'?1:0);
 assert.equal(await page.getByRole('heading',{name:'Customer groups',exact:true}).count(),who==='staff'?1:0);
 if(who==='staff'){
  await page.locator('#cw-import-preview').evaluate(form=>form.dispatchEvent(new CustomEvent('sl:done',{detail:{success:true,source_key:'test-key',preview:[{customer_id:10,name:'Example <script>',email:'fixture@example.test'}]}})));
  assert.equal(await page.locator('#cw-import-apply').isVisible(),true);assert.equal(await page.locator('[name=source_key]').inputValue(),'test-key');
  assert.equal(await page.locator('[data-cw-preview] script').count(),0);
  await page.locator('#cw-import-preview').evaluate(form=>form.dispatchEvent(new Event('change',{bubbles:true})));assert.equal(await page.locator('#cw-import-apply').isVisible(),false);
 }
 await page.goto(`${base}/workspace-${who}-missing.html`);assert.equal(await page.getByText('Account extensions are not available',{exact:false}).count(),1);assert.equal(await page.locator('form').count(),0);
 }
}
assert.deepEqual(errors,[]);await browser.close();console.log('PASS: customer/staff workspace layouts, contact fields, address links, group visibility, safe import preview and missing migration state');})().catch(e=>{console.error(e);process.exit(1);});
