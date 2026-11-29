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
