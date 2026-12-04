#!/usr/bin/env python3
"""
Copy updated CSS / JS from the source HTML folder into every installed theme, without touching any
content, sections or settings. Use it when only the stylesheets or scripts of the HTML changed.
(When the HTML markup itself changed, re-run convert.py for that theme instead.)

  python3 tools/theme-converter/sync_assets.py --src /path/to/html [--themes corporate-classic,swiss-studio] [--dry-run]

Copies, per theme: every assets/css/* file listed in theme.json "css" (except the generated fonts.css and
responsive.css) and assets/js/main.js (with the static "fake submit" form block removed, as convert.py does).
"""
import argparse, filecmp, json, os, re, shutil, sys
sys.path.insert(0, os.path.dirname(__file__))
import svgmeta

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
FORM_BLOCK = re.compile(r"\n  /\* Forms: prevent reload, show a confirmation \*/.*?\n  \}\);\n", re.S)

ap = argparse.ArgumentParser()
ap.add_argument('--src', required=True)
ap.add_argument('--themes', default='')
ap.add_argument('--dry-run', action='store_true')
a = ap.parse_args()

tdir = os.path.join(ROOT, 'resources', 'themes')
slugs = [s for s in a.themes.split(',') if s] or sorted(d for d in os.listdir(tdir) if os.path.exists(os.path.join(tdir, d, 'theme.json')))
js_src = os.path.join(a.src, 'assets', 'js', 'main.js')
js = open(js_src, encoding='utf-8').read() if os.path.exists(js_src) else None
if js is not None:
    js, n = FORM_BLOCK.subn('\n', js)
    if not n:
        print('! main.js: the static form block was not found; check that forms still post to the CMS')

for slug in slugs:
    m = json.load(open(os.path.join(tdir, slug, 'theme.json'), encoding='utf-8'))
    pub = os.path.join(ROOT, 'public', 'themes', slug)
    rels = sorted({p.split(f'themes/{slug}/css/', 1)[1] for kind in m.get('css', {}).values() for p in kind})
    changed = []
    for rel in rels:
        if rel in ('fonts.css', 'responsive.css'):
            continue
        s, d = os.path.join(a.src, 'assets', 'css', rel), os.path.join(pub, 'css', rel)
        if os.path.exists(s) and not (os.path.exists(d) and svgmeta.dedupe_data_uris(svgmeta.strip(open(s, encoding='utf-8').read())) == open(d, encoding='utf-8').read()):
            changed.append('css/' + rel)
            if not a.dry_run:
                os.makedirs(os.path.dirname(d), exist_ok=True)
                shutil.copy(s, d)
                svgmeta.clean_file(d)          # drop SVG <metadata> from inline icons
                svgmeta.dedupe_file(d)         # share repeated icons in CSS variables
    if js is not None:
        d = os.path.join(pub, 'js', 'main.js')
        if not os.path.exists(d) or open(d, encoding='utf-8').read() != js:
            changed.append('js/main.js')
            if not a.dry_run:
                open(d, 'w', encoding='utf-8').write(js)
    print(f'{slug}: ' + (', '.join(changed) if changed else 'up to date') + (' (dry run)' if a.dry_run and changed else ''))
