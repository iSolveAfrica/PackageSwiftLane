const {chromium}=require('playwright');
const assert=require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({headless:true,...(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH}:{}),args:['--no-sandbox']});
 const page=await browser.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
 const base=process.env.CUSTOMER_FIXTURE_URL||'http://127.0.0.1:8125';
 for(const mode of ['desktop','mobile']){
  await page.setViewportSize(mode==='mobile'?{width:390,height:844}:{width:1440,height:1000});
  await page.goto(`${base}/populated-${mode}.html`);
  assert.equal(await page.locator('.cna-row:visible').count(),4);
  await page.locator('summary').click();assert.equal(await page.locator('.cna-row:visible').count(),7);
  assert.equal(await page.locator('script').count(),0,'Evidence text must be escaped');
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),true,'No horizontal overflow');
  assert.equal(await page.locator('.cna-row a').first().getAttribute('href'),'delivery_request.php?id=20');
  await page.goto(`${base}/empty-${mode}.html`);assert.equal(await page.getByText('No outstanding actions found in these sources.').count(),1);
  await page.goto(`${base}/error-${mode}.html`);assert.equal(await page.locator('[role=status]').count(),1);
  await page.goto(`${base}/denied-${mode}.html`);assert.equal(await page.locator('.customer-next-actions').count(),0);
 }
 assert.deepEqual(errors,[]);await browser.close();
 console.log('PASS: desktop/mobile, expand actions, safe rendering, empty/denied/error states and action links');
})().catch(e=>{console.error(e);process.exit(1);});
