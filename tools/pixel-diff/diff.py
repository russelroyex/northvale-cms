#!/usr/bin/env python3
"""
Pixel comparison: original static HTML vs the Laravel-rendered page.

  python3 diff.py --src <html dir> --base http://127.0.0.1:8010 --theme corporate-classic \
      --pairs "home-01.html=/,home-01-about-us.html=/about-us" --widths 1440,1024,768,390 --out <dir>

Both sides load the same self-hosted fonts, run with a frozen clock, have reveal animations completed,
and are captured full-page. Reports the % of pixels that differ (per-channel tolerance 16).
"""
import argparse, asyncio, os, json
from playwright.async_api import async_playwright
from PIL import Image, ImageChops

PUBLIC_DIR = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', 'public')

FREEZE_CSS = """
*,*::before,*::after{transition:none!important;animation:none!important;caret-color:transparent!important}
.nv-reveal{opacity:1!important;transform:none!important}
.nv-preloader{display:none!important}
[data-par]{transform:none!important;translate:none!important}
[data-expand]{clip-path:none!important}
#nv-cust,.nv-cust,[id^="nv-cust"]{display:none!important}
"""

async def prep(page, url, width, fonts_css, laravel_base):
    async def route(r):
        u = r.request.url
        if 'fonts.googleapis.com' in u:
            return await r.fulfill(body=fonts_css, content_type='text/css')
        if u.endswith('.woff2') and '/themes/' in u and u.startswith(laravel_base):
            local = os.path.join(PUBLIC_DIR, u[len(laravel_base) + 1:].split('?')[0])
            return await r.fulfill(path=local, headers={'Access-Control-Allow-Origin': '*', 'Content-Type': 'font/woff2'})
        if 'theme-customizer.js' in u or 'fonts.gstatic' in u:
            return await r.fulfill(body='', content_type='application/javascript')
        if 'openstreetmap' in u:
            return await r.fulfill(body='<html><body style="background:#ddd"></body></html>', content_type='text/html')
        await r.continue_()
    await page.route('**/*', route)
    await page.clock.install(time=1767225600000)
    await page.clock.pause_at(1767225601000)
    await page.goto(url, wait_until='load')
    await page.add_style_tag(content=FREEZE_CSS)
    h = await page.evaluate('document.body.scrollHeight')
    y = 0
    while y < h:
        await page.evaluate(f'window.scrollTo(0,{y})')
        await page.clock.run_for(120)
        y += 700
    await page.evaluate('window.scrollTo(0,0)')
    await page.clock.run_for(3000)
    await page.evaluate("document.querySelectorAll('.nv-reveal').forEach(e=>e.classList.add('nv-in'))")
    await page.evaluate("document.querySelectorAll('img[loading=lazy]').forEach(i=>{i.loading='eager'})")
    await page.evaluate("Promise.all([...document.images].map(i=>i.complete?1:new Promise(r=>{i.onload=i.onerror=r;setTimeout(r,8000)})))")
    await page.evaluate("document.fonts.ready")
    await page.wait_for_timeout(300)

def compare(a, b, out):
    A = Image.open(a).convert('RGB'); B = Image.open(b).convert('RGB')
    w, h = max(A.width, B.width), max(A.height, B.height)
    A2 = Image.new('RGB', (w, h), (255, 0, 255)); A2.paste(A, (0, 0))
    B2 = Image.new('RGB', (w, h), (255, 0, 255)); B2.paste(B, (0, 0))
    d = ImageChops.difference(A2, B2).convert('L').point(lambda v: 255 if v > 16 else 0)
    n = sum(d.histogram()[255:])
    pct = 100.0 * n / (w * h)
    if n:
        red = Image.new('RGB', (w, h), (255, 0, 0))
        vis = Image.composite(red, Image.blend(A2, B2, 0.5), d)
        vis.save(out)
    return pct, (A.width, A.height), (B.width, B.height), d.getbbox()

async def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--src', required=True); ap.add_argument('--base', required=True); ap.add_argument('--theme', required=True)
    ap.add_argument('--pairs', required=True); ap.add_argument('--widths', default='1440,1024,768,390'); ap.add_argument('--out', required=True)
    a = ap.parse_args()
    os.makedirs(a.out, exist_ok=True)
    import urllib.request
    fonts_css = urllib.request.urlopen(f'{a.base}/themes/{a.theme}/css/fonts.css').read().decode().replace('url(/themes', f'url({a.base}/themes')
    results = []
    async with async_playwright() as p:
        b = await p.chromium.launch()
        for pair in a.pairs.split(','):
            orig, path = pair.split('=')
            for w in [int(x) for x in a.widths.split(',')]:
                shots = []
                for kind, url in (('orig', 'file://' + os.path.abspath(os.path.join(a.src, orig))), ('cms', a.base + path)):
                    ctx = await b.new_context(viewport={'width': w, 'height': 900}, device_scale_factor=1)
                    page = await ctx.new_page()
                    await prep(page, url, w, fonts_css, a.base)
                    f = os.path.join(a.out, f'{orig[:-5]}-{w}-{kind}.png')
                    await page.screenshot(path=f, full_page=True)
                    shots.append(f)
                    await ctx.close()
                pct, sa, sb, bbox = compare(shots[0], shots[1], os.path.join(a.out, f'{orig[:-5]}-{w}-DIFF.png'))
                results.append({'page': orig, 'width': w, 'diff_pct': round(pct, 3), 'orig_size': sa, 'cms_size': sb, 'bbox': bbox})
                print(f'{orig:30s} {w:5d}px  diff {pct:7.3f}%  orig {sa} cms {sb} bbox {bbox}', flush=True)
        await b.close()
    json.dump(results, open(os.path.join(a.out, 'results.json'), 'w'), indent=1)

asyncio.run(main())
