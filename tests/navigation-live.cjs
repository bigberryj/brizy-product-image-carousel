const {chromium}=require('/home/byron/.npm/_npx/a1722018f28f9df2/node_modules/playwright-core');
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const origin='https://portare.up.railway.app', out=process.env.BPIC_EVIDENCE||'/home/byron/.hermes/cache/scratch/menu-carousel-fix';fs.mkdirSync(out,{recursive:true});
const nav='header, #offcanvas', rows=[], errors=[];
(async()=>{const b=await chromium.launch({executablePath:'/usr/sbin/chromium',headless:true});try{
 for(const size of [{width:1400,height:900},{width:1280,height:600},{width:390,height:844}]){
 const p=await b.newPage({viewport:size,isMobile:size.width<500,hasTouch:size.width<500});p.on('pageerror',e=>errors.push({message:e.message,stack:e.stack}));
 if(process.env.BPIC_PREVIEW==='1')await p.route('**/brizy-product-image-carousel/assets/js/frontend.js*',r=>r.fulfill({path:path.join(__dirname,'../assets/js/frontend.js'),contentType:'application/javascript'}));
 await p.goto(origin+'/?menu-carousel-qa='+Date.now(),{waitUntil:'load'});await p.waitForTimeout(3000);
 const before=await p.evaluate(()=>[...document.querySelectorAll('header .pmt-menu-thumb img:not(.bpic-crossfade-image), #offcanvas .pmt-menu-thumb img:not(.bpic-crossfade-image)')].map(i=>({src:i.getAttribute('src'),srcset:i.getAttribute('srcset'),label:i.closest('a').textContent})));
 assert.ok(before.length>=2,'must exercise multiple real assigned menu thumbnails');
 assert.equal(await p.locator('header .bpic-arrow, #offcanvas .bpic-arrow, header [data-bpic-ready], #offcanvas [data-bpic-ready], header .bpic-crossfade-image, #offcanvas .bpic-crossfade-image').count(),0,'navigation excluded at init');
 if(size.width>500){await p.locator('#menu-item-3497 > a').hover();await p.locator('#menu-item-14390 > a').hover();await p.locator('#menu-item-18945 > a').hover();}
 else {await p.locator('.ct-header-trigger').click();await p.locator('#offcanvas .menu-item-3497 > .ct-sub-menu-parent > button').click();await p.locator('#offcanvas .menu-item-14390 > .ct-sub-menu-parent > button').click();await p.locator('#offcanvas .menu-item-18945 > a').tap({trial:true});}
 await p.waitForTimeout(3500);
 const after=await p.evaluate(()=>[...document.querySelectorAll('header .pmt-menu-thumb img:not(.bpic-crossfade-image), #offcanvas .pmt-menu-thumb img:not(.bpic-crossfade-image)')].map(i=>({src:i.getAttribute('src'),srcset:i.getAttribute('srcset'),label:i.closest('a').textContent})));
 assert.deepEqual(after,before,'assigned menu image URLs unchanged after hover');
 assert.equal(await p.locator('header .bpic-arrow, #offcanvas .bpic-arrow, header [data-bpic-ready], #offcanvas [data-bpic-ready], header .bpic-crossfade-image, #offcanvas .bpic-crossfade-image').count(),0,'no carousel after hover/async resolution');
 await p.screenshot({path:out+'/static-menu-'+size.width+'.png'});rows.push({viewport:size,thumbnails:before.length,static:true});await p.close();
 }
 const p=await b.newPage({viewport:{width:1400,height:900}});if(process.env.BPIC_PREVIEW==='1')await p.route('**/brizy-product-image-carousel/assets/js/frontend.js*',r=>r.fulfill({path:path.join(__dirname,'../assets/js/frontend.js'),contentType:'application/javascript'}));
 await p.goto(origin+'/product/the-portable-folding-kings-table/',{waitUntil:'load'});await p.waitForTimeout(3500);
 const cards=p.locator('main .bpic-card');const count=await cards.count();
 if(count){const card=cards.first();await card.scrollIntoViewIfNeeded();await card.hover();await p.waitForTimeout(500);assert.ok(await card.locator('.bpic-arrow').count()===2);const image=card.locator('img:not(.bpic-crossfade-image)').first();const src=await image.getAttribute('src');await card.locator('.bpic-arrow-next').click({force:true});await p.waitForTimeout(1000);const changed=(await image.getAttribute('src'))!==src;rows.push({realProductGridCards:count,arrows:2,manualImageChanged:changed});assert.ok(changed,'real product card next arrow still changes image');}
 else rows.push({realProductGridCards:0,note:'no eligible main grid cards on this product page; fixture verifies positive behavior'});
 const unexpected=errors.filter(e=>!(e.message==='e.get is not a function' && (e.stack||'').includes('/brizy-pro/public/editor-build/prod/js/preview.pro.min.js?ver=244-wp:1:6044')));assert.deepEqual(unexpected,[],'no new browser exceptions');
 console.log(JSON.stringify(rows,null,2));fs.writeFileSync(out+'/live-verification.json',JSON.stringify({rows,errors},null,2));
 console.log('PASS live navigation stays static on desktop, short desktop and phone');
 }finally{fs.writeFileSync(out+'/live-verification.json',JSON.stringify({rows,errors},null,2));await b.close()}})().catch(e=>{console.error(e);process.exitCode=1});
