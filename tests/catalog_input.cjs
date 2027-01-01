/* Local Chrome input emulation. No remote debugger port or external origin. */
const { spawn, execFileSync } = require('node:child_process');
const { mkdtempSync, rmSync } = require('node:fs');
const { tmpdir } = require('node:os');
const { join } = require('node:path');
const assert = require('node:assert/strict');

const html = execFileSync('python3', ['-B', '-c', `
from catalog_filters import page
from mobile_feedback import assets, parent, ZipFile
with ZipFile(parent) as z:
    css = ''.join(z.read('flatsome/assets/css/'+x+'-rtl.css').decode() for x in ('flatsome','flatsome-shop'))
css += ''.join((assets/(x+'.css')).read_text() for x in ('store','commerce','filters'))
js = ''.join('<script>'+(assets/(x+'.js')).read_text()+'</script>' for x in ('commerce','filters'))
print("""<!doctype html><html lang="fa-IR" dir="rtl"><base href="http://127.0.0.1/"><meta name="viewport" content="width=device-width">
<meta http-equiv="Content-Security-Policy" content="default-src 'none';script-src 'unsafe-inline';style-src 'unsafe-inline'">
<style>"""+css+"""</style><body class="ng-site rtl"><script>const q=s=>document.querySelector(s)</script>"""+page+js)
`], { cwd: __dirname, maxBuffer: 2000000 }).toString();

const profile = mkdtempSync(join(tmpdir(), 'ng-filter-'));
const chrome = spawn('google-chrome', [
	'--headless', '--disable-background-networking', '--no-first-run', '--disable-sync',
	'--disable-extensions', '--remote-debugging-pipe', '--user-data-dir=' + profile, 'about:blank',
], { stdio: ['ignore', 'ignore', 'ignore', 'pipe', 'pipe'] });
const pending = new Map();
let seq = 0, sessionId, buffer = '';
function cdp(method, params = {}) {
	return new Promise((resolve, reject) => {
		const id = ++seq;
		pending.set(id, {resolve, reject});
		chrome.stdio[3].write(JSON.stringify({method, params, id, sessionId}) + '\0');
	});
}
chrome.stdio[4].setEncoding('utf8');
chrome.stdio[4].on('data', data => {
	const parts = (buffer + data).split('\0');
	buffer = parts.pop();
	for (const line of parts) {
		const {id, result, error} = JSON.parse(line);
		if (!id) {
			const event = JSON.parse(line);
			if (event.method === 'Runtime.exceptionThrown') {
				console.error(event.params.exceptionDetails.exception?.description);
				process.exitCode = 1;
			}
			continue;
		}
		const job = pending.get(id);
		pending.delete(id);
		if (error) job.reject(error);
		else job.resolve(result);
	}
});
async function evaluate(expression) {
	const r = await cdp('Runtime.evaluate', {expression, returnByValue: true, awaitPromise: true});
	if (r.exceptionDetails) throw Error(r.exceptionDetails.exception.description);
	return r.result.value;
}
async function test(width) {
	const {targetId} = await cdp('Target.createTarget', {url: 'about:blank'});
	sessionId = (await cdp('Target.attachToTarget', {targetId, flatten: true})).sessionId;
	await cdp('Emulation.setDeviceMetricsOverride', {width, height: 930, deviceScaleFactor: 1, mobile: width < 850});
	await cdp('Emulation.setTouchEmulationEnabled', {enabled: true});
	await cdp('Runtime.enable');
	const {frameTree} = await cdp('Page.getFrameTree');
	await cdp('Page.setDocumentContent', {frameId: frameTree.frame.id, html});
	const [x, y, w] = await evaluate(`(async()=>{
		await new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r)));
		if (!q('.ng-range')) throw Error([document.readyState, document.scripts.length, form.parentNode.className, panel.className]);
		if (innerWidth < 850) opener.click();
		const rect = q('.ng-range').getBoundingClientRect();
		q('.ng-range input').focus();
		return [rect.x+12, rect.y+22, rect.width-24];
	})()`);
	for (const type of ['keyDown', 'keyUp']) {
		await cdp('Input.dispatchKeyEvent', {type, key: 'ArrowRight', code: 'ArrowRight', windowsVirtualKeyCode: 39});
	}
	assert.equal(await evaluate('form.elements.min_price.value'), '۱۰٬۰۰۰٬۰۱۰');
	assert.equal(await evaluate("new FormData(form).get('min_price')"), '10000010');
	for (const [from, to] of [[0, .2], [.5, .85]]) {
		for (const [type, f] of [['touchStart', from], ['touchMove', (from+to)/2], ['touchMove', to], ['touchEnd', null]]) {
			await cdp('Input.dispatchTouchEvent', {type, touchPoints: f === null ? [] : [{x: x+w*f, y}]});
		}
	}
	const values = await evaluate("['min_price','max_price'].map(name=>Number(new FormData(form).get(name)))");
	console.log(width, values);
	assert(Math.abs(values[0]-13000000) < 150000);
	assert(Math.abs(values[1]-22750000) < 150000);
	sessionId = undefined;
	await cdp('Target.closeTarget', {targetId});
}
let completed = false;
const deadline = setTimeout(() => chrome.kill(), 30000);
chrome.on('close', () => {
	clearTimeout(deadline);
	if (!completed) process.exitCode = 1;
	rmSync(profile, {recursive: true, force: true, maxRetries: 3});
});
(async () => {
	try {
		for (const width of [390, 850, 1440]) await test(width);
		completed = true;
	} finally {
		chrome.kill();
	}
})().catch(error => { console.error(error); process.exitCode = 1; });
