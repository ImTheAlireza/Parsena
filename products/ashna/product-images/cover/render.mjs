// Render the approved cover at 2100×1040 (marketplace) and 4200×2080 (high quality).
// Requires Node dependencies in product-images/package.json and ImageMagick's convert.
import {createRequire} from 'node:module';
import {execFileSync} from 'node:child_process';
import {fileURLToPath, pathToFileURL} from 'node:url';
import {mkdirSync,statSync,unlinkSync} from 'node:fs';
import path from 'node:path';
const require=createRequire(import.meta.url);
const chromium=require('@sparticuz/chromium').default;
const {chromium:playwright}=require('playwright-core');
const here=path.dirname(fileURLToPath(import.meta.url));
const out=process.env.ASHNA_OUTPUT_DIR ? path.resolve(process.env.ASHNA_OUTPUT_DIR) : here;
mkdirSync(out,{recursive:true});
const browser=await playwright.launch({executablePath:process.env.CHROMIUM_PATH??await chromium.executablePath(),args:[...chromium.args,'--force-color-profile=srgb'],headless:true});
try {
  for(const scale of [1,2]) {
    const page=await browser.newPage({viewport:{width:2100,height:1040},deviceScaleFactor:scale});
    const failed=[];page.on('requestfailed',r=>failed.push(r.url()));
    await page.goto(pathToFileURL(path.join(here,'ashna-cover.html')).href,{waitUntil:'load'});
    await page.evaluate(()=>document.fonts.ready);
    const broken=await page.evaluate(()=>[...document.images].filter(i=>!i.complete||!i.naturalWidth).map(i=>i.src));
    if(failed.length||broken.length)throw new Error(JSON.stringify({failed,broken}));
    await page.waitForTimeout(400);
    const png=await page.locator('#cover').screenshot({type:'png'});
    const target=path.join(out,scale===1?'ashna-cover.png':'ashna-cover-high-quality.png');
    if(scale===1){
      execFileSync('convert',['png:-','-strip','-colors','256','-define','png:compression-level=9',target],{input:png});
      if(statSync(target).size>1000000){unlinkSync(target);throw new Error('Standard PNG exceeds 1 MB');}
    } else {
      execFileSync('convert',['png:-','-alpha','off','-strip','-type','TrueColor','-define','png:color-type=2','-define','png:compression-level=9',target],{input:png});
    }
    console.log(path.basename(target),statSync(target).size,'bytes');
    await page.close();
  }
} finally {await browser.close();}
