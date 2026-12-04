#!/usr/bin/env python3
"""Print every section's fields and repeatable groups with sample values (helps writing theme.json bindings).
   python3 inspect_theme.py resources/themes/<slug> [section-type ...]"""
import json, sys, os
tdir = sys.argv[1]; only = set(sys.argv[2:])
seed = json.load(open(os.path.join(tdir, 'seed', 'content.json')))
seen = set()
def show(fields, content, ind):
    for f in fields:
        k = f['k']
        if f['kind'] == 'group':
            items = content.get(k) or []
            print(f"{ind}{k} GROUP x{len(items)} {'(hidden)' if f.get('hidden') else ''}")
            if items:
                show(f['fields'], items[0], ind + '    ')
        else:
            v = content.get(k)
            print(f"{ind}{k:4} {f['kind']:9} {str(v)[:90]!r}")
for p in seed['pages']:
    for s in p['sections']:
        t = s['type']
        if t in seen or (only and t not in only):
            continue
        seen.add(t)
        sch = json.load(open(os.path.join(tdir, 'schema', t + '.json')))
        print(f"\n### {t}  [{p['key']}]")
        show(sch['fields'], s['content'], '  ')
