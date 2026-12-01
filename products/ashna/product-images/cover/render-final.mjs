// رندر کاور بازسازی‌شده (final.html)  →  ashna-cover-final.jpg / .png  (۲۱۰۰×۱۰۴۰)
import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';
import { unlinkSync, statSync } from 'node:fs';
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
  await page.goto(pathToFileURL(path.join(here, 'final.html')).href, { waitUntil: 'load', timeout: 120000 });
  await page.evaluate(() => document.fonts.ready);
  await page.waitForTimeout(300);
  const broken = await page.evaluate(() => [...document.images].filter(i => !i.complete || !i.naturalWidth).map(i => i.src));
  if (broken.length) throw new Error('تصاویر لود نشدند: ' + broken.join(', '));
  const cover = page.locator('#cover');
  await cover.screenshot({ path: path.join(here, 'ashna-cover-final.jpg'), type: 'jpeg', quality: 80, scale: 'css' });
  // ImageMagick quantization keeps the PNG below the marketplace's 1 MB limit.
  const raw = path.join(here, '.cover-render-temp.png');
  const png = path.join(here, 'ashna-cover-final.png');
  try {
    await cover.screenshot({ path: raw, type: 'png', scale: 'css' });
    execFileSync('convert', [raw, '-strip', '-colors', '256', '-define', 'png:compression-level=9', png]);
    if (statSync(png).size > 1000000) throw new Error('PNG is larger than 1 MB');
  } finally { try { unlinkSync(raw); } catch {} }
  console.log('✔ ashna-cover-final.jpg / .png');
} finally { await browser.close(); }
