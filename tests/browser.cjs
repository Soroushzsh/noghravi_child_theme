// Smoke tests for tests/seed.php only. Never point at a real store.
const fs = require('node:fs');
const path = require('node:path');
const {firefox} = require('playwright');
const {execFileSync} = require('node:child_process');
const out = process.env.NG_RESULTS;
const urls = JSON.parse(fs.readFileSync(process.env.NG_URLS,'utf8').trim().split('\n').pop());
const origin = new URL(urls.home).origin;
if (!/^http:\/\/(127\.0\.0\.1|localhost)(:\d+)?$/.test(origin)) throw Error('loopback only');
fs.mkdirSync(out,{recursive:true});
const report = {errors:[], pages:{}, actions:[]};
const desktop = {width:1440,height:1000};
const phone = {width:390,height:844};
const tablet = {width:768,height:1024};
const viewports = {desktop,phone,tablet};
let stage = 'initial load';
const test = async (label, fn) => {
	stage = label;
	try { await fn(); report.actions.push([label,'pass']); }
	catch (e) { report.errors.push(label+': '+e.message.slice(0,160)); }
};
const check = (v, label) => {if (!v) throw Error(label);};
async function open(browser, customer) {
	const context = await browser.newContext({viewport:desktop,locale:'fa-IR',serviceWorkers:'block',reducedMotion:'reduce'});
	await context.route('**/*', route => {
		const u = new URL(route.request().url());
		return u.origin === origin || ['data:','blob:'].includes(u.protocol) ? route.continue() : route.abort();
	});
	if (customer) {
		const php = `if (!get_option('ng_test_state') || home_url()!=='${origin}') exit(1); echo wp_json_encode(array('name'=>LOGGED_IN_COOKIE,'value'=>wp_generate_auth_cookie(get_option('ng_test_state')['${customer}'],time()+1800,'logged_in')));`;
		const raw = execFileSync(process.env.NG_WP, ['eval',php], {encoding:'utf8'}).trim().split('\n').pop();
		const cookie = JSON.parse(raw);
		cookie.value = encodeURIComponent(cookie.value);
		await context.addCookies([{...cookie,url:origin}]);
	}
	const p = await context.newPage();
	p.setDefaultTimeout(5000);
	p.on('pageerror', e=>report.errors.push(stage+' '+new URL(p.url()).pathname+': '+e.message.slice(0,140)));
	return p;
}
async function visit(p, key) {
	const url = key === 'login' ? urls.account : key === 'register' ? urls.account+(urls.account.includes('?')?'&':'?')+'ng-auth=register' : urls[key];
	const res = await p.goto(url, {timeout:30000});
	check(res.ok(),key+' HTTP '+res.status());
	await p.evaluate(() => document.fonts.ready);
	if (['sold','variable','out','shop','home','account','product'].includes(key)) await p.waitForLoadState('networkidle',{timeout:15000});
	check(!/Fatal error|Warning:|Uncaught Error|\{\{ATTACHMENT|\[\/?(section|ux_|col|row|text_box)/.test(await p.locator('body').innerText()),key+' PHP/token error');
}
async function capture(p,key) {
	await visit(p,key);
	if (['home','shop','product','account','order'].includes(key)) {
		const support = await p.locator('a[href]').evaluateAll(anchors=>anchors.filter(a=>!a.closest('.ng-foot-social, .ng-product-share')).map(a=>a.href).filter(url=>/^https?:\/\/(ble\.ir|t\.me|telegram\.me)\//i.test(url)));
		check(support.length && support.every(url=>url==='https://ble.ir/noghravi_support'),'wrong support destination on '+key);
	}
	if (key==='product') {
		check(!await p.locator('.product-summary .next-prev-thumbs.show-for-medium').count(),'adjacent-product arrow');
		const share = p.locator('.ng-product-share');
		const buttons = share.locator('button:visible');
		check(await buttons.count()===5,'share actions');
		for (const [index,domain] of [[0,'ble.ir'],[1,'t.me'],[3,'twitter.com']]) {
			const intent = new URL(await buttons.nth(index).getAttribute('data-ng-share-intent'));
			check(intent.hostname===domain && intent.searchParams.get('url')===urls.product,'share target '+domain);
		}
		check(await share.locator('input[readonly]').inputValue()===urls.product,'direct link');
		check(await p.locator('.ng-foot h3').count()===4,'footer fallback');
	}
	const sizes = process.env.NG_MATRIX && ['home','product','shop','account'].includes(key) ?
		[320,390,480,481,549,550,768,849,850,1024,1366,1440,849,390] : [1440,390,768];
	const results = report.pages[key] = [];
	for (const width of sizes) {
		const size = Object.values(viewports).find(v=>v.width===width) || {width,height:width===1366?768:900};
		await p.setViewportSize(size);
		await p.waitForTimeout(360); // settle Flickity resize and webfont layout
		const layout = await p.evaluate(()=>{
			const visible = sel=>document.querySelectorAll(sel).length && [...document.querySelectorAll(sel)].filter(e=>e.getClientRects().length).length;
			const root = document.documentElement;
			return {width:innerWidth,overflow:root.scrollWidth-root.clientWidth,rtl:getComputedStyle(document.body).direction==='rtl',
				header:visible('.ng-menu'),dock:visible('.ng-dock'),hero:visible('.ng-hero'),controls:visible('.ng-mobile-buy'),cards:visible('.product-small.box')};
		});
		results.push(layout);
		if (!layout.rtl || layout.overflow>1 || (layout.dock && layout.header) || (key==='home' && layout.hero!==1)) report.errors.push(`${key} ${width} layout ${JSON.stringify(layout)}`);
		if (key==='home') {
			layout.heartOffset = await p.locator('.ng-home .wishlist-button:visible').evaluateAll(buttons=>{
				return Math.max(...buttons.map(button=>{
					const b=button.getBoundingClientRect(), i=button.querySelector('svg').getBoundingClientRect();
					return Math.max(Math.abs((b.left+b.right-i.left-i.right)/2),Math.abs((b.top+b.bottom-i.top-i.bottom)/2));
				}));
			});
			check(Number.isFinite(layout.heartOffset) && layout.heartOffset<0.5,'wishlist not centered at '+width);
		}
		if (width<850 && ['home','shop'].includes(key)) {
			layout.searchTop = await p.locator('.ng-search').evaluate(el=>el.getBoundingClientRect().top);
			check(Math.abs(layout.searchTop-8)<1,'expected 8px above search at '+width);
		}
		const device = Object.keys(viewports).find(k=>viewports[k].width===width);
		if (device && results.filter(r=>r.width===width).length===1) {
			await p.evaluate(async()=>{
				for (const img of document.images) {
					if (img.getClientRects().length) img.loading='eager';
				}
				for(let y=0;y<document.body.scrollHeight;y+=innerHeight) {
					scrollTo(0,y);
					await new Promise(resolve=>requestAnimationFrame(resolve));
				}
				scrollTo(0,0);
			});
			await p.waitForTimeout(380);
			await p.screenshot({path:path.join(out,`${device}-${key}.jpg`),type:'jpeg',quality:88,fullPage:true,animations:'disabled',timeout:15000});
		}
	}
}
async function checkUnit(p) {
	const form = p.locator('.product-main form.cart').first();
	check(await form.evaluate(el=>{
		const qty = el.querySelector('input[name=quantity]');
		return qty?.type==='hidden' && qty.value==='1' && new FormData(el).get('quantity')==='1'
			&& ![...el.querySelectorAll('.quantity')].some(wrapper=>wrapper.getClientRects().length);
	}),'expected one hidden unit with no +/- wrapper');
}
async function checkProductUI(p) {
	await p.goto(origin+'/product/fixture-4/',{waitUntil:'networkidle',timeout:15000});
	const submit = p.locator('#commentform .form-submit [type=submit]');
	for (const [device,size] of Object.entries(viewports)) {
		await p.setViewportSize(size);
		await checkUnit(p);
		check(await submit.evaluate(el=>{
			const style=getComputedStyle(el), box=el.getBoundingClientRect();
			return style.backgroundColor==='rgb(128, 38, 64)' && style.color==='rgb(255, 255, 255)'
				&& style.borderRadius==='13px' && box.height>=44 && (innerWidth>480 || Math.abs(box.width-el.parentElement.clientWidth)<1);
		}),'comment submit style '+device);
		if (device!=='tablet') {
			await p.locator('#review_form').screenshot({path:path.join(out,device+'-review.jpg'),quality:92,animations:'disabled'});
		}
	}
	// No review submission. Verify the mobile purchase bar still offers a
	// direct add when the inline, simple-product form is outside the viewport.
	await p.setViewportSize({width:390,height:600});
	await p.evaluate(()=>scrollTo(0,document.documentElement.scrollHeight));
	await p.locator('.ng-mobile-buy:not([hidden]) .ng-mobile-buy-label').filter({hasText:'افزودن به سبد'}).waitFor();
}
async function checkShop(p) {
	const selected = p.locator('.ng-catalog-toolbar select.orderby');
	const links = p.locator('.shop-container>.products .product-title a');
	const slugs = () => links.evaluateAll(items=>items.map(a=>new URL(a.href).pathname.split('/').filter(Boolean).pop()));
	await visit(p,'shop');
	check(await selected.inputValue()==='date','shop sort');
	const latest = await slugs();
	check(latest[0]==='fixture-15' && latest[1]==='fixture-14','not latest first');
	check(await p.locator('.shop-container .amount').first().evaluate(el=>
		getComputedStyle(el).fontFeatureSettings.includes('ss01') && /[0-9]/.test(el.textContent)
	),'expected Persian glyphs over unchanged Woo amount');
	await p.goto(origin+'/product-category/rings/',{waitUntil:'networkidle'});
	check(await selected.inputValue()==='date' && (await slugs()).join(',')==='fixture-10,fixture-0','category sort');
	await p.goto(urls.shop+'?orderby=price',{waitUntil:'networkidle'});
	check(await selected.inputValue()==='price' && (await slugs())[0]==='fixture-1','price override');
	await p.goto(origin+'/?s=Sterling&post_type=product',{waitUntil:'networkidle'});
	check(await selected.inputValue()==='date' && (await slugs()).join(',')==='fixture-10,fixture-9','search default newest');
	await p.screenshot({path:path.join(out,'phone-search-latest.jpg'),quality:92,animations:'disabled'});
	await p.goto(origin+'/?s=Sterling&post_type=product&orderby=relevance',{waitUntil:'networkidle'});
	check(await selected.inputValue()==='relevance','explicit relevance unavailable');
	await p.goto(origin+'/?s=Sterling&post_type=product&ng_stock=1',{waitUntil:'networkidle'});
	check(await selected.inputValue()==='date' && (await slugs())[0]==='fixture-10','filtered search default');
	await p.goto(urls.shop+'page/2/',{waitUntil:'networkidle'});
	check(await selected.inputValue()==='date' && (await slugs())[0]==='fixture-3','page 2 changed order');
}
async function checkQuickView(p) {
	await p.setViewportSize(desktop);
	await visit(p,'shop');
	const trigger=p.locator('.shop-container .product-small.box .quick-view').first();
	await trigger.focus();
	check(await trigger.evaluate(a=>a.offsetHeight>=44 && getComputedStyle(a).backgroundColor==='rgb(128, 38, 64)'),'Quick View trigger');
	await trigger.click();
	const panel=p.locator('.mfp-ready .product-lightbox');
	await panel.locator('.product-lightbox-inner').waitFor();
	check(await panel.evaluate(el=>parseFloat(getComputedStyle(el).borderRadius)>=16),'Quick View panel');
	check(await p.locator('.mfp-wrap .mfp-close').evaluate(el=>el.offsetWidth>=44 && el.offsetHeight>=44),'Quick View close');
	await p.keyboard.press('Escape');
	await panel.waitFor({state:'hidden'});
	await p.setViewportSize(phone);
	await p.locator('.woocommerce-pagination .next').click();
	await p.waitForURL(urls.shop+'page/2/');
	check(await p.locator('.woocommerce-pagination .current').evaluate(el=>
		el.getAttribute('aria-current')==='page' && getComputedStyle(el).backgroundColor==='rgb(128, 38, 64)' &&
		getComputedStyle(el).fontFeatureSettings.includes('ss01') && el.offsetHeight>=44),'pagination page 2');
}
async function checkEmptyCart(p) {
	await visit(p,'cart');
	const empty=p.locator('.wp-block-woocommerce-empty-cart-block');
	await empty.waitFor({state:'visible'});
	const items=empty.locator('.wc-block-grid__product, .wc-block-product-template > li.wc-block-product');
	await items.first().waitFor({state:'visible'});
	for (const width of [320,390,768,1024,1440]) {
		await p.setViewportSize({width,height:900});
		await p.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve))));
		const layout=await items.evaluateAll(cards=>{
			const top=cards[0].getBoundingClientRect().top;
			return {
				columns:cards.filter(card=>Math.abs(card.getBoundingClientRect().top-top)<2).length,
				fits:cards.every(card=>card.scrollWidth<=card.clientWidth+1&&parseFloat(getComputedStyle(card).borderRadius)>=12),
			};
		});
		check(layout.fits && layout.columns===(width<=480?2:width<850?3:4),'empty basket cards '+width);
	}
}
async function checkCart(p) {
	// Both urls.sold and urls.product are sold individually. Use a second
	// simple fixture that also exposes the block cart's native quantity input.
	for (const url of [urls.sold,origin+'/product/fixture-4/']) {
		await p.goto(url,{waitUntil:'networkidle',timeout:15000});
		await checkUnit(p);
		await Promise.all([
			p.waitForNavigation({waitUntil:'networkidle',timeout:15000}),
			p.locator('form.cart button.single_add_to_cart_button').first().click()
		]);
	}
	const notice = p.locator('.woocommerce-message a.wc-forward');
	const basket = p.locator('.ng-product-basket');
	await notice.focus();
	for (const width of [1440,320,390]) {
		await p.setViewportSize({width,height:844});
		await p.evaluate(()=>scrollTo(0,0));
		check(await notice.isVisible() && await notice.getAttribute('href')===urls.cart,'view cart hidden or incorrect');
		check(await notice.evaluate(el=>getComputedStyle(el.closest('.ng-cart-popup')).position==='fixed'),'cart popup not floating');
		if (width<850) {
			check(await basket.isVisible() && await basket.getAttribute('href')===urls.cart,'missing product basket');
			check(await basket.locator('.ng-cart-count').innerText()==='۲','wrong basket badge');
			check(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'product header overflow');
		}
		if (width!==320) await p.screenshot({path:path.join(out,width===390?'phone-added.jpg':'desktop-added.jpg'),quality:92,animations:'disabled'});
	}
	await p.keyboard.press('Escape');
	check(!await notice.isVisible(),'cart popup did not close');
	await p.evaluate(()=>scrollTo(0,420));
	await p.waitForFunction(()=>Math.abs(document.querySelector('.ng-product-subhead').getBoundingClientRect().top)<1);
	await Promise.all([p.waitForURL(urls.cart),basket.click()]);
	const images = p.locator('.wc-block-cart-item__image img, .woocommerce-cart-form__cart-item .product-thumbnail img');
	await images.nth(1).waitFor();
	await p.waitForLoadState('networkidle');
	await images.evaluateAll(nodes=>Promise.all(nodes.map(img=>img.decode())));
	report.basket = [];
	for (const width of [320,480,481,768,849,850,1024,1440,390]) {
		await p.setViewportSize({width,height:width===390 ? 844 : 1000});
		await p.evaluate(()=>new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(()=>requestAnimationFrame(resolve)))));
		const sizes = await images.evaluateAll(nodes=>nodes.map(img=>{
			const r = img.getBoundingClientRect(), css = getComputedStyle(img);
			return {width:r.width,height:r.height,fit:css.objectFit,radius:parseFloat(css.borderTopLeftRadius),
				linked:!!img.closest('a[href]'),visible:r.left>=0 && r.right<=innerWidth};
		}));
		check(sizes.length===2 && sizes.every(s=>s.visible && s.linked && s.width>=44 && Math.abs(s.width-s.height)<1 &&
			Math.abs(s.width-sizes[0].width)<1 && s.radius>=12 && s.fit==='cover'),`basket ${width}: ${JSON.stringify(sizes)}`);
		check(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),'basket overflow '+width);
		report.basket.push({width,images:sizes});
		const name = {1440:'desktop-cart',390:'phone-cart-settled'}[width];
		if (name) await p.screenshot({path:path.join(out,name+'.jpg'),fullPage:true,quality:90,animations:'disabled'});
	}
	const input = p.locator('input.wc-block-components-quantity-selector__input').first();
	check(await input.inputValue()==='1','initial quantity');
	await Promise.all([
		p.waitForResponse(r=>r.ok() && r.request().method()==='POST' && /wc\/store\/v1\/(cart\/update-item|batch)/.test(r.url())),
		p.locator('.wc-block-components-quantity-selector__button--plus').first().click()
	]);
	await p.waitForFunction(()=>document.querySelector('.ng-dock .ng-cart-count')?.textContent==='۳');
	await p.waitForFunction(()=>{
		const cart=window.wp.data.select('wc/store/cart').getCartData();
		const value=document.querySelector('.wc-block-components-totals-footer-item .wc-block-components-totals-item__value');
		const digits=value?.textContent.replace(/[۰-۹٠-٩]/g,d=>d.charCodeAt(0)&15).replace(/\D/g,'');
		return cart.itemsCount===3 && cart.totals.total_price===digits && digits.length>=8;
	});
	await p.reload();
	await input.waitFor();
	await p.waitForLoadState('networkidle');
	check(await input.inputValue()==='2','quantity did not persist');
	await p.screenshot({path:path.join(out,'phone-cart.jpg'),fullPage:true});
}
async function wishlist(p) {
	await p.setViewportSize(desktop);
	await visit(p,'sold');
	const trigger = p.locator('.product-main button.wishlist-button').first();
	const saved = p.locator('.product-main .yith-wcwl-add-to-wishlist.exists');
	const before = await p.locator('.ng-wish-count').innerText();
	check(!await saved.count(),'item already on list');
	await trigger.click();
	await saved.first().waitFor({state:'attached'});
	await p.waitForFunction(old=>document.querySelector('.ng-wish-count').innerText!==old,before);
	await visit(p,'wishlist');
	const row = p.locator('tr').filter({has:p.locator('a[href*="fixture-1/"]')}).first();
	await row.locator('.remove_from_wishlist').first().click();
	await row.waitFor({state:'detached'});
	await p.waitForLoadState('networkidle');
	await visit(p,'sold');
	check(!await saved.count(),'item still on list');
	check(await p.locator('.ng-wish-count').innerText()===before,'count not restored');
}
(async()=>{
	const b = await firefox.launch();
	try {
		const guest = await open(b);
		const list = (process.env.NG_PAGES || 'home,shop,product,login,register,account,profile,orders,order,addresses').split(',');
		for (const key of list.filter(k=>['home','shop','product','login','register','cart','variable','wishlist'].includes(k))) {
			await test(key,()=>capture(guest,key));
		}
		if (process.env.NG_ACTIONS) {
			await test('product quantity, sticky purchase and comment styling',()=>checkProductUI(guest));
			await test('Persian price font and default, category, explicit and search ordering',()=>checkShop(guest));
			await test('Flatsome Quick View and phone pagination',()=>checkQuickView(guest));
			await test('YITH guest add/revisit/remove',()=>wishlist(guest));
			await test('mobile hero, named tiles, keyboard carousel',async()=>{
				await guest.setViewportSize(phone);
				await guest.waitForLoadState('networkidle');
				await visit(guest,'home');
				check(!await guest.locator('.ng-brand').isVisible(),'double mobile logo');
				check(await guest.locator('.ng-tile a[aria-label]').count()===4,'unnamed tiles');
				const slider=guest.locator('.ng-hero--mobile .slider');
				await slider.locator('.flickity-slider .is-selected').first().waitFor();
				await slider.focus();
				await guest.keyboard.press('ArrowLeft');
				await slider.locator('.ng-hero-slide:nth-child(2).is-selected').waitFor();
			});
			await test('navigation',async()=>{
				await visit(guest,'home');
				await guest.setViewportSize(phone);
				const opener = guest.locator('.ng-dock [data-ng-open]');
				await opener.click();
				await guest.locator('#ng-browse[open]').waitFor();
				await guest.keyboard.press('Escape');
				check(await opener.evaluate(e=>document.activeElement===e),'focus not returned');
			});
			await test('Latin search, sort, empty and Back',async()=>{
				await visit(guest,'home');
				await guest.locator('#ng-query').fill('Sterling');
				await Promise.all([guest.waitForNavigation(),guest.locator('#ng-query').press('Enter')]);
				check(await guest.locator('.shop-container .product-small.box').count()===2,'Latin result count');
				await Promise.all([guest.waitForNavigation(),guest.locator('.ng-catalog-toolbar select.orderby').selectOption('price')]);
				check(new URL(guest.url()).searchParams.get('orderby')==='price','sort not applied');
				await guest.locator('#ng-query').fill('NG-NO-SUCH-ITEM');
				await Promise.all([guest.waitForNavigation(),guest.locator('#ng-query').press('Enter')]);
				check(!await guest.locator('.shop-container .product-small.box').count(),'unexpected results');
				await guest.goBack();
				check(await guest.locator('.shop-container .product-small.box').count()===2,'back lost results');
			});
			await test('Persian search and stock',async()=>{
				const q = new URL(urls.home);
				q.searchParams.set('s','كيانا');
				q.searchParams.set('post_type','product');
				q.searchParams.set('ng_stock','1');
				await guest.goto(q.href);
				check(await guest.locator('.product-small.box').count()>0,'no matching cards');
				check(!await guest.locator('.product-small.box .out-of-stock-label').count(),'out of stock shown');
			});
			await test('stock restriction',async()=>{
				await visit(guest,'out');
				check(!await guest.locator('form.cart button.single_add_to_cart_button').count(),'out of stock buy button');
			});
			await test('price filter and clear',async()=>{
				await visit(guest,'shop');
				const showFilters = async () => {
					const toggle = guest.locator('.ng-filter-toggle');
					if (await toggle.isVisible()) await toggle.click();
				};
				await showFilters();
				await guest.locator('.ng-filter-form input[name=max_price]').fill('۱۱٬۰۰۰٬۰۰۰');
				await Promise.all([guest.waitForNavigation(),guest.locator('.ng-filter-actions button').click()]);
				check(new URL(guest.url()).searchParams.get('max_price')==='11000000','wrong unit');
				check(await guest.locator('.shop-container .product-small.box').count()===1,'wrong filtered count');
				await showFilters();
				await Promise.all([guest.waitForNavigation(),guest.locator('.ng-filter-actions a, .ng-facet-head a').click()]);
				check(await guest.locator('.shop-container .product-small.box').count()>1,'clear failed');
			});
			await test('variation',async()=>{
				await visit(guest,'variable');
				const select = guest.locator('form.variations_form select').first();
				await checkUnit(guest);
				await select.selectOption({label:'کوچک'});
				await guest.waitForFunction(()=>Number(document.querySelector('input.variation_id')?.value)>0);
				await checkUnit(guest);
			});
			await test('empty basket recommendations',()=>checkEmptyCart(guest));
			await test('cart thumbnails and quantity',()=>checkCart(guest));
			await test('checkout',async()=>{
				await visit(guest,'checkout');
				await guest.locator('.wc-block-checkout,form.checkout').first().waitFor();
				await guest.waitForLoadState('networkidle');
				await guest.screenshot({path:path.join(out,'phone-checkout.jpg'),fullPage:true});
			});
			await test('last removal clears both cart badges without a reload',async()=>{
				await visit(guest,'cart');
				const remove=guest.locator('.wc-block-cart-item__remove-link');
				await remove.nth(1).waitFor();
				await remove.first().click();
				await guest.waitForFunction(()=>document.querySelectorAll('.wc-block-cart-item__remove-link').length===1
					&& document.querySelector('.ng-dock .ng-cart-count')?.textContent==='۱');
				await remove.first().click();
				await guest.locator('.wp-block-woocommerce-empty-cart-block').waitFor({state:'visible'});
				await guest.waitForFunction(()=>document.querySelector('.ng-dock .ng-cart-count:empty')
					&& [...document.querySelectorAll('b.ng-cart-count')].every(b=>!b.textContent));
			});
		}
		const logged = list.filter(k=>['account','profile','orders','order','addresses'].includes(k));
		if (logged.length || process.env.NG_ACTIONS) {
			const user = await open(b,'test_customer');
			for(const key of logged) await test(key, async()=>{
				await capture(user,key);
				check(await user.locator('.ng-ac-main').count(),'account layout missing');
				check(!await user.locator('a[href*="downloads"]').count(),'downloads visible');
			});
			if (process.env.NG_ACTIONS) {
				await test('YITH customer add/revisit/remove',()=>wishlist(user));
				await test('owner YITH previews',async()=>{
					await visit(user,'account');
					check(await user.locator('.ng-ac-saved li').count()===4,'expected four favorites');
				});
				await test('profile persistence',async()=>{
					await visit(user,'profile');
					await user.locator('.ng-ac-profile a[href="#ng-ac-details-form"]').click();
					await user.locator('#account_first_name').fill('کاربر');
					await user.locator('#account_last_name').fill('آزمایشی');
					await Promise.all([user.waitForNavigation(),user.locator('button[name=save_account_details]').click()]);
					await visit(user,'profile');
					check(await user.locator('#account_first_name').inputValue()==='کاربر','profile not persisted');
				});
				if (process.env.NG_PRIVATE) await test('synthetic private field, masking and separation',async()=>{
					await visit(user,'profile');
					const form = user.locator('.ng-private');
					await form.locator('[data-edit]').click();
					const code = '۰۱۲۳۴۵۶۷۸۹';
					await form.locator('[name=code]').fill(code);
					await form.locator('[type=submit]').click();
					await form.getByText('کد ملی ذخیره شد.').waitFor();
					await visit(user,'profile');
					check(!await form.evaluate(el=>el.innerHTML.includes('0123456789')),'initial disclosure');
					await form.locator('[data-reveal]').click();
					await form.getByText('پنهان کردن').waitFor();
					check(await form.locator('output').innerText()==='0123456789','leading zero lost');
					await form.locator('[data-reveal]').click();
					check(!await form.evaluate(el=>el.innerHTML.includes('0123456789')),'mask failed');
					const other = await open(b,'new_customer');
					await visit(other,'profile');
					await other.locator('.ng-private [data-reveal]').click();
					await other.locator('.ng-private').getByText('ثبت نشده').waitFor();
					const denied = await user.evaluate(async()=>{
						const form = document.querySelector('.ng-private'), data = new FormData(form);
						data.set('mode','save'); data.set('code','10');
						const invalid = await fetch(form.getAttribute('action'),{method:'POST',body:data});
						data.set('nonce','');data.set('mode','reveal');
						const missing = await fetch(form.getAttribute('action'),{method:'POST',body:data});
						return [invalid.status,missing.status];
					});
					check(denied[0]===422 && denied[1]===403,'invalid input/nonce accepted');
				});
				await test('account separation',async()=>{
					const other = await open(b,'new_customer');
					await visit(other,'account');
					check(await other.locator('.ng-ac-empty').count()>0 && !await other.locator('.ng-ac-order').count(),'missing new-customer state');
					await other.goto(urls.order);
					check(!await other.locator('.ng-ac-order,.woocommerce-table--order-details').count(),'order leaked');
					await visit(user,'order');
					check(await user.locator('.ng-ac-order').count(),'owner cannot view');
					check(!(await user.locator('.ng-ac-order').innerText()).includes('تحویل شده'),'false delivery');
				});
				await test('billing address persistence and separation',async()=>{
					const other = await open(b,'new_customer');
					await visit(other,'billing');
					await other.locator('#billing_country').selectOption('IR',{force:true});
					for (const [key,value] of Object.entries({first_name:'کاربر',last_name:'آزمایشی',city:'تهران',address_1:'نشانی آزمایشی',postcode:'1111111111',email:'new_customer@example.invalid'})) {
						await other.locator('#billing_'+key).fill(value);
					}
					await other.locator('#billing_state').selectOption('THR',{force:true});
					await Promise.all([other.waitForNavigation(),other.locator('button[name=save_address]').click()]);
					await visit(other,'billing');
					check(await other.locator('#billing_address_1').inputValue()==='نشانی آزمایشی','billing did not persist');
					await visit(user,'billing');
					check(await user.locator('#billing_address_1').inputValue()!=='نشانی آزمایشی','address exposed');
				});
				await test('account menu keyboard and logout',async()=>{
					await user.setViewportSize(phone);
					await visit(user,'account');
					const opener = user.locator('.ng-ac-mobile-top [data-ng-account-menu]');
					await opener.click();
					await user.locator('#ng-ac-menu-dialog[open]').waitFor();
					await user.keyboard.press('Escape');
					await user.waitForFunction(()=>document.activeElement.matches('.ng-ac-mobile-top [data-ng-account-menu]'));
					await opener.click();
					await Promise.all([user.waitForNavigation(),user.locator('#ng-ac-menu-dialog a[href*="customer-logout"]').click()]);
					await visit(user,'account');
					check(await user.locator('.ng-ac-auth-login').count()===1,'still signed in');
				});
			}
		}
	} finally {
		await b.close();
		fs.writeFileSync(path.join(out,'results.json'),JSON.stringify(report,null,2));
		console.log(report.actions, report.errors);
		if (report.errors.length) process.exitCode = 1;
	}
})().catch(err=>{console.error(err.message);process.exitCode=1;});
