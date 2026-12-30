// Read-only browser checks against the existing local synthetic storefront.
const {firefox} = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const {execFileSync} = require('node:child_process');
const out = process.env.NG_RESULTS;
const origin = 'http://127.0.0.1:8097';
const results = {grid:[], errors:[]};
fs.mkdirSync(out, {recursive:true});

(async () => {
	const b = await firefox.launch();
	try {
		const p = await b.newPage({locale:'fa-IR', hasTouch:true, serviceWorkers:'block', reducedMotion:'reduce'});
		p.setDefaultTimeout(5000);
		p.on('pageerror', e => results.errors.push(e.message.slice(0,100)));
		await p.route('**/*', route => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
		await p.goto(origin+'/shop/', {waitUntil:'networkidle', timeout:30000});
		const dialog = p.locator('#ng-browse');
		const tabs = dialog.getByRole('tab');
		const trigger = p.locator('.ng-menu [data-ng-open]');
		const dock = p.locator('.ng-dock [data-ng-open]');
		const current = dialog.locator('[role="tabpanel"]:visible');
		const shot = async (name, fullPage=false) => {
			await p.evaluate(() => Promise.all([...document.images]
				.filter(img => img.getClientRects().length && img.getBoundingClientRect().top < innerHeight)
				.map(img => img.decode().catch(() => null))));
			await p.screenshot({path:path.join(out,name+'.jpg'),fullPage,quality:90});
		};
		for (const width of [320,390,480,481,549,550,768,849,850,1024,1280,1366,1440,1920]) {
			await p.setViewportSize({width,height:width===1366 ? 768 : width===390 ? 844 : 1000});
			await p.evaluate(() => document.fonts.ready);
			const row = await p.evaluate(() => {
				const bar = document.querySelector('.ng-catalog-toolbar').getBoundingClientRect();
				const cards = [...document.querySelectorAll('.shop-container>.products>.col .product-small.box')].map(e=>e.getBoundingClientRect());
				const first = cards.filter(c=>Math.abs(c.y-cards[0].y)<1);
				const left = Math.min(...first.map(c=>c.left));
				const right = Math.max(...first.map(c=>c.right));
				return {width:innerWidth, columns:first.length, left, right:innerWidth-right,
					error:Math.max(Math.abs(bar.left-left),Math.abs(bar.right-right)), overflow:document.documentElement.scrollWidth-innerWidth};
			});
			results.grid.push(row);
			assert.ok(row.error < 1 && Math.abs(row.left-row.right)<1 && row.overflow<=0, JSON.stringify(row));
			assert.equal(row.columns, width>=850 ? 4 : width>=481 ? 3 : 2);
			if ([390,768,1440].includes(width)) {
				await p.evaluate(()=>document.querySelectorAll('.shop-container img').forEach(img=>img.loading='eager'));
				await shot(({390:'phone',768:'tablet',1440:'desktop'})[width]+'-shop', true);
			}
			const opener = width<850 ? dock : trigger;
			if (width<850) await opener.tap();
			else await opener.click();
			await dialog.waitFor();
			assert.equal(await opener.getAttribute('aria-expanded'), 'true');
			assert.ok(await tabs.count()>=2);
			if (width<850) await tabs.nth(1).tap();
			else await tabs.nth(1).click();
			assert.equal(await current.getAttribute('aria-labelledby'),await tabs.nth(1).getAttribute('id'));
			assert.ok(await current.locator('a').count()>=1);
			assert.ok(await dialog.evaluate(el=>{
				const r=el.getBoundingClientRect();
				return r.left>=0 && r.right<=innerWidth+1 && r.bottom<=innerHeight+1 &&
					[el,...el.querySelectorAll('.ng-rail,.ng-panes')].every(e=>e.scrollWidth<=e.clientWidth+1);
			}), `menu overflow: ${width}`);
			if (width===1440 || width===390) await shot((width===1440 ? 'desktop' : 'phone')+'-menu');
			await p.keyboard.press('Escape');
			await dialog.waitFor({state:'hidden'});
			assert.ok(await opener.evaluate(el=>document.activeElement===el));
			await p.mouse.move(1,1);
		}
		await trigger.hover();
		await dialog.waitFor();
		await tabs.first().hover();
		await dialog.locator('[role=tab][aria-selected=true]').first().waitFor();
		await p.waitForFunction(()=>document.querySelector('#ng-tab-0')?.getAttribute('aria-selected')==='true');
		await p.mouse.move(1,950);
		await dialog.waitFor({state:'hidden'});
		await trigger.click();
		await trigger.click();
		await dialog.waitFor({state:'hidden'});
		await p.mouse.move(1,1);
		await trigger.click();
		await p.mouse.click(10,700);
		await dialog.waitFor({state:'hidden'});
		assert.equal(p.url(),origin+'/shop/');
		await trigger.focus();
		await p.keyboard.press('ArrowDown');
		await p.keyboard.press('End');
		assert.ok(await tabs.last().evaluate(el=>el===document.activeElement));
		await p.keyboard.press('ArrowDown');
		assert.ok(await tabs.first().evaluate(el=>el===document.activeElement));
		await p.keyboard.press('ArrowLeft');
		assert.ok(await current.evaluate(el=>el.contains(document.activeElement)));
		await p.keyboard.press('ArrowRight');
		assert.ok(await tabs.first().evaluate(el=>el===document.activeElement));
		await p.setViewportSize({width:849,height:800});
		await dialog.waitFor({state:'hidden'});
		await dock.click();
		await dialog.locator('[data-ng-close]').click();
		await dialog.waitFor({state:'hidden'});
		if (process.env.NG_WP) {
			// Swap only the category partial in this browser's response. The lab
			// remains a flat catalog and no user's actual menu is modified.
			const html = execFileSync(process.env.NG_WP,['eval-file',path.join(__dirname,'menu-fixture.php')],{encoding:'utf8'});
			assert.ok(html.includes('ng-browse-groups'));
			await p.route(origin+'/shop/',async route=>{
				const response = await route.fetch({maxRedirects:0});
				const body = (await response.text()).replace(/<div class="ng-browse-shade"[\s\S]*?<\/dialog>/,()=>html);
				await route.fulfill({response,body});
			});
			await p.setViewportSize({width:1440,height:1000});
			await p.reload({waitUntil:'networkidle',timeout:30000});
			await trigger.hover();
			await dialog.waitFor();
			assert.equal(await current.locator('.ng-browse-heading').count(),3);
			assert.equal(await current.locator('li>a').count(),10);
			await shot('desktop-menu-nested');
			await p.keyboard.press('Escape');
			await p.setViewportSize({width:390,height:844});
			await dock.click();
			await shot('phone-menu-nested');
			await current.locator('li>a').first().click();
			await p.waitForURL(/\/product-category\/rings\//);
			assert.ok(await p.locator('.shop-container .product-small.box').count()>0);
			results.nested = 'pass: process-only WP menu fixture, three groups and ten nested links; category destination loaded';
		}
		assert.deepEqual(results.errors, []);
		results.menu = 'pass: click/tap layout, hover, keyboard, Escape, focus return, breakpoint close';
		fs.writeFileSync(path.join(out,'menu.json'),JSON.stringify(results,null,2));
		console.log(results.menu, results.grid.length,'aligned grids');
	} finally { await b.close(); }
})().catch(err=>{console.error(err.message); process.exitCode=1;});
