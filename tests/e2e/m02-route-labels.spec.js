const {test,expect}=require('@playwright/test');
const {login,provision}=require('./helpers');

const email=process.env.M02_E2E_EMAIL||'m02-labels@example.test';
const password=process.env.M02_E2E_PASSWORD||'WorkflowPassword2026!';
const browserErrors=new WeakMap();

test.beforeAll(()=>{
 if(!process.env.M02_E2E_EMAIL)provision([[email,'data_admin']]);
});

test.beforeEach(async({page})=>{
 const errors=[];browserErrors.set(page,errors);
 page.on('pageerror',error=>errors.push(error.message));
 await login(page,email,password);
 await expect(page).not.toHaveURL(/\/login$/);
});

test.afterEach(async({page},testInfo)=>{
 await page.screenshot({path:testInfo.outputPath('screen.png'),fullPage:true});
 expect(browserErrors.get(page)).toEqual([]);
});

async function checkRoutes(page,url){
 await page.goto(url);
 const route=page.locator('[data-plan-route]');
 const snapshot=()=>route.locator('option').evaluateAll(options=>options.map(o=>({value:o.value,label:o.textContent,origin:o.dataset.origin,originZone:o.dataset.originZone,destinationZone:o.dataset.destinationZone})));
 const before=await snapshot();
 const first=before.find(o=>o.value&&o.origin);
 const second=before.find(o=>o.value&&o.origin!==first.origin);
 expect(first).toBeTruthy();expect(second).toBeTruthy();
 const gate=page.locator('[data-plan-gate]');
 for(const item of [first,second,first]){
  await route.selectOption(item.value);
  await expect(page.locator('small[data-origin-zone]')).toHaveText(item.originZone);
  await expect(page.locator('small[data-destination-zone],span[data-destination-zone]')).toHaveText(item.destinationZone);
  expect(await snapshot()).toEqual(before);
  const options=await gate.locator('option[data-airport]').evaluateAll(options=>options.map(o=>({airport:o.dataset.airport,disabled:o.disabled,hidden:o.hidden})));
  expect(options.some(o=>o.airport===item.origin&&!o.disabled&&!o.hidden)).toBe(true);
  expect(options.every(o=>o.airport===item.origin?!o.disabled&&!o.hidden:o.disabled&&o.hidden)).toBe(true);
  const available=gate.locator('option[data-airport]:not([disabled])').first();
  await gate.selectOption(await available.elementHandle());
 }
 await route.selectOption(second.value);
 const selected=await gate.locator('option:checked').getAttribute('data-airport');
 expect(selected===null||selected===second.origin).toBe(true);
 return {route,first};
}

test('Recurring plan keeps route names, timezone labels and gate filtering',async({page})=>{
 await checkRoutes(page,'/workspace/planning/plans/new');
});

test('Manual flight form keeps route names, timezone labels and gate filtering',async({page})=>{
 await checkRoutes(page,'/workspace/planning/flights/new');
});

test('Recurring plan saves and reopens with correct route and gate',async({page})=>{
 const {route,first}=await checkRoutes(page,'/workspace/planning/plans/new');
 await route.selectOption(first.value);
 const gate=page.locator('[data-plan-gate]');
 const gateOption=gate.locator('option[data-airport]:not([disabled])').first();
 await gate.selectOption(await gateOption.elementHandle());
 const gateValue=await gate.inputValue();
 const date=new Date(Date.now()+240*86400000).toISOString().slice(0,10);
 const code='LABELS-'+Date.now();
 for(const [field,value] of Object.entries({code,number:'AS98990',from_date:date,to_date:date,local_departure:'10:00',duration_minutes:'120',sale_price:'1500000'}))await page.locator(`[name=${field}]`).fill(value);
 const aircraft=page.locator('[name=aircraft_id]');
 await aircraft.selectOption(await aircraft.locator('option[value]:not([value=""])').first().getAttribute('value'));
 for(const box of await page.locator('[name="weekdays[]"]').all())await box.check();
 await page.getByRole('button',{name:'Lưu kế hoạch',exact:true}).click();
 await expect(page).toHaveURL(/\/workspace\/planning\/plans\/\d+$/);
 const detailURL=page.url();
 await expect(page.locator('main')).toContainText(code);
 await page.goto(detailURL+'/edit');
 await expect(page.locator('[data-plan-route]')).toHaveValue(first.value);
 await expect(page.locator('[data-plan-route] option:checked')).toHaveText(first.label);
 await expect(page.locator('[data-plan-gate]')).toHaveValue(gateValue);
 await expect(page.locator('small[data-origin-zone]')).toHaveText(first.originZone);
});
