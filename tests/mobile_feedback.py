"""Loopback Chrome component smoke test: no WP runtime, outbound requests, real clipboard or products."""
import base64
import html
import json
import re
import subprocess
import tempfile
from http.server import BaseHTTPRequestHandler, HTTPServer
from threading import Thread
from pathlib import Path
from zipfile import ZipFile

root = Path(__file__).resolve().parents[1]
theme = root / "noghravi-child"
assets = theme / "assets/ng"
parent = root.parent / "current-theme/flatsome-fa.zip"


def data(name, mime):
    return "data:" + mime + ";base64," + base64.b64encode((assets / name).read_bytes()).decode()


def run(body, checks, width=360, capture=None, height=930, budget=10000, cart=False, filters=False):
    with ZipFile(parent) as z:
        css = "\n".join(z.read("flatsome/assets/css/" + file).decode()
                        for file in ("flatsome-rtl.css", "flatsome-shop-rtl.css"))
    scripts = ""
    for name in ("store", "commerce", "product-share") + (("filters",) if filters else ()):
        css += (assets / (name + ".css")).read_text()
        scripts += "<script>" + (assets / (name + ".js")).read_text() + "</script>"
    if cart:
        css += (assets / "empty-cart.css").read_text()
        scripts += "<script>" + (assets / "cart-block.js").read_text() + "</script>"
    css = css.replace("url(Vazirmatn.woff2)", "url(" + data("Vazirmatn.woff2", "font/woff2") + ")")
    markup = """<!doctype html><html dir="rtl" lang="fa-IR"><meta charset="utf-8">
    <meta http-equiv="Content-Security-Policy" content="default-src 'none'; script-src 'unsafe-inline';
        style-src 'unsafe-inline'; font-src data:; img-src data:">
    <style>""" + css + """</style><body class="ng-site rtl ng-vazir ng-chrome">
    <script>
        const failures = [];
        window.onerror = message => failures.push(message);
        window.onunhandledrejection = event => failures.push(String(event.reason));
        const check = (v, label) => { if (!v) failures.push(label); };
        const q = s => document.querySelector(s);
        const frame = () => new Promise(resolve => setTimeout(resolve, 30));
        const rect = s => q(s).getBoundingClientRect();
        const opened = [];
        window.open = url => { opened.push(url); };
        const copied = [];
        Object.defineProperty(navigator,'clipboard',{value:{writeText: async v=>copied.push(v)}});
        document.execCommand = () => false;
        window.ngPriceFormat = {group:',',decimal:'.'};
    </script><div id="wrapper">""" + body + "</div>" + scripts + """<script>
        window.addEventListener('load',async () => {
            try {
                await document.fonts.ready;
                await frame();
                check(document.documentElement.scrollWidth <= innerWidth, 'horizontal overflow');
                """ + checks + """
            } catch(e) { failures.push(String(e)); }
            window.parent.postMessage(JSON.stringify({width:innerWidth, failures}), '*');
        });
    </script></body></html>"""
    with tempfile.TemporaryDirectory(dir="/tmp/opencode", prefix="ng-rc7-") as tmp:
        # Desktop Chrome clamps outer windows to 500px. Use a true mobile-width frame.
        index = ('<!doctype html><meta charset="utf-8"><style>body{margin:0}iframe{border:0}</style>'
                 '<body><script>onmessage=e=>document.body.dataset.smoke=e.data;</script>'
                 f'<iframe width="{width}" height="{height}" src="/component"></iframe>')
        class Fixture(BaseHTTPRequestHandler):
            def log_message(self, *args):
                pass

            def do_GET(self):
                if self.path not in ("/", "/component"):
                    self.send_error(404)
                    return
                self.send_response(200)
                self.send_header("Content-Type", "text/html;charset=utf-8")
                self.end_headers()
                self.wfile.write((index if self.path == "/" else markup).encode())
        cmd = ["google-chrome", "--headless", "--no-first-run", "--disable-background-networking",
               "--disable-sync", "--disable-extensions", "--user-data-dir=" + tmp + "/profile",
               f"--window-size={max(width, 500)},{height+20}", f"--virtual-time-budget={budget}", "--dump-dom"]
        if capture:
            cmd.append("--screenshot=" + tmp + "/capture.png")
        with HTTPServer(("127.0.0.1", 0), Fixture) as server:
            worker = Thread(target=server.serve_forever, args=(.02,))
            worker.start()
            try:
                p = subprocess.run(cmd + [f"http://127.0.0.1:{server.server_port}/"], capture_output=True, timeout=30, check=True)
            finally:
                server.shutdown()
                worker.join()
        result = re.search(r'data-smoke="([^"]+)"', p.stdout.decode())
        assert result, p.stderr.decode()[-500:]
        report = json.loads(html.unescape(result[1]))
        assert report == {"width": width, "failures": []}, report
        if capture:
            from PIL import Image
            with Image.open(Path(tmp) / "capture.png") as screen:
                screen.crop((0, 0, width, height)).save(capture)
        print(width, "px: OK")


header = """<header id="header" class="ng-mast"><div class="ng-wide ng-top">
<form class="ng-search"><button>⌕</button><input id="ng-query" type="search" placeholder="جستجو در محصولات">
<label for="ng-query">جستجو در <img class="ng-logo" width="122" height="60" src=\"""" + data(
    "wordmark.svg", "image/svg+xml") + """"></label></form><a class="ng-help">بله</a></div></header>"""

price = """<div style="font-size:23px;font-weight:bold" class="price">
<span class="woocommerce-Price-amount amount"><bdi>10, 000, 000&nbsp;<span class="woocommerce-Price-currencySymbol">تومان</span></bdi></span></div>
<span class="wc-block-formatted-money-amount">۱,۲۳۴.۵۶</span>
<input type="hidden" name="price" value="10, 000, 000">"""

share_source = (theme / "inc/product-share.php").read_text()
icons = dict(re.findall(r"'([a-z]+)'\s*=>\s*'(<[^']+)'", share_source))
assert list(icons) == ["bale", "telegram", "instagram", "twitter", "copy"]
share = '<div class="ng-product-share"><div class="ng-product-share__actions">'
for name, svg in icons.items():
    attrs = 'data-ng-share-copy="' + ("اینستاگرام" if name == "instagram" else "") + '"'
    if name not in ("instagram", "copy"):
        attrs = 'data-ng-share-intent="' + name + '"'
    share += f'<button type="button" class="ng-product-share__action" {attrs} hidden><svg viewBox="0 0 24 24">{svg}</svg></button>'
share += """</div><p class="ng-product-share__status"></p><label class="ng-product-share__manual">
پیوند مستقیم محصول<input class="ng-product-share__url" readonly dir="ltr" value="https://store.invalid/?p=42"></label></div>"""

footer_source = (theme / "template-parts/ng-footer.php").read_text()
labels = re.findall(r"<h3>([^<]+)</h3>", footer_source)
assert labels == ["صفحات پربازدید", "آخرین مقالات", "درباره ما", "مجوزها"]
sample = [
    "<a>انگشتر نقره زنانه</a><a>دستبند نقره زنانه</a><a>گردنبند نقره زنانه</a><a>نیم‌ست نقره زنانه</a>",
    "<a>نقره با روکش طلا یا طلای واقعی؟</a><a>آیا نقره برای پوست شما مناسب است؟</a><a>تشخیص نقره اصل از بدل؟</a>",
    re.search(r"<p>«نقراوی».*?</div>", footer_source, re.S).group(),
    "<a>مشاهدهٔ مجوزها در سایت اصلی نقراوی</a><a>پشتیبانی در بله</a>",
]
footer = """<footer class="footer-wrapper"><div class="ng-foot"><div class="ng-wide">""" + "".join(
    '<section><h3>' + label + '</h3>' + content + '</section>'
    for label, content in zip(labels, sample)
) + """</div></div><div class="absolute-footer dark"><div class="footer-primary">
<div class="copyright-footer">طراحی و توسعه توسط پایتونیکا</div>
<nav class="ng-footer-nav"><a>فروشگاه</a><a>بلاگ</a><a>سوالات متداول</a></nav></div></div></footer>"""
checks = """
if (innerWidth < 850) {
    const box = rect('.ng-search'), logo = rect('.ng-logo');
    check(q('.ng-logo').naturalWidth === 366 && logo.width >= 70 && getComputedStyle(q('.ng-logo')).objectFit === 'contain','logo fit');
    check(logo.left > box.left && logo.right < box.right && logo.top > box.top && logo.bottom < box.bottom,'logo clipped');
    q('#ng-query').focus();
    check(!rect('.ng-logo').width, 'logo covers input');
    q('#ng-query').blur();
}
check(q('bdi').textContent.startsWith('10٬000٬000'), 'price grouping');
check(q('input[name=price]').value === '10, 000, 000','raw form value');
const block = q('.wc-block-formatted-money-amount');
check(block.textContent === '۱٬۲۳۴.۵۶', 'decimal or Persian digits');
block.textContent = '۲, ۰۰۰';
await frame();
check(block.textContent === '۲٬۰۰۰', 'dynamic price');
const buttons = [...document.querySelectorAll('.ng-product-share__action')];
check(buttons.length===5 && buttons.every(b=>b.offsetWidth>=44 && b.offsetHeight>=44 && b.offsetTop===buttons[0].offsetTop),'share sizing');
check(buttons[0].offsetLeft > buttons[4].offsetLeft,'share ordering');
check(!opened.length && !copied.length,'unrequested share');
for (const button of buttons) { button.click(); await frame(); }
check(opened.join(',')==='bale,telegram,twitter','share intents');
check(copied.length===2 && copied.every(v=>v==='https://store.invalid/?p=42'),'copy');
navigator.clipboard.writeText = async () => { throw Error('denied'); };
buttons[2].click(); await frame();
check(!q('.ng-product-share__manual').hidden && q('.ng-product-share__status').textContent.includes('اینستاگرام'),'manual copy');
check(getComputedStyle(q('.ng-foot .ng-wide')).gridTemplateColumns.split(' ').length===(innerWidth<620 ? 1 : innerWidth<850 ? 2 : 4),'footer columns');
check(getComputedStyle(q('.ng-foot')).backgroundColor==='rgb(232, 220, 203)','footer color');
check(document.documentElement.scrollWidth<=innerWidth,'overflow after interactions');
"""

product = """<script>document.body.classList.add('single-product')</script><main id="main">
<div class="woocommerce-notices-wrapper">
<!--keep-extension-marker-->
<div class="woocommerce-message message-wrapper" role="alert">
<div class="message-container container success-color medium-text-center">
<i class="icon-checkmark"></i>
<a href="/cart/" class="button wc-forward">مشاهده سبد خرید</a>
«دستبند نقره مروارید» به سبد خرید شما اضافه شد.
</div></div></div>
<div class="ng-product-subhead"><a class="ng-product-back">→</a><strong>مشخصات محصول</strong>
<div></div><a class="ng-product-basket" href="/cart/">سبد خرید</a></div>
<div style="background:#faf7f4;min-height:1200px;padding:24px">
<div class="woocommerce-error">پیام خطای آزمایشی</div>
<div class="woocommerce-message" id="other">پیام دیگر فروشگاه</div></div></main>"""
# The supplied Flatsome parent calls wc_print_notices on flatsome_after_header,
# before <main>, without Woo's optional .woocommerce-notices-wrapper.
flatsome_product = product.replace('<main id="main">\n<div class="woocommerce-notices-wrapper">\n<!--keep-extension-marker-->', '').replace(
    '</div></div></div>\n<div class="ng-product-subhead">', '</div></div><main id="main">\n<div class="ng-product-subhead">')
assert flatsome_product.index('woocommerce-message') < flatsome_product.index('<main')
cart_checks = """
const link = q('a.wc-forward');
const fixedParent = child => {
    while (child && getComputedStyle(child).position!=='fixed') child=child.parentElement;
    return child;
};
const toast = fixedParent(link);
if (!toast) throw Error('missing floating cart action');
check(link.offsetHeight >= 44 && link.href===location.origin+'/cart/', 'floating cart link');
check(toast.querySelector('[role=status]')?.textContent.includes('اضافه شد'), 'popup text missing');
const r = toast.getBoundingClientRect();
check(r.x>=0 && r.right<=innerWidth && r.top>=rect('.ng-product-subhead').bottom && r.bottom<innerHeight,'popup placement');
check(!fixedParent(q('.woocommerce-error')) && !fixedParent(q('#other')), 'non-cart notices');
link.focus(); await new Promise(resolve=>setTimeout(resolve,8500));
check(document.activeElement===link && link.offsetWidth>0,'paused while focused');
link.dispatchEvent(new KeyboardEvent('keydown',{key:'Escape', bubbles:true}));
await new Promise(resolve=>setTimeout(resolve,400));
check(!link.offsetWidth,'dismissed on Escape');
"""

auto_check = """
check(q('.ng-cart-popup') && q('.ng-cart-popup-close').offsetWidth>=44,'popup and touch target');
check(q('.woocommerce-notices-wrapper').offsetHeight===0,'no gap');
check(q('.woocommerce-notices-wrapper').innerHTML.includes('keep-extension-marker'),'preserve extension marker');
check(getComputedStyle(q('.ng-cart-popup-status')).color==='rgb(48, 35, 39)','popup text contrast');
await new Promise(resolve=>setTimeout(resolve,7900));
check(!q('.ng-cart-popup') && q('#other') && q('.woocommerce-error'), 'auto close only success');
"""
manual_check = """
q('.ng-cart-popup-close').click();
check(!q('.ng-cart-popup') && q('.ng-product-basket').offsetHeight>=44,'close and retain basket');
"""
unrelated_check = """
check(!q('.ng-cart-popup') && q('a.wc-forward').offsetWidth>0,'unrelated success remains inline');
"""

# Simulate only the jQuery event contract, without Woo requests or a real cart.
ajax_product = product.replace('class="woocommerce-message message-wrapper"', 'class="test-notice"').replace('</main>', """
<script>
const handlers = {};
window.jQuery = () => ({on: (name, fn) => {handlers[name.split('.')[0]]=fn;}});
// Chrome virtual time can advance the whole test between compositor frames.
window.requestAnimationFrame = fn => setTimeout(() => fn(performance.now()),16);
window.cancelAnimationFrame = clearTimeout;
</script>
<div class="product-main"><form class="cart"><button type="submit" class="single_add_to_cart_button">ثبت</button></form></div>
</main>""")
ajax_check = """
const notice=q('.test-notice');
notice.className='woocommerce-message message-wrapper';
handlers.added_to_cart(null, {}, 'hash', [document.createElement('button')]);
await frame();
check(!q('.ng-cart-popup'),'unrelated button ignored');
const button=q('.single_add_to_cart_button');
handlers.added_to_cart(null, {}, 'hash', [button]);
await new Promise(resolve=>setTimeout(resolve,300));
check(document.querySelectorAll('.ng-cart-popup').length===1,'promoted AJAX success');
handlers.added_to_cart(null, {}, 'hash', [button]);
await frame();
check(document.querySelectorAll('.ng-cart-popup').length===1,'no duplicate');
"""
flatsome_ajax_check = """
q('.test-notice').remove();
const button=q('.single_add_to_cart_button');
handlers.added_to_cart(null, {}, 'hash', [button]);
await new Promise(resolve=>setTimeout(resolve,300));
const link = q('.ng-cart-popup a.wc-forward');
check(link?.href===location.origin+'/cart/' && q('.ng-cart-popup-status')?.textContent.trim(),'Flatsome event without markup');
handlers.added_to_cart(null, {}, 'hash2', [button]);
await new Promise(resolve=>setTimeout(resolve,300));
check(document.querySelectorAll('.ng-cart-popup').length===1,'subsequent add replaces popup');
"""

if __name__ == "__main__":
    for size in (320, 360, 390, 480, 768, 849, 850, 1440):
        run(header + '<main style="padding:16px">' + price + share + '</main>' + footer, checks, size)
    for size in (320, 390, 849, 1440):
        run(product, cart_checks, size, budget=12000)
        run(flatsome_product, cart_checks, size, budget=12000)
    run(product, auto_check)
    run(product, manual_check)
    run(product.replace("به سبد خرید شما اضافه شد.", "در فهرست ذخیره شد."), unrelated_check)
    run(product.replace('href="/cart/"', 'href="/elsewhere/"', 1), unrelated_check)
    subhead = re.search(r'<div class="ng-product-subhead">.*?</a></div>', product, re.S).group()
    run(subhead + product.replace(subhead, '').replace('href="/cart/"', 'href="/elsewhere/"', 1), unrelated_check)
    run(ajax_product, ajax_check, budget=1500)
    run(ajax_product, flatsome_ajax_check, budget=1500)
