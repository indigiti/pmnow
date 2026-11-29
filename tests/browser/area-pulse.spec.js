import { test, expect } from '@playwright/test';

test('Area Pulse illustrates reported news, supports keyboard-friendly area selection', async ({page}) => {
  const errors=[];
  page.on('pageerror',error=>errors.push(error.message));
  await page.goto('/area-map');
  await expect(page.getByRole('heading',{name:/your city,/i})).toBeVisible();
  await expect(page.locator('[data-area-map] [data-map-area]')).toHaveCount(12);
  await expect(page.locator('.map-disclaimer')).toContainText('not GPS navigation or live road congestion');
  await page.locator('[data-area-map] [data-map-area="baner"]').click();
  await expect(page.locator('[data-area-row="baner"]')).toHaveClass(/is-selected/);
  await expect(page.locator('[data-area-map-selection]')).toContainText('Baner');
  const link=page.locator('[data-area-row="baner"] .area-directory-info a').first();
  await expect(link).toHaveAttribute('href',/\/area\/baner/);
  expect(errors).toEqual([]);
});

test('Nearest area suggestion requires explicit consent and manual save', async ({page,context}) => {
  await context.grantPermissions(['geolocation']);
  await context.setGeolocation({latitude:18.559,longitude:73.7898,accuracy:120});
  await page.goto('/profile');
  await expect(page.locator('[data-find-area]')).toBeVisible();
  await page.locator('[data-find-area]').click();
  await expect(page.locator('[data-geo-status]')).toContainText('Suggested Baner');
  await expect(page.locator('input[name="areas"][value="Baner"]')).toBeChecked();
  await page.locator('[data-preferences] button[type="submit"]').click();
  await expect(page.locator('[data-preference-status]')).toHaveText('Saved');
});


test('Street map loads only on request and preserves geographic news selection', async ({page})=>{
  let requested=0;
  await page.route('https://tile.openstreetmap.org/**',route=>{
    requested++;
    return route.fulfill({status:200,contentType:'image/svg+xml',body:'<svg xmlns="http://www.w3.org/2000/svg" width="256" height="256"><rect width="256" height="256" fill="#e2e8f0"/></svg>'});
  });
  await page.goto('/area-map');
  expect(requested).toBe(0);
  await page.locator('[data-load-street-map]').click();
  await expect(page.locator('[data-area-map]')).toHaveClass(/has-street-map/);
  expect(requested).toBeGreaterThan(0);
  await expect(page.locator('[data-map-attribution]')).toBeVisible();
  await page.locator('[data-area-map] [data-map-area="baner"]').click();
  await expect(page.locator('[data-area-row="baner"]')).toHaveClass(/is-selected/);
  await page.locator('[data-load-street-map]').click();
  await expect(page.locator('[data-area-map]')).not.toHaveClass(/has-street-map/);
});

test('My Pune reader can enable and reset reading recommendations',async({page})=>{
  await page.goto('/profile');
  const learning=page.locator('[name="behavioral_personalization"]');
  await expect(learning).not.toBeChecked();
  await learning.check();
  await page.locator('[data-preferences] button[type="submit"]').click();
  await expect(page.locator('[data-preference-status]')).toHaveText('Saved');
  await page.reload();
  await expect(learning).toBeChecked();
  await page.locator('[data-reset-reading]').click();
  await expect(page.locator('[data-preference-status]')).toHaveText('Reading recommendations reset');
  await learning.uncheck();
  await page.locator('[data-preferences] button[type="submit"]').click();
  await expect(page.locator('[data-preference-status]')).toHaveText('Saved');
});
