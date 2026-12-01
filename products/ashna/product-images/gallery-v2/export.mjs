// Render the eight 800×900 CSS frames as 1600×1800 WebP images.
// Requires playwright-core, @sparticuz/chromium, and ImageMagick's convert.
import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';
import { fileURLToPath, pathToFileURL } from 'node:url';
import path from 'node:path';
const require = createRequire(import.meta.url);
const chromium = require('@sparticuz/chromium').default;
const { chromium: playwright } = require('playwright-core');
const here = path.dirname(fileURLToPath(import.meta.url));
const names = ['01-otp','02-gateways','03-limits','04-failover','05-sso','06-appearance','07-panel','08-form'];
// SwiftShader can leave compositing artifacts on translucent elements; use software rendering.
const args = chromium.args.filter(x => !x.startsWith('--use-') && !x.startsWith('--in-process-gpu') && !x.startsWith('--enable-unsafe-swiftshader'));
const browser = await playwright.launch({ executablePath: process.env.CHROMIUM_PATH ?? await chromium.executablePath(), args: [...args,'--disable-gpu','--force-color-profile=srgb'], headless: true });
try {
  const only = process.argv[2];
  if (only && (!/^\d+$/.test(only) || +only < 1 || +only > names.length)) throw new Error("Frame number must be between 1 and 8");
  for (let i=0; i<names.length; i++) {
    if (only && i !== Number(only)-1) continue;
    const page = await browser.newPage({ viewport: { width: 800, height: 900 }, deviceScaleFactor: 2 });
    const failed=[]; page.on('requestfailed', r=>failed.push(r.url()));
    await page.goto(pathToFileURL(path.join(here,'index.html')).href, { waitUntil:'load' });
    await page.evaluate(n => {document.querySelectorAll('.slide').forEach((s,i)=>{if(i!==n)s.remove()}); document.body.style.padding='0'; document.body.style.gap='0'},i);
    await page.evaluate(()=>document.fonts.ready);
    const broken=await page.evaluate(()=>[...document.images].filter(x=>!x.complete||!x.naturalWidth).map(x=>x.src));
    if (failed.length || broken.length) throw new Error(JSON.stringify({failed,broken}));
    await page.waitForTimeout(200);
    const png=await page.screenshot({type:'png'});
    execFileSync('convert',['png:-','-strip','-quality','92','webp:'+path.join(here,names[i]+'.webp')],{input:png});
    console.log(names[i]+'.webp');
    await page.close();
  }
} finally { await browser.close(); }
