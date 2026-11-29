import { test, expect } from '@playwright/test';

test('premium reader navigation exposes all primary destinations on mobile', async ({ page }) => {
  await page.setViewportSize({width:390,height:844});
  await page.goto('/');
  const nav=page.getByRole('navigation',{name:'Primary'});
  await expect(nav).toBeVisible();
  for (const label of ['Home','Explore','Watch','Utility','Alerts','My Pune']) {
    await expect(nav.getByText(label,{exact:true})).toBeVisible();
  }
  await nav.getByRole('link',{name:/Utility/}).click();
  await expect(page).toHaveURL(/\/utility$/);
  await expect(nav.getByRole('link',{name:/Utility/})).toHaveAttribute('aria-current','page');
});

test('reader has keyboard skip navigation and respects reduced motion', async ({ page }) => {
  await page.emulateMedia({reducedMotion:'reduce'});
  await page.goto('/');
  const skip=page.getByRole('link',{name:'Skip to main content'});
  await expect(skip).toBeAttached();
  await skip.focus();
  await expect(skip).toBeVisible();
  await expect(page.locator('#main-content')).toHaveAttribute('tabindex','-1');
  const reduced=await page.locator('html').evaluate(el=>getComputedStyle(el).scrollBehavior);
  expect(reduced).toBe('auto');
});

test('desktop navigation includes utility and area discovery', async ({ page }) => {
  await page.setViewportSize({width:1440,height:900});
  await page.goto('/');
  const nav=page.getByRole('navigation',{name:'Desktop navigation'});
  await expect(nav.getByText('Pune Utility')).toBeVisible();
  await expect(nav.getByText('Area Pulse')).toBeVisible();
});

test('utility page retains mobile navigation and active state', async ({ page }) => {
  await page.setViewportSize({width:375,height:812});
  await page.goto('/utility');
  const nav=page.getByRole('navigation',{name:'Primary'});
  await expect(nav.getByRole('link',{name:/Utility/})).toHaveAttribute('aria-current','page');
  await expect(page.locator('.utility-hero h1')).toHaveText('City status');
  const width=await page.evaluate(()=>({viewport:document.documentElement.clientWidth,content:document.documentElement.scrollWidth}));
  expect(width.content).toBeLessThanOrEqual(width.viewport+1);
});


test('Watch uses the full desktop shell, navigation rails and editorial story grid', async ({ page }) => {
  await page.setViewportSize({width:1600,height:1000});
  const errors=[];
  page.on('pageerror',error=>errors.push(error.message));
  await page.goto('/watch');
  await expect(page.locator('.desktop-rail')).toBeVisible();
  await expect(page.locator('.desktop-context')).toBeVisible();
  await expect(page.getByRole('navigation',{name:'Desktop navigation'}).getByRole('link',{name:/Watch/})).toHaveAttribute('aria-current','page');
  await expect(page.locator('.watch-intro h1')).toHaveText('Watch Pune');
  const heroMedia=page.locator('.reel-media').first();
  await expect(heroMedia).toBeVisible();
  const mediaTag=await heroMedia.evaluate(el=>el.tagName);
  if(mediaTag==='IMG') await expect.poll(()=>heroMedia.evaluate(img=>img.complete&&img.naturalWidth>0)).toBeTruthy();
  if(mediaTag==='VIDEO') await expect(heroMedia).toHaveAttribute('controls','');
  const metrics=await page.evaluate(()=>{
    const shell=document.querySelector('.watch-layout .app-shell');
    const header=document.querySelector('.watch-top');
    const reels=document.querySelector('.reels');
    const reel=document.querySelector('.reel');
    return {
      shellWidth:shell?.getBoundingClientRect().width||0,
      headerWidth:header?.getBoundingClientRect().width||0,
      reelHeight:reel?.getBoundingClientRect().height||0,
      viewportHeight:window.innerHeight,
      reelsDisplay:reels?getComputedStyle(reels).display:'',
      scrollWidth:document.documentElement.scrollWidth,
      clientWidth:document.documentElement.clientWidth
    };
  });
  expect(metrics.reelsDisplay).toBe('grid');
  expect(metrics.shellWidth).toBeGreaterThan(700);
  expect(Math.abs(metrics.headerWidth-metrics.shellWidth)).toBeLessThanOrEqual(2);
  expect(metrics.reelHeight).toBeLessThan(metrics.viewportHeight);
  expect(metrics.scrollWidth).toBeLessThanOrEqual(metrics.clientWidth+1);
  expect(errors).toEqual([]);
});

test('Watch uses a tablet card layout without hiding the mobile navigation', async ({ page }) => {
  await page.setViewportSize({width:800,height:900});
  await page.goto('/watch');
  await expect(page.locator('.desktop-rail')).toBeHidden();
  await expect(page.locator('.desktop-context')).toBeHidden();
  await expect(page.locator('.watch-intro h1')).toBeVisible();
  await expect(page.locator('.watch-nav')).toBeVisible();
  const metrics=await page.evaluate(()=>({
    display:getComputedStyle(document.querySelector('.reels')).display,
    overflow:getComputedStyle(document.querySelector('.reels')).overflowY,
    scrollWidth:document.documentElement.scrollWidth,
    clientWidth:document.documentElement.clientWidth
  }));
  expect(metrics.display).toBe('grid');
  expect(metrics.overflow).toBe('visible');
  expect(metrics.scrollWidth).toBeLessThanOrEqual(metrics.clientWidth+1);
});

test('Watch keeps the immersive phone feed and does not fake video playback', async ({ page }) => {
  await page.setViewportSize({width:390,height:844});
  await page.goto('/watch');
  await expect(page.locator('.watch-intro')).toBeHidden();
  await expect(page.locator('.watch-nav')).toBeVisible();
  const reel=page.locator('.reel').first();
  await expect(reel).toBeVisible();
  const metrics=await page.evaluate(()=>({
    scrollSnap:getComputedStyle(document.querySelector('.reels')).scrollSnapType,
    reelHeight:document.querySelector('.reel').getBoundingClientRect().height,
    viewportHeight:window.innerHeight,
    scrollWidth:document.documentElement.scrollWidth,
    clientWidth:document.documentElement.clientWidth
  }));
  expect(metrics.scrollSnap).toContain('y');
  expect(Math.abs(metrics.reelHeight-metrics.viewportHeight)).toBeLessThanOrEqual(2);
  expect(metrics.scrollWidth).toBeLessThanOrEqual(metrics.clientWidth+1);
  const reelBox=await reel.boundingBox();
  await reel.click({position:{x:reelBox.width/2,y:reelBox.height/2}});
  await expect(reel).not.toHaveClass(/paused/);
  await expect(page.locator('#toast')).not.toContainText(/Playing|Paused/);
  const bookmark=reel.locator('[data-bookmark]');
  const wasSaved=await bookmark.evaluate(el=>el.classList.contains('on'));
  await bookmark.click();
  if(wasSaved) await expect(bookmark).not.toHaveClass(/on/);
  else await expect(bookmark).toHaveClass(/on/);
});
