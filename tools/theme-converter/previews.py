#!/usr/bin/env python3
"""
Theme previews from the source HTML:
  public/themes/<slug>/preview.jpg              theme card image (top of the home page)
  public/themes/<slug>/previews/<type>.jpg      one thumbnail per section type (Add section library)

  python3 previews.py --src <html dir> --theme-dir resources/themes/<slug> --public public/themes/<slug>
"""
import argparse, asyncio, json, os, io
from playwright.async_api import async_playwright
from PIL import Image

FREEZE = """*,*::before,*::after{transition:none!important;animation:none!important}
.nv-reveal{opacity:1!important;transform:none!important}.nv-preloader{display:none!important}
#nv-cust,[id^="nv-cust"]{display:none!important}"""

async def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--src', required=True); ap.add_argument('--theme-dir', required=True); ap.add_argument('--public', required=True)
    a = ap.parse_args()
    m = json.load(open(os.path.join(a.theme_dir, 'theme.json')))
    fonts_css = open(os.path.join(a.public, 'css', 'fonts.css')).read()
    fonts_dir = os.path.join(a.public, 'fonts')
    os.makedirs(os.path.join(a.public, 'previews'), exist_ok=True)
    done = set()
    async with async_playwright() as p:
        b = await p.chromium.launch()
        for key, page in m['pages'].items():
            ctx = await b.new_context(viewport={'width': 1440, 'height': 900})
            pg = await ctx.new_page()
            async def route(r):
                u = r.request.url
                if 'fonts.googleapis.com' in u:
                    return await r.fulfill(body=fonts_css.replace("url(/themes/" + m['slug'] + "/fonts/", "url(https://nv.local/fonts/"), content_type='text/css')
                if u.startswith('https://nv.local/fonts/'):
                    return await r.fulfill(path=os.path.join(fonts_dir, u.rsplit('/', 1)[1]), headers={'Access-Control-Allow-Origin': '*', 'Content-Type': 'font/woff2'})
                if 'theme-customizer.js' in u:
                    return await r.fulfill(body='', content_type='application/javascript')
                if 'openstreetmap' in u:
                    return await r.fulfill(body='<html><body style="background:#e5e3df"></body></html>', content_type='text/html')
                await r.continue_()
            await pg.route('**/*', route)
            await pg.goto('file://' + os.path.abspath(os.path.join(a.src, page['file'])), wait_until='load')
            await pg.add_style_tag(content=FREEZE)
            await pg.evaluate("document.querySelectorAll('img[loading=lazy]').forEach(i=>i.loading='eager')")
            await pg.evaluate("Promise.all([...document.images].map(i=>i.complete?1:new Promise(r=>{i.onload=i.onerror=r;setTimeout(r,6000)})))")
            await pg.evaluate("document.fonts.ready"); await pg.wait_for_timeout(600)
            if key == 'home':
                png = await pg.screenshot()
                im = Image.open(io.BytesIO(png)).convert('RGB').resize((1200, 750), Image.LANCZOS)
                im.save(os.path.join(a.public, 'preview.jpg'), quality=82)
            blocks = await pg.query_selector_all('.page__div > *:not(header):not(footer):not(a[aria-label="Back to top"])')
            for el, t in zip(blocks, page['sections']):
                if t in done:
                    continue
                box = await el.bounding_box()
                if not box or box['height'] < 8:
                    continue
                # bring the block's top to the top of the viewport, let count-ups finish, hide the fixed header
                await pg.add_style_tag(content='.page__div > header{visibility:hidden!important}')
                await pg.evaluate('(el) => window.scrollTo(0, el.getBoundingClientRect().top + window.scrollY)', el)
                await pg.wait_for_timeout(1700)
                r = await pg.evaluate('(el) => { const b = el.getBoundingClientRect(); return [Math.max(0, b.top), Math.min(innerHeight, b.bottom)] }', el)
                h = max(8, min(900, int(r[1] - r[0])))
                png = await pg.screenshot(clip={'x': 0, 'y': r[0], 'width': 1440, 'height': h})
                im = Image.open(io.BytesIO(png)).convert('RGB')
                im = im.crop((0, 0, im.width, min(im.height, int(im.width * 0.62))))
                im.thumbnail((720, 540), Image.LANCZOS)
                im.save(os.path.join(a.public, 'previews', t + '.jpg'), quality=80)
                done.add(t)
            await ctx.close()
        await b.close()
    print(f"{m['slug']}: preview + {len(done)} section thumbnails")

asyncio.run(main())
