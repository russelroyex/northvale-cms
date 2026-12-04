#!/usr/bin/env python3
"""
Suggest theme.json "bindings" for a converted theme: which repeatable groups should show content-module
records (blog posts, team, FAQ, services…) and how item fields map to record fields.

  python3 suggest_bindings.py resources/themes/<slug>            # print suggestions
  python3 suggest_bindings.py resources/themes/<slug> --write    # merge into theme.json (existing bindings win)

Heuristics use the section name and the sample values of the first item (dates, "min read", numbers,
person names, quotes…). Always review the result: open each bound section in the admin and preview it.
"""
import json, os, re, sys

MONTHS = r'(?:Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Sept|Oct|Nov|Dec)[a-z]*'
DATE_PATTERNS = [
    (re.compile(r'\b' + MONTHS + r' \d{1,2}, \d{4}\b', re.I), lambda s: ('F j, Y' if len(s.split()[0]) > 4 else ('M j, Y' if re.search(r' [1-9],', s) else 'M d, Y'))),
    (re.compile(r'\b\d{1,2} ' + MONTHS + r' \d{4}\b', re.I), lambda s: 'j M Y' if len(s.split()[1]) <= 4 else 'j F Y'),
    (re.compile(r'\b' + MONTHS + r' \d{4}\b', re.I), lambda s: 'M Y' if len(s.split()[0]) <= 4 else 'F Y'),
    (re.compile(r'\b\d{4}-\d{2}-\d{2}\b'), lambda s: 'Y-m-d'),
]
READ = re.compile(r'\b(\d+)(\s*)(min read|minute read|min|mins)\b', re.I)
NUMBER = re.compile(r'^[\s$€£+]*\d[\d.,]*\s*(%|x|×|k|m|bn|b|\+|m\+|k\+|pts)?\+?$', re.I)
PERSON = re.compile(r"^[A-Z][a-z'’\-]+(?: [A-Z][a-zA-Z'’\-\.]*[a-z][a-zA-Z'’\-\.]*){1,3}$")
INDEX = re.compile(r'^(\(\s*)?0?\d{1,2}(\s*\))?\.?$')
INDEX_TOTAL = re.compile(r'^0?\d{1,2}\s*/\s*0?\d{1,2}$')

SOURCES = [
    ('faqs', ['faq', 'question']),
    ('posts', ['journal', 'blog', 'article', 'insight', 'related', 'news', 'post', 'featured', 'reading']),
    ('testimonials', ['testimonial', 'voices', 'review', 'quote']),
    ('team', ['team', 'leader', 'people', 'partner']),
    ('clients', ['client', 'logo', 'brands', 'trusted']),
    ('offices', ['office', 'location']),
    ('process', ['process', 'step', 'approach', 'how-we']),
    ('case_studies', ['case', 'portfolio', 'work', 'project']),
    ('services', ['service', 'capabilit', 'practice', 'what-we', 'expertise', 'offer', 'deliverable']),
    ('stats', ['number', 'stat', 'result', 'metric', 'fact', 'impact']),
]


def source_for(section_type, fields, items):
    t = section_type.lower()
    if re.search(r'article-(body|header)|article-section|__', t):
        return None   # single-article layouts are bound to the post being viewed, not to a list
    kinds = [f['kind'] for f in fields]
    imgs = kinds.count('image')
    texts = [f for f in fields if f['kind'] in ('text', 'textarea')]
    # logo strips: image (+alt, +name) only
    if imgs >= 1 and len(texts) <= 1 and 'link' not in kinds and len(items) >= 4:
        if any(k in t for k in ['client', 'logo', 'brand', 'trusted', 'numbers', 'partner']) or len(items) >= 6:
            return 'clients'
    for src, keys in SOURCES:
        if any(k in t for k in keys):
            return src
    return None


def is_upper(s):
    return bool(re.search('[A-Z]', s)) and s.upper() == s


def tpl_text(s):
    """Turn a sample like '8 min read · Oct 2026' into '{read_minutes} min read · {date|date:M Y}'."""
    out = s
    found = False
    for rx, fmt in DATE_PATTERNS:
        m = rx.search(out)
        if m:
            f = fmt(m.group(0))
            up = '|upper' if is_upper(m.group(0)) else ''
            out = out[:m.start()] + '{date|date:' + f + up + '}' + out[m.end():]
            found = True
            break
    m = READ.search(out)
    if m:
        out = out[:m.start()] + '{read_minutes}' + m.group(2) + m.group(3) + out[m.end():]
        found = True
    return out if found else None


def map_posts(fields, item):
    m = {}
    texts = []
    for f in fields:
        k, v = f['k'], item.get(f['k'])
        if f['kind'] == 'link':
            m[k] = 'url'
        elif f['kind'] == 'image':
            m[k] = 'image'
        elif f['kind'] == 'alt':
            m[k] = 'image_alt'
        elif f['kind'] in ('text', 'textarea') and isinstance(v, str):
            texts.append((f, v))
    rest = []
    for f, v in texts:
        t = tpl_text(v)
        if t:
            m[f['k']] = t
        else:
            rest.append((f, v))
    if rest:
        title = max(rest, key=lambda x: len(x[1]) + (200 if x[0]['kind'] == 'textarea' and len(rest) > 2 else 0))
        # longest non-textarea = title, textarea = excerpt
        tas = [x for x in rest if x[0]['kind'] == 'textarea']
        tis = [x for x in rest if x[0]['kind'] != 'textarea']
        if tis:
            heads = [x for x in tis if x[0].get('label', '').startswith('Heading')]
            title = heads[0] if heads else max(tis, key=lambda x: len(x[1]))
            m[title[0]['k']] = 'title'
        for f, v in tas:
            m[f['k']] = 'excerpt'
        for f, v in tis:
            if f['k'] in m:
                continue
            if len(v) <= 24 and not re.search(r'\d', v) and v.lower() not in ('read more', 'read article', 'read'):
                m[f['k']] = 'category' + ('|upper' if is_upper(v) else '')
            elif PERSON.match(v):
                m[f['k']] = 'author'
    return m


def map_team(fields, item):
    m = {}
    for f in fields:
        k, v = f['k'], item.get(f['k'])
        if f['kind'] == 'image':
            m[k] = 'photo'
        elif f['kind'] == 'alt':
            m[k] = 'name'
        elif f['kind'] == 'group':
            sub = item.get(k) or []
            if sub and all('a1' in s for s in sub) and any(isinstance(s.get('t1'), str) for s in sub):
                m[k] = {'each': 'socials', 'map': {'a1': 'url', 't1': 'label'}}
        elif f['kind'] in ('text', 'textarea') and isinstance(v, str):
            if PERSON.match(v) and 'name' not in [x for x in m.values() if isinstance(x, str) and not x.startswith('photo')][:0] and not any(val == 'name' for kk, val in m.items() if kk.startswith('t')):
                m[k] = 'name'
            elif f['kind'] == 'textarea' or len(v) > 60:
                m[k] = 'bio'
            elif len(v) <= 50:
                m[k] = 'role' + ('|upper' if is_upper(v) else '')
    return m


def map_testimonials(fields, item):
    m = {}
    for f in fields:
        k, v = f['k'], item.get(f['k'])
        if f['kind'] == 'image':
            m[k] = 'photo'
        elif f['kind'] == 'alt':
            m[k] = 'author'
        elif f['kind'] in ('text', 'textarea') and isinstance(v, str):
            s = v.strip()
            if len(s) > 50 or f['kind'] == 'textarea':
                if s.startswith(('“', '"')) and s.endswith(('”', '"')):
                    m[k] = '“{quote}”'
                else:
                    m[k] = 'quote'
            elif PERSON.match(s) and 'author' not in [x for kk, x in m.items() if kk.startswith('t')]:
                m[k] = 'author'
            elif ' · ' in s or ', ' in s:
                m[k] = 'role_company' + ('|upper' if is_upper(s) else '')
            elif not re.search(r'\d', s):
                m[k] = 'role_company' + ('|upper' if is_upper(s) else '')
    return m


def map_simple(fields, item, rules):
    m = {}
    for f in fields:
        k, v = f['k'], item.get(f['k'])
        r = rules(f, v, m)
        if r:
            m[k] = r
    return m


def map_services(fields, item):
    def rule(f, v, m):
        if f['kind'] == 'link':
            return 'url' if isinstance(v, str) and '/services/' in v else None
        if f['kind'] == 'image':
            return 'image'
        if f['kind'] == 'alt':
            return 'image_alt'
        if f['kind'] == 'group':
            sub = item.get(f['k']) or []
            if sub and all(set(x.keys()) - {'v1', 'v2', 'v3', 'v4'} == {'t1'} for x in sub):
                return {'each': 'features', 'map': {'t1': '$'}}
            return None
        if not isinstance(v, str):
            return None
        s = v.strip()
        if INDEX_TOTAL.match(s):
            return '{index|pad:2} / {total|pad:2}'
        if INDEX.match(s):
            return '{index|pad:2}' if s[:1] == '0' else ('{index}' if s.isdigit() else None)
        if s.lower() in ('learn more', 'read more', 'discover', 'view service', 'explore', 'details', 'more'):
            return None
        if NUMBER.match(s):
            return 'stat_value'
        if f['kind'] == 'textarea' or len(s) > 70:
            return 'summary'
        if f.get('label', '').startswith('Heading') and 'title' not in m.values():
            return 'title'
        has_heading = any(x is not f and x.get('label', '').startswith('Heading') for x in fields)
        if 'title' not in m.values() and not has_heading:
            return 'title'
        if 'stat_value' in m.values() and 'stat_label' not in [x.split('|')[0] for x in m.values() if isinstance(x, str)]:
            return 'stat_label' + ('|upper' if is_upper(s) else '')
        if 'tagline' not in [x.split('|')[0] for x in m.values() if isinstance(x, str)]:
            return 'tagline' + ('|upper' if is_upper(s) else '')
        return None
    return map_simple(fields, item, rule)


def map_process(fields, item):
    def rule(f, v, m):
        if not isinstance(v, str):
            return None
        s = v.strip()
        if INDEX.match(s):
            return '{index|pad:2}' if s[:1] == '0' else '{index}'
        if f['kind'] == 'textarea' or len(s) > 60:
            return 'description'
        if 'title' not in m.values():
            return 'title'
        return 'duration' + ('|upper' if is_upper(s) else '')
    return map_simple(fields, item, rule)


def map_stats(fields, item):
    def rule(f, v, m):
        if not isinstance(v, str):
            return None
        s = v.strip()
        if NUMBER.match(s) and 'value' not in m.values():
            return 'value'
        base = [x.split('|')[0] for x in m.values() if isinstance(x, str)]
        if 'value' not in base:
            return 'description' + ('|upper' if is_upper(s) else '')   # caption above the number
        if 'label' not in base:
            return 'label' + ('|upper' if is_upper(s) else '')
        return 'description' + ('|upper' if is_upper(s) else '')
    return map_simple(fields, item, rule)


def map_faqs(fields, item):
    def rule(f, v, m):
        if not isinstance(v, str):
            return None
        s = v.strip()
        if INDEX.match(s):
            return '{index|pad:2}' if s[:1] == '0' else '{index}'
        if s.endswith('?') or ('question' not in m.values() and f['kind'] != 'textarea'):
            return 'question'
        return 'answer'
    return map_simple(fields, item, rule)


def map_clients(fields, item):
    def rule(f, v, m):
        if f['kind'] == 'image':
            return 'logo'
        if f['kind'] == 'alt':
            return 'name'
        if f['kind'] == 'link':
            return 'url'
        if isinstance(v, str) and f['kind'] == 'text':
            return 'name'
        return None
    return map_simple(fields, item, rule)


def map_cases(fields, item):
    def rule(f, v, m):
        if f['kind'] == 'image':
            return 'image'
        if f['kind'] == 'alt':
            return 'image_alt'
        if f['kind'] == 'link':
            return None
        if not isinstance(v, str):
            return None
        s = v.strip()
        if INDEX.match(s):
            return '{index|pad:2}' if s[:1] == '0' else '{index}'
        if re.match(r'^[A-Z &]+ · \d{4}$', s):
            return '{industry|upper} · {year}'
        if re.match(r'^\d{4}$', s):
            return 'year'
        mm = re.match(r'^([+\-$€£]?[\d.,]+\s*(?:%|x|M|K|B|pts|\+)?\+?)\s+(.+)$', s)
        if mm and len(s) < 40:
            return '{result_value} {result_label}'
        if NUMBER.match(s):
            return 'result_value'
        if f['kind'] == 'textarea' or len(s) > 60:
            return 'summary'
        if 'client' not in [x.split('|')[0] for x in m.values() if isinstance(x, str)] and len(s) < 40:
            return 'client' + ('|upper' if is_upper(s) else '')
        if 'result_value' in m.values():
            return 'result_label' + ('|upper' if is_upper(s) else '')
        if 'industry' not in [x.split('|')[0] for x in m.values() if isinstance(x, str)] and len(s) < 30:
            return 'industry' + ('|upper' if is_upper(s) else '')
        return 'summary'
    return map_simple(fields, item, rule)


def map_offices(fields, item):
    def rule(f, v, m):
        if f['kind'] == 'image':
            return 'image'
        if f['kind'] == 'alt':
            return 'image_alt'
        if f['kind'] == 'link':
            return 'phone_link' if isinstance(v, str) and v.startswith('tel:') else ('email_link' if isinstance(v, str) and v.startswith('mailto:') else None)
        if not isinstance(v, str):
            return None
        s = v.strip()
        if re.match(r'^\+?[\d\s().\-]{7,}$', s):
            return 'phone'
        if '@' in s:
            return 'email'
        if re.search(r'\d', s) and (',' in s or len(s) > 25):
            return 'address'
        if re.search(r'(MON|TUE|WED|THU|FRI|SAT|SUN|\d{1,2}[–-]\d{1,2})', s, re.I):
            return 'hours' + ('|upper' if is_upper(s) else '')
        if 'city' not in m.values() and not is_upper(s):
            return 'city'
        return 'label' + ('|upper' if is_upper(s) else '')
    return map_simple(fields, item, rule)


MAPPERS = {'posts': map_posts, 'team': map_team, 'testimonials': map_testimonials, 'services': map_services, 'process': map_process,
           'stats': map_stats, 'faqs': map_faqs, 'clients': map_clients, 'case_studies': map_cases, 'offices': map_offices}


def suggest(tdir):
    seed = json.load(open(os.path.join(tdir, 'seed', 'content.json')))
    out = {}
    seen = set()
    for page in seed['pages']:
        for s in page['sections']:
            t = s['type']
            if t in seen:
                continue
            seen.add(t)
            sch = json.load(open(os.path.join(tdir, 'schema', t + '.json')))
            for f in sch['fields']:
                if f['kind'] != 'group' or f.get('hidden'):
                    continue
                items = s['content'].get(f['k']) or []
                if len(items) < 2:
                    continue
                src = source_for(t, f['fields'], items)
                if not src:
                    continue
                if src == 'team' and 'people' in t:
                    src = 'team_all'
                mapper = MAPPERS['team' if src == 'team_all' else src]
                mp = mapper(f['fields'], items[0])
                if not mp:
                    continue
                b = {'source': src, 'map': mp}
                if src == 'posts':
                    b['exclude_featured'] = True
                    if 'related' in t:
                        b['source'] = 'related_posts'
                    if t.startswith('articles') or t.endswith('articles-section'):
                        b['paginate'] = True
                    b['limit'] = len(items)
                if src == 'clients':
                    names = [i.get(next((k for k, v in mp.items() if v == 'name'), ''), '') for i in items]
                    half = len(names) // 2
                    if half and names[:half] == names[half:]:
                        b['repeat'] = 2
                if src in ('team', 'team_all', 'testimonials', 'case_studies', 'services') and len(items) <= 6:
                    b['limit'] = len(items)
                out.setdefault(t, {})[f['k']] = b
    return out


if __name__ == '__main__':
    tdir = sys.argv[1]
    sug = suggest(tdir)
    if '--write' in sys.argv:
        p = os.path.join(tdir, 'theme.json')
        m = json.load(open(p))
        cur = m.get('bindings', {})
        for t, groups in sug.items():
            for k, b in groups.items():
                cur.setdefault(t, {}).setdefault(k, b)
        m['bindings'] = cur
        json.dump(m, open(p, 'w'), indent=1, ensure_ascii=False)
    print(json.dumps(sug, indent=1, ensure_ascii=False))
