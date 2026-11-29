import { test, expect } from '@playwright/test';
test('city programme routes load on both browser projects',async({page})=>{
  const errors=[];page.on('pageerror',err=>errors.push(err.message));
  for(const [path,title] of [['/progress','Pune Progress'],['/ask-pune','Ask Pune'],['/city-life','Pune Life'],['/principles','Editorial principles'],['/latest','Discover Pune, today.']]){
    const res=await page.goto(path);
    expect(res.status()).toBe(200);
    await expect(page.locator('#main-content h1').first()).toContainText(title);
    const width=await page.evaluate(()=>({w:document.documentElement.scrollWidth,v:document.documentElement.clientWidth}));
    expect(width.w).toBeLessThanOrEqual(width.v+1);
  }
  expect(errors).toEqual([]);
});
test('private tips are not public search results',async({page})=>{
  await page.goto('/ask-pune');
  const csrf=await page.locator('meta[name="csrf-token"]').getAttribute('content');
  const title='Private browser smoke tip';
  const res=await page.request.post('/api/v1/city/submissions',{headers:{'X-CSRF-Token':csrf},data:{title,body:'This is a private automated test tip for editorial review.'}});
  expect(res.status()).toBe(201);
  await page.goto('/ask-pune?q='+encodeURIComponent(title));
  await expect(page.locator('#main-content h2').filter({hasText:title})).toHaveCount(0);
  const geo=await page.request.get('/api/v1/city/geo');
  expect((await geo.json()).data.type).toBe('FeatureCollection');
  const rss=await page.request.get('/progress.xml');
  expect(await rss.text()).toContain('<rss version="2.0">');
});
