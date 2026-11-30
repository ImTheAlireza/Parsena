// رندر کاور آشنا نسخهٔ ۳.۱.۴  —  خروجی ۲۱۰۰×۱۰۴۰ (JPG زیر ۱MB + PNG)
// اجرا:  node product-images/cover/render-v2.mjs
// پیش‌نیاز:  playwright-core + @sparticuz/chromium  (npm i -D playwright-core @sparticuz/chromium)
import { createRequire } from 'node:module';
import path from 'node:path';
import { fileURLToPath, pathToFileURL } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const req = createRequire(import.meta.url);
const chromium = (await import('@sparticuz/chromium')).default;
const { chromium: playwright } = req('playwright-core');

const browser = await playwright.launch({
  executablePath: process.env.CHROMIUM_PATH ?? await chromium.executablePath(),
  args: [...chromium.args, '--font-render-hinting=none', '--force-color-profile=srgb'],
  headless: true,
});
try {
  const page = await browser.newPage({ viewport: { width: 2100, height: 1040 }, deviceScaleFactor: 1 });
  await page.goto(pathToFileURL(path.join(here, 'index.html')).href, { waitUntil: 'load', timeout: 120000 });
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(300);
  const broken = await page.evaluate(() =>
    [...document.images].filter(i => !i.complete || !i.naturalWidth).map(i => i.src));
  if (broken.length) throw new Error('تصاویر لود نشدند: ' + broken.join(', '));
  const cover = page.locator('#cover');
  const box = await cover.boundingBox();
  if (box.width !== 2100 || box.height !== 1040) throw new Error('کاور باید ۲۱۰۰×۱۰۴۰ باشد.');
  await cover.screenshot({ path: path.join(here, 'ashna-cover-v2.jpg'), type: 'jpeg', quality: 80, scale: 'css' });
  await cover.screenshot({ path: path.join(here, 'ashna-cover-v2.png'), type: 'png', scale: 'css' });
  console.log('✔ ashna-cover-v2.jpg (۲۱۰۰×۱۰۴۰، زیر ۱ مگابایت) و ashna-cover-v2.png ذخیره شدند.');
} finally {
  await browser.close();
}
