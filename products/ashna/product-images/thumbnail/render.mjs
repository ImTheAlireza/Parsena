// Render the editable icon at the required 320×320 size.
// Requires playwright-core, @sparticuz/chromium and ImageMagick.
import { createRequire } from 'node:module';
import { execFileSync } from 'node:child_process';
import { fileURLToPath, pathToFileURL } from 'node:url';
import path from 'node:path';
const require = createRequire(import.meta.url);
const chromium = require('@sparticuz/chromium').default;
const { chromium: playwright } = require('playwright-core');
const here = path.dirname(fileURLToPath(import.meta.url));
const args = chromium.args.filter(x => !x.startsWith('--use-') && !x.startsWith('--in-process-gpu') && !x.startsWith('--enable-unsafe-swiftshader'));
const browser = await playwright.launch({ executablePath: process.env.CHROMIUM_PATH ?? await chromium.executablePath(), args: [...args,'--disable-gpu','--force-color-profile=srgb'], headless:true });
try {
  const page = await browser.newPage({ viewport:{width:320,height:320}, deviceScaleFactor:1 });
  const failed=[]; page.on('requestfailed', r=>failed.push(r.url()));
  await page.goto(pathToFileURL(path.resolve(here,'..','ashna-icon-320.html')).href,{waitUntil:'load'});
  if(failed.length) throw new Error('Assets failed to load: '+failed.join(', '));
  const png=await page.locator('#icon').screenshot({type:'png'});
  const target=path.resolve(here,'..','ashna-icon-320');
  execFileSync('convert',['png:-','-strip','-type','TrueColor','PNG24:'+target+'.png'],{input:png});
  execFileSync('convert',['png:-','-strip','-quality','94',target+'.jpg'],{input:png});
  console.log('Rendered ashna-icon-320.png and ashna-icon-320.jpg');
} finally {await browser.close();}
