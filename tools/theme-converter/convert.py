#!/usr/bin/env python3
"""
HTML → CMS theme converter.

Turns a folder of static HTML pages into a CMS theme for this Laravel app:

  resources/themes/<slug>/theme.json          manifest (pages, section order, chrome, fonts, css)
  resources/themes/<slug>/sections/*.blade.php one Blade template per section type
  resources/themes/<slug>/schema/*.json        admin field schema per section type
  resources/themes/<slug>/seed/*.json          original content per page (seeded into the DB)
  resources/themes/<slug>/chrome/*.blade.php   header / footer / back-to-top / preloader
  public/themes/<slug>/...                     css, js, fonts (images go to the media library)

Every text node, link, image, alt text, placeholder and embed URL becomes an editable field.
Runs of repeated sibling elements (cards, list rows, logos, links) become repeatable groups that
can be added to, removed and reordered in the admin. Per-item differences in inline style/class
are stored as hidden values so the output is identical to the source HTML.

Usage:
  python3 convert.py --src <html dir> --prefix home-01 --slug corporate-classic \
      --name "Corporate Classic" --out <laravel root> [--legal privacy-policy,terms-of-service,cookie-policy]
"""
import argparse, copy, json, os, re, shutil, sys, hashlib, signal
signal.signal(signal.SIGPIPE, signal.SIG_DFL)
from bs4 import BeautifulSoup, NavigableString, Comment, Tag

M0, M1 = '', ''          # marker delimiters
SKIP_TAGS = {'script', 'style', 'noscript'}
CONTENT_ATTRS = {'a': ['href'], 'img': ['src', 'alt'], 'iframe': ['src'], 'input': ['placeholder'],
                 'textarea': ['placeholder'], 'video': ['src', 'poster'], 'source': ['src']}
STATE_CLASS = re.compile(r'^(on|active|current|selected|open|is-.*|has-.*|nv-in|[a-z]{1,4}\d+)$')
ALNUM = re.compile(r'[^\W_]', re.UNICODE)

PAGE_TYPES = [  # suffix in file name -> (page key, slug, title)
    ('about-us', 'about', 'about-us', 'About Us'),
    ('team', 'team', 'team', 'Team'),
    ('service-details', 'service', None, 'Service Details'),
    ('services', 'services', 'services', 'Services'),
    ('case-studies', 'portfolio', 'portfolio', 'Portfolio'),
    ('portfolio', 'portfolio', 'portfolio', 'Portfolio'),
    ('blog-details', 'post', None, 'Blog Details'),
    ('blog', 'blog', 'blog', 'Blog'),
    ('contact', 'contact', 'contact', 'Contact'),
]
LEGAL = {'privacy-policy': 'Privacy Policy', 'terms-of-service': 'Terms of Service', 'cookie-policy': 'Cookie Policy'}


class Markers:
    def __init__(self):
        self.map = {}
        self.n = 0

    def new(self, blade):
        self.n += 1
        k = f'{M0}{self.n}{M1}'
        self.map[k] = blade
        return k


# ---------------------------------------------------------------- helpers
def children_for_align(el):
    out = []
    for c in el.children:
        if isinstance(c, Comment):
            continue
        if isinstance(c, NavigableString):
            if c.strip():
                out.append(c)
        elif isinstance(c, Tag):
            out.append(c)
    return out


def cls_tokens(el):
    return [c for c in el.get('class', []) if not STATE_CLASS.match(c)]


_sig_cache = {}
_inner_cache = {}


def style_props(el):
    """For class-less elements, the inline style property names stand in for a class."""
    if cls_tokens(el) or not el.get('style'):
        return ''
    props = sorted({p.split(':', 1)[0].strip().lower() for p in el['style'].split(';') if ':' in p})
    return '{' + ','.join(props) + '}'


def norm_cls(el):
    """Class tokens with numeric BEM suffixes removed (card-specific icon classes etc.)."""
    return [re.sub(r'-\d+$', '', c) for c in cls_tokens(el)]


def _children_sig(node):
    parts = []
    for c in children_for_align(node):
        cs = inner_sig(c)
        if parts and parts[-1] in (cs, cs + '*'):
            parts[-1] = cs + '*'
        else:
            parts.append(cs)
    return '[' + ','.join(parts) + ']'


def inner_sig(node):
    """Structure signature used for descendants: tolerant to numbered class suffixes."""
    if isinstance(node, NavigableString):
        return 'T'
    key = id(node)
    if key in _inner_cache:
        return _inner_cache[key]
    if node.name in SKIP_TAGS or node.name == 'svg' and not node.find(['text', 'textpath']):
        inner = hashlib.md5(str(node).encode()).hexdigest()[:8] if node.name in SKIP_TAGS else 'svg'
        s = f'{node.name}<{inner}>'
    else:
        s = node.name + '.' + '.'.join(norm_cls(node)) + style_props(node) + _children_sig(node)
    _inner_cache[key] = s
    return s


def sig(node):
    """Signature of a sibling: its own classes must match exactly; descendants are compared tolerantly."""
    if isinstance(node, NavigableString):
        return 'T'
    key = id(node)
    if key in _sig_cache:
        return _sig_cache[key]
    if node.name in SKIP_TAGS or node.name == 'svg' and not node.find(['text', 'textpath']):
        s = inner_sig(node)
    else:
        s = node.name + '.' + '.'.join(cls_tokens(node)) + style_props(node) + _children_sig(node)
    _sig_cache[key] = s
    return s


def runs(el):
    """Split aligned children into runs of identical signature."""
    out = []
    for c in children_for_align(el):
        s = sig(c)
        if out and out[-1][0] == s:
            out[-1][1].append(c)
        else:
            out.append([s, [c]])
    return out


def has_content(node):
    if isinstance(node, NavigableString):
        return bool(ALNUM.search(str(node)))
    if node.name in SKIP_TAGS:
        return False
    if node.name in CONTENT_ATTRS:
        return True
    if node.find(list(CONTENT_ATTRS.keys())):
        return True
    return any(ALNUM.search(t) for t in node.find_all(string=True) if not isinstance(t, Comment)
               and t.parent.name not in SKIP_TAGS)


def text_label(el, text):
    t = text.strip()
    anc = el
    for _ in range(4):
        if anc is None:
            break
        if anc.name in ('a', 'button'):
            return 'Button text' if anc.name == 'button' or 'btn' in ' '.join(anc.get('class', [])) or len(t) < 30 else 'Link text'
        anc = anc.parent
    n = el.name
    if n in ('h1', 'h2', 'h3', 'h4', 'h5', 'h6'):
        return 'Heading'
    h = el.find_parent(['h1', 'h2', 'h3', 'h4', 'h5', 'h6'])
    if h is not None:
        return 'Heading (highlighted part)' if n in ('em', 'i', 'span', 'strong', 'b') and el.find_parent(['em', 'i']) is None and el.parent is h or n in ('em', 'i') else 'Heading'
    if n in ('em', 'i'):
        return 'Emphasis'
    if n in ('strong', 'b'):
        return 'Bold text'
    if n == 'blockquote' or (el.parent is not None and el.parent.name == 'blockquote'):
        return 'Quote'
    if n == 'p':
        return 'Paragraph'
    if n == 'li':
        return 'List item'
    if n == 'label':
        return 'Label'
    if n in ('text', 'textpath'):
        return 'Badge text'
    if re.fullmatch(r'[$€£]?[\d.,]+\s*[%+xKMB]*\+?', t):
        return 'Number'
    if len(t) < 40 and t.upper() == t and re.search('[A-Z]', t):
        return 'Label'
    if len(t) > 90:
        return 'Paragraph'
    return 'Text'


# ---------------------------------------------------------------- spec building
class Ctx:
    def __init__(self, markers, scope, path):
        self.markers = markers
        self.scope = scope          # php variable for this scope e.g. $c or $g1
        self.path = path
        self.n = {'t': 0, 'a': 0, 'v': 0, 'g': 0}
        self.fields = []            # admin schema for this scope

    def key(self, kind):
        self.n[kind] += 1
        return f'{kind}{self.n[kind]}'


def expr(scope, key):
    return f"{scope}['{key}']"


class Builder:
    def __init__(self, markers, opts):
        self.markers = markers
        self.mut = []               # deferred mutations applied to the template instance
        self.opts = opts
        self.depth = 0

    # Each spec is a dict; build from aligned element lists (els[0] is the template instance)
    def node(self, els, ctx, label_hint=None):
        el0 = els[0]
        spec = {'k': 'node', 'attrs': [], 'children': []}
        if el0.name in SKIP_TAGS:
            return spec
        if el0.name == 'svg' and not el0.find(['text', 'textpath']):
            raws = [str(e) for e in els]
            if len(set(raws)) > 1:
                k = ctx.key('v')
                self.mut.append(('vhtml', el0, k, ctx.scope))
                return {'k': 'vhtml', 'key': k}
            return spec
        # ---- attributes
        names = []
        for e in els:
            for a in e.attrs:
                if a not in names:
                    names.append(a)
        content_attrs = CONTENT_ATTRS.get(el0.name, [])
        for a in names:
            vals = [self.attr_val(e, a) for e in els]
            if a in content_attrs and not self.opts.get('static_attr', lambda *_: False)(el0, a):
                if a == 'href' and (vals[0] or '').startswith('#') and len(set(vals)) == 1 and el0.get('aria-label'):
                    continue  # in-page utility anchors (back to top etc.)
                k = ctx.key('a')
                kind = {'href': 'link', 'src': 'image' if el0.name == 'img' else 'embed', 'alt': 'alt',
                        'placeholder': 'placeholder', 'poster': 'image'}[a]
                spec['attrs'].append({'a': a, 'k': k, 'kind': kind, 'opt': any(v is None for v in vals)})
                ctx.fields.append({'k': k, 'kind': kind, 'label': {'link': 'Link URL', 'image': 'Image', 'alt': 'Image alt text',
                                   'placeholder': 'Placeholder', 'embed': 'Embed URL'}[kind], 'tag': el0.name})
                self.mut.append(('attr', el0, a, k, ctx.scope, any(v is None for v in vals)))
            elif len(set(vals)) > 1:
                k = ctx.key('v')
                spec['attrs'].append({'a': a, 'k': k, 'kind': 'var', 'opt': any(v is None for v in vals)})
                self.mut.append(('attr', el0, a, k, ctx.scope, any(v is None for v in vals)))
        # ---- children
        if el0.name == 'svg' and not el0.find(['text', 'textpath']):
            return spec
        all_runs = [runs(e) for e in els]
        nr = len(all_runs[0])
        for rs in all_runs:
            if len(rs) != nr:
                raise RuntimeError(f'alignment mismatch in <{el0.name} class={el0.get("class")}> at {ctx.path}')
        for r in range(nr):
            s = all_runs[0][r][0]
            members = [rs[r][1] for rs in all_runs]
            lengths = [len(m) for m in members]
            first = members[0][0]
            if isinstance(first, NavigableString):
                texts = [m[0] for m in members]
                raw = [str(t) for t in texts]
                if any(ALNUM.search(x) for x in raw) and not self.opts.get('static_text', lambda *_: False)(first):
                    k = ctx.key('t')
                    multiline = len(raw[0].strip()) > 90 or first.parent.name == 'p'
                    lab = text_label(first.parent, raw[0])
                    spec['children'].append({'k': 'text', 'key': k})
                    ctx.fields.append({'k': k, 'kind': 'textarea' if multiline else 'text', 'label': lab, 'tag': first.parent.name})
                    self.mut.append(('text', first, k, ctx.scope))
                elif len(set(raw)) > 1:
                    k = ctx.key('v')
                    spec['children'].append({'k': 'vtext', 'key': k})
                    self.mut.append(('vtext', first, k, ctx.scope))
                else:
                    spec['children'].append({'k': 'static'})
                continue
            is_group = max(lengths) >= 2
            if is_group:
                flat = [m for mem in members for m in mem]
                content = any(has_content(m) for m in flat)
                identical = len(set(lengths)) == 1 and len(set(str(m) for m in flat)) == 1
                if identical and not content:
                    spec['children'].append({'k': 'static'})
                    continue
                if not content and len(set(lengths)) == 1 and all(
                        [str(x) for x in mem] == [str(x) for x in members[0]] for mem in members):
                    spec['children'].append({'k': 'static'})
                    continue
                gk = ctx.key('g')
                self.depth += 1
                var = f'$g{self.depth}'
                sub = Ctx(self.markers, var, ctx.path + '.' + gk)
                member_spec = self.node(flat, sub)
                self.depth -= 1
                # whitespace between members (inline elements render it as a gap)
                gap = ''
                if len(members[0]) >= 2:
                    nx = members[0][0].next_sibling
                    if isinstance(nx, NavigableString) and not nx.strip():
                        gap = str(nx)
                spec['children'].append({'k': 'group', 'key': gk, 'member': member_spec})
                label = self.group_label(first, sub.fields)
                visible = [f for f in sub.fields if not f.get('hidden')]
                ctx.fields.append({'k': gk, 'kind': 'group', 'label': label, 'hidden': not content or not visible,
                                   'fields': sub.fields, 'min': 0})
                self.mut.append(('group', members[0], gk, ctx.scope, var, gap))
            else:
                child_spec = self.node([m[0] for m in members], ctx)
                spec['children'].append(child_spec)
        return spec

    def attr_val(self, e, a):
        v = e.get(a)
        if v is None:
            return None
        if isinstance(v, list):
            return ' '.join(v)
        return v

    def group_label(self, first, fields):
        cl = ' '.join(first.get('class', [])) if isinstance(first, Tag) else ''
        if first.name == 'a' and not any(f['kind'] == 'image' for f in fields):
            return 'Links'
        if first.name in ('li',):
            return 'List items'
        if first.name == 'p':
            return 'Paragraphs'
        if first.name == 'img':
            return 'Images'
        if first.name == 'button':
            return 'Buttons'
        if any(f['kind'] == 'image' for f in fields) and len(fields) <= 2:
            return 'Logos / images'
        return 'Items'


# ---------------------------------------------------------------- extraction
def extract(spec, el, out):
    if el.name in SKIP_TAGS:
        return out
    for a in spec['attrs']:
        v = el.get(a['a'])
        if isinstance(v, list):
            v = ' '.join(v)
        out[a['k']] = v
    if not spec['children']:
        return out
    rs = runs(el)
    if len(rs) != len(spec['children']):
        raise RuntimeError(f'extract mismatch in <{el.name} class={el.get("class")}>')
    for cs, (s, mem) in zip(spec['children'], rs):
        k = cs['k']
        if k == 'text':
            out[cs['key']] = str(mem[0]).strip()
        elif k == 'vtext':
            out[cs['key']] = str(mem[0])
        elif k == 'group':
            out[cs['key']] = [extract(cs['member'], m, {}) for m in mem]
        elif k == 'node':
            extract(cs, mem[0], out)
        elif k == 'vhtml':
            out[cs['key']] = str(mem[0])
    return out


# ---------------------------------------------------------------- template rendering
def apply_mutations(builder, markers):
    for m in builder.mut:
        kind = m[0]
        if kind == 'text':
            _, node, key, scope = m
            raw = str(node)
            lead = raw[:len(raw) - len(raw.lstrip())]
            trail = raw[len(raw.rstrip()):]
            node.replace_with(NavigableString(lead + markers.new("{{ " + expr(scope, key) + " ?? '' }}") + trail))
        elif kind == 'vtext':
            _, node, key, scope = m
            node.replace_with(NavigableString(markers.new("{{ " + expr(scope, key) + " ?? '' }}")))
        elif kind == 'attr':
            _, el, a, key, scope, opt = m
            e = expr(scope, key)
            if opt:
                el[a] = markers.new(f"__OPT__{a}__{e}")
            else:
                el[a] = markers.new("{{ " + e + " ?? '' }}")
        elif kind == 'vhtml':
            _, el, key, scope = m
            el.replace_with(NavigableString(markers.new("{!! " + expr(scope, key) + " ?? '' !!}")))
        elif kind == 'group':
            _, mem, key, scope, var, gap = m
            first = mem[0]
            # remove other members (+ whitespace between them)
            for other in mem[1:]:
                prev = other.previous_sibling
                if isinstance(prev, NavigableString) and not prev.strip():
                    prev.extract()
                other.extract()
            start = markers.new(f"@foreach(({expr(scope, key)} ?? []) as {var})" + (f"@if(!$loop->first){gap}@endif" if gap else ''))
            end = markers.new("@endforeach")
            first.insert_before(NavigableString(start))
            first.insert_after(NavigableString(end))


def finalize(html, markers):
    # optional attributes: attr="MARK" where MARK maps to __OPT__attr__expr -> rendered only when the value exists
    def opt_attr(m):
        key = m.group(2)
        val = markers.map[key]
        if val.startswith('__OPT__'):
            a, e = val[7:].split('__', 1)
            return ' ' + markers.new(f"@if(isset({e})){a}=\"{{{{ {e} }}}}\"@endif")
        return m.group(0)
    html = re.sub(' ([\\w:-]+)="(' + M0 + r'\d+' + M1 + r')"', opt_attr, html)
    # escape stray blade syntax in static markup, then insert the generated Blade
    html = html.replace('{{', '@{{').replace('{!!', '@{!!')
    for k, v in sorted(markers.map.items(), key=lambda kv: -int(kv[0][1:-1])):
        html = html.replace(k, v)
    return html


def serialize(el):
    return el.decode(formatter='minimal')


# ---------------------------------------------------------------- link rewriting
def make_link_map(src_files, prefix, legal):
    lm = {}
    for f in src_files:
        base = f[:-5]
        if base == prefix:
            lm[f] = '/'
        elif base == 'index':
            lm[f] = '/'
        elif base.startswith(prefix + '-'):
            suf = base[len(prefix) + 1:]
            for s, key, slug, title in PAGE_TYPES:
                if suf == s:
                    lm[f] = '/' + (slug if slug else ({'service': 'services/__first_service__', 'post': 'blog/__first_post__'}[key]))
        elif base in legal:
            lm[f] = '/' + base
        elif re.match(r'home-0\d', base):
            lm[f] = '/'
    return lm


def rewrite_links(obj, lm):
    if isinstance(obj, dict):
        return {k: rewrite_links(v, lm) for k, v in obj.items()}
    if isinstance(obj, list):
        return [rewrite_links(v, lm) for v in obj]
    if isinstance(obj, str):
        m = re.match(r'^([\w-]+\.html)(#.*)?$', obj)
        if m and m.group(1) in lm:
            return lm[m.group(1)] + (m.group(2) or '')
    return obj


# ---------------------------------------------------------------- fonts
FONT_PKG = {
    'Schibsted Grotesk': ('@fontsource-variable/schibsted-grotesk', 'var'), 'Newsreader': ('@fontsource-variable/newsreader', 'var'),
    'DM Mono': ('@fontsource/dm-mono', 'static'), 'Noto Kufi Arabic': ('@fontsource-variable/noto-kufi-arabic', 'var'),
    'Manrope': ('@fontsource-variable/manrope', 'var'), 'Montserrat': ('@fontsource-variable/montserrat', 'var'),
    'JetBrains Mono': ('@fontsource-variable/jetbrains-mono', 'var'), 'Jost': ('@fontsource-variable/jost', 'var'),
    'Cormorant Garamond': ('@fontsource-variable/cormorant-garamond', 'var'), 'IBM Plex Mono': ('@fontsource/ibm-plex-mono', 'static'),
    'Work Sans': ('@fontsource-variable/work-sans', 'var'), 'Libre Baskerville': ('@fontsource/libre-baskerville', 'static'),
    'Inter': ('@fontsource-variable/inter', 'var'), 'Outfit': ('@fontsource-variable/outfit', 'var'),
    'Roboto Mono': ('@fontsource-variable/roboto-mono', 'var'), 'Space Grotesk': ('@fontsource-variable/space-grotesk', 'var'),
    'DM Serif Display': ('@fontsource/dm-serif-display', 'static'), 'Space Mono': ('@fontsource/space-mono', 'static'),
}
SUBSETS = ('latin', 'latin-ext', 'arabic')


def parse_google_fonts(url):
    url = url.replace('&amp;', '&')
    fams = []
    for part in re.findall(r'family=([^&]+)', url):
        name, _, spec = part.partition(':')
        name = name.replace('+', ' ')
        axes, _, vals = spec.partition('@')
        axes = axes.split(',') if axes else []
        tuples = [v.split(',') for v in vals.split(';')] if vals else []
        styles, weights, opsz = set(), set(), 'opsz' in axes
        for t in tuples:
            d = dict(zip(axes, t))
            styles.add('italic' if d.get('ital') == '1' else 'normal')
            w = d.get('wght')
            if w:
                weights.add(int(w))
        if not styles:
            styles = {'normal'}
        if not weights:
            weights = {400}
        fams.append({'name': name, 'styles': sorted(styles), 'weights': sorted(weights), 'opsz': opsz})
    return fams


def build_fonts(google_url, font_modules, out_dir, rel):
    os.makedirs(out_dir, exist_ok=True)
    css = []
    for f in parse_google_fonts(google_url):
        pkg, kind = FONT_PKG[f['name']]
        pdir = os.path.join(font_modules, pkg)
        files = os.listdir(os.path.join(pdir, 'files'))
        stem = pkg.split('/')[-1]
        for style in f['styles']:
            if kind == 'var':
                axis = 'opsz' if f['opsz'] and any('-opsz-' in x for x in files) else 'wght'
                for sub in SUBSETS:
                    fn = f'{stem}-{sub}-{axis}-{style}.woff2'
                    if fn not in files:
                        continue
                    shutil.copy(os.path.join(pdir, 'files', fn), os.path.join(out_dir, fn))
                    ur = unicode_range(pdir, sub)
                    css.append(f"@font-face{{font-family:'{f['name']}';font-style:{style};font-display:swap;"
                               f"font-weight:{min(f['weights'])} {max(f['weights'])};"
                               f"src:url({rel}/{fn}) format('woff2-variations');unicode-range:{ur}}}")
            else:
                for w in f['weights']:
                    for sub in SUBSETS:
                        fn = f'{stem}-{sub}-{w}-{style}.woff2'
                        if fn not in files:
                            continue
                        shutil.copy(os.path.join(pdir, 'files', fn), os.path.join(out_dir, fn))
                        ur = unicode_range(pdir, sub)
                        css.append(f"@font-face{{font-family:'{f['name']}';font-style:{style};font-display:swap;"
                                   f"font-weight:{w};src:url({rel}/{fn}) format('woff2');unicode-range:{ur}}}")
    return '\n'.join(css) + '\n'


_ur = {}


def unicode_range(pdir, sub):
    k = (pdir, sub)
    if k not in _ur:
        u = json.load(open(os.path.join(pdir, 'unicode.json')))
        _ur[k] = u.get(sub) or u.get(f'[{sub}]') or 'U+0000-00FF'
    return _ur[k]


# ---------------------------------------------------------------- main conversion
def section_type_name(el, used):
    cls = (el.get('class') or [''])[0] or (el.get('id') or 'section') + '-section'
    return cls


def humanize(t):
    t = re.sub(r'__(div|figure|aside)(-\d+)?$', ' block', t)
    t = re.sub(r'-section', '', t)
    t = t.replace('-', ' ').strip()
    return t[:1].upper() + t[1:]


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--src', required=True)
    ap.add_argument('--prefix', required=True)
    ap.add_argument('--slug', required=True)
    ap.add_argument('--name', help='Theme name (kept from an existing theme.json when omitted)')
    ap.add_argument('--out', required=True)
    ap.add_argument('--fonts', required=True, help='node_modules dir containing @fontsource packages')
    ap.add_argument('--legal', default='')
    ap.add_argument('--description', default='')
    args = ap.parse_args()

    src, prefix, slug = args.src, args.prefix, args.slug
    legal = [x for x in args.legal.split(',') if x]
    tdir = os.path.join(args.out, 'resources', 'themes', slug)
    pdir = os.path.join(args.out, 'public', 'themes', slug)
    for d in ('sections', 'schema', 'seed', 'chrome'):
        shutil.rmtree(os.path.join(tdir, d), ignore_errors=True)
        os.makedirs(os.path.join(tdir, d), exist_ok=True)
    os.makedirs(pdir, exist_ok=True)

    all_files = sorted(f for f in os.listdir(src) if f.endswith('.html'))
    lm = make_link_map(all_files, prefix, legal)

    # ----- collect pages
    pages = []
    home = f'{prefix}.html'
    pages.append({'key': 'home', 'slug': '', 'title': 'Home', 'file': home})
    for s, key, pslug, title in PAGE_TYPES:
        f = f'{prefix}-{s}.html'
        if f in all_files and not any(p['key'] == key for p in pages):
            pages.append({'key': key, 'slug': pslug, 'title': title, 'file': f})
    for l in legal:
        pages.append({'key': 'legal:' + l, 'slug': l, 'title': LEGAL.get(l, humanize(l)), 'file': l + '.html'})

    soups = {}
    resp_r, resp_h = {}, {}
    for p in pages:
        sp = BeautifulSoup(open(os.path.join(src, p['file']), encoding='utf-8').read(), 'html.parser')
        for el in sp.find_all(True):
            for a in ('data-cms', 'data-cms-src', 'data-cms-alt'):
                if a in el.attrs:
                    del el.attrs[a]
        # page-local responsive rules -> theme-wide ids derived from the rule itself
        css = '\n'.join(st.get_text() for st in (sp.head.find_all('style') if sp.head else []))
        rr = {}
        for media, body in re.findall(r'(@media[^{]*)\{((?:[^{}]*\{[^}]*\})*)\s*\}', css):
            for n, decl in re.findall(r'\[data-r="([\w-]+)"\]\{([^}]*)\}', body):
                rr.setdefault(n, []).append((media.strip(), decl.strip()))
        hr = {n: decl.strip() for n, decl in re.findall(r'\.nv-scrolled \[data-h="([\w-]+)"\]\{([^}]*)\}', css)}
        for el in sp.find_all(attrs={'data-r': True}):
            n = el['data-r']
            if n in rr:
                nid = 'r' + hashlib.md5(json.dumps(rr[n]).encode()).hexdigest()[:7]
                resp_r[nid] = rr[n]
                el['data-r'] = nid
            else:
                del el['data-r']
        for el in sp.find_all(attrs={'data-h': True}):
            n = el['data-h']
            if n in hr:
                nid = 'h' + hashlib.md5(hr[n].encode()).hexdigest()[:7]
                resp_h[nid] = hr[n]
                el['data-h'] = nid
        soups[p['file']] = sp

    # ----- section instances grouped by type
    instances = {}       # type -> list of (page, element)
    page_sections = {}   # page key -> [type]
    for p in pages:
        sp = soups[p['file']]
        pd = sp.select_one('.page__div')
        order = []
        blocks = [el for el in pd.find_all(True, recursive=False)
                  if el.name not in ('header', 'footer') and not (el.name == 'a' and el.get('aria-label') == 'Back to top')]
        for el in blocks:
            t = section_type_name(el, instances)
            # different markup with same class -> split type
            base, n = t, 2
            while t in instances and sig(instances[t][0][1]) != sig(el):
                t = f'{base}--{n}'
                n += 1
            instances.setdefault(t, []).append((p, el))
            order.append(t)
        page_sections[p['key']] = order

    # chrome instances (header/footer) – same across pages of a theme
    hdrs = [(p, soups[p['file']].select_one('.page__div > header')) for p in pages]
    ftrs = [(p, soups[p['file']].select_one('.page__div > footer')) for p in pages]

    opts_hdr = {
        'static_text': lambda node: node.find_parent('button', attrs={'aria-label': re.compile('anguage')}) is not None,
    }

    manifest_sections = {}
    seeds = {p['key']: [] for p in pages}
    markers_all = {}

    def convert_type(tname, inst, opts=None, label=None):
        _sig_cache.clear()
        _inner_cache.clear()
        markers = Markers()
        b = Builder(markers, opts or {})
        ctx = Ctx(markers, '$c', tname)
        els = [e for _, e in inst]
        # normalise: header special handling done before
        spec = b.node(els, ctx)
        contents = [rewrite_links(extract(spec, e, {}), lm) for e in els]
        tmpl_el = els[0]
        apply_mutations(b, markers)
        html = finalize(serialize(tmpl_el), markers)
        return spec, ctx.fields, contents, html

    # ---- header: replace desktop nav with menu partial, logo svg with conditional
    for _, h in hdrs:
        host = h.select_one('.nv-navhost')
        if host:
            host.clear()
            host.append(NavigableString('\uE010'))
    for _, el in hdrs + ftrs:
        for svg in el.select('svg.header__svg, svg.footer__svg'):
            svg.insert_before(NavigableString('\uE012'))
            svg.insert_after(NavigableString('\uE013'))

    def chrome_type(name, inst, opts=None):
        spec, fields, contents, html = convert_type(name, inst, opts)
        # editable values come from the home page; hidden values (v*) can differ per page -> variants
        def hidden(c):
            return {k: v for k, v in c.items() if re.match(r'v\d+$', k)}
        variants = {p['key']: hidden(c) for (p, _), c in zip(inst, contents)}
        counts = {}
        for p, _ in inst:
            if p['key'] != 'home':
                h = json.dumps(variants[p['key']], sort_keys=True)
                counts[h] = counts.get(h, 0) + 1
        default = json.loads(max(counts, key=counts.get)) if counts else variants['home']
        base = dict(contents[0])
        for k in list(base):
            if re.match(r'a\d+$', k):
                vals = [c.get(k) for c in contents if c.get(k)]
                real = [v for v in vals if not v.startswith('#')]
                if real:
                    base[k] = max(set(real), key=real.count)
        contents[0] = base
        contents = [dict(contents[0], _variants={k: v for k, v in variants.items() if v != default}, _default=default)]
        html = html.replace('\uE010', "@include('nv::nav', ['menu' => $menus['header'] ?? []])")
        svgcls = 'header__svg' if name == 'header' else 'footer__svg'
        html = re.sub('\uE012(.*?)\uE013',
                      lambda m: "@if(!empty($brand['logo_" + ('header' if name == 'header' else 'footer') + "']))<img src=\"{{ $brand['logo_"
                      + ('header' if name == 'header' else 'footer') + "'] }}\" alt=\"{{ $brand['name'] ?? '' }}\" class=\"" + svgcls
                      + " nv-logo-img\">@else" + m.group(1) + "@endif", html, flags=re.S)
        return spec, fields, contents[0], html

    hspec, hfields, hcontent, hhtml = chrome_type('header', hdrs, opts_hdr)
    fspec, ffields, fcontent, fhtml = chrome_type('footer', ftrs)
    open(os.path.join(tdir, 'chrome', 'header.blade.php'), 'w').write(hhtml + '\n')
    open(os.path.join(tdir, 'chrome', 'footer.blade.php'), 'w').write(fhtml + '\n')
    json.dump({'label': 'Header', 'fields': hfields}, open(os.path.join(tdir, 'schema', '_header.json'), 'w'), indent=1)
    json.dump({'label': 'Footer', 'fields': ffields}, open(os.path.join(tdir, 'schema', '_footer.json'), 'w'), indent=1)

    # back-to-top + preloader + mobile nav markup (static)
    sp0 = soups[home]
    bt = sp0.select_one('.page__div > a[aria-label="Back to top"]')
    pre = sp0.select_one('body > .nv-preloader')
    mnav = sp0.select_one('body > .nv-mnav')
    open(os.path.join(tdir, 'chrome', 'backtop.blade.php'), 'w').write((serialize(bt) if bt else '') + '\n')
    open(os.path.join(tdir, 'chrome', 'preloader.blade.php'), 'w').write((serialize(pre) if pre else '') + '\n')
    page_div = sp0.select_one('.page__div')
    page_div_attrs = {k: (' '.join(v) if isinstance(v, list) else v) for k, v in page_div.attrs.items()}

    # ---- sections
    for t, inst in instances.items():
        spec, fields, contents, html = convert_type(t, inst)
        open(os.path.join(tdir, 'sections', f'{t}.blade.php'), 'w').write(html + '\n')
        el0 = inst[0][1]
        label = humanize(re.sub(r'--\d+$', '', t))
        json.dump({'label': label, 'id': el0.get('id'), 'pages': sorted({p['key'] for p, _ in inst}), 'fields': fields},
                  open(os.path.join(tdir, 'schema', f'{t}.json'), 'w'), indent=1)
        manifest_sections[t] = {'label': label, 'anchor': el0.get('id'), 'from': [p['key'] for p, _ in inst]}
        for (p, _), c in zip(inst, contents):
            seeds[p['key']].append({'type': t, 'content': c})
    # keep seed order = page order
    for p in pages:
        order = page_sections[p['key']]
        by = {}
        for s in seeds[p['key']]:
            by.setdefault(s['type'], []).append(s)
        seeds[p['key']] = [by[t].pop(0) for t in order]

    seed_out = {'header': hcontent, 'footer': fcontent, 'pages': []}
    for p in pages:
        sp = soups[p['file']]
        head = sp.head
        title = head.title.get_text() if head.title else p['title']
        desc = (head.find('meta', attrs={'name': 'description'}) or {}).get('content', '') if head else ''
        ogimg = (head.find('meta', attrs={'property': 'og:image'}) or {}).get('content', '') if head else ''
        seed_out['pages'].append({'key': p['key'], 'slug': p['slug'], 'title': p['title'], 'meta_title': title,
                                  'meta_description': desc, 'og_image': ogimg, 'sections': seeds[p['key']]})
    json.dump(seed_out, open(os.path.join(tdir, 'seed', 'content.json'), 'w'), indent=1, ensure_ascii=False)

    # ---- bundle every asset the seed content references (imported into the media library on install)
    shutil.rmtree(os.path.join(tdir, 'media'), ignore_errors=True)
    refs = set()
    def collect(o):
        if isinstance(o, dict):
            for v in o.values(): collect(v)
        elif isinstance(o, list):
            for v in o: collect(v)
        elif isinstance(o, str) and o.startswith('assets/') and '.' in o.rsplit('/', 1)[-1]:
            refs.add(o.split('?')[0].split('#')[0])
    collect(seed_out)
    for r in sorted(refs):
        srcf = os.path.join(src, r)
        if os.path.exists(srcf):
            dst = os.path.join(tdir, 'media', r[len('assets/'):])
            os.makedirs(os.path.dirname(dst), exist_ok=True)
            shutil.copy(srcf, dst)
        else:
            print('  ! missing asset', r)
    # brand files (logos) are always bundled
    bdir = os.path.join(src, 'assets', 'images', 'brand')
    if os.path.isdir(bdir):
        shutil.copytree(bdir, os.path.join(tdir, 'media', 'images', 'brand'), dirs_exist_ok=True)
    fav = os.path.join(src, 'assets', 'favicon.svg')
    if os.path.exists(fav):
        shutil.copy(fav, os.path.join(pdir, 'favicon.svg'))

    # ---- mobile nav: remember classes for partial
    # ---- head
    gf = sp0.find('link', href=re.compile('fonts.googleapis.com/css2'))
    css_home = [l['href'] for l in sp0.find_all('link', rel='stylesheet') if 'assets/css' in l['href']]
    inner_file = next((p['file'] for p in pages if p['key'] not in ('home',) and not p['key'].startswith('legal:')), None)
    css_inner = css_home
    if inner_file:
        css_inner = [l['href'] for l in soups[inner_file].find_all('link', rel='stylesheet') if 'assets/css' in l['href']]
    legal_file = next((p['file'] for p in pages if p['key'].startswith('legal:')), None)
    css_legal = css_inner
    if legal_file:
        css_legal = [l['href'] for l in soups[legal_file].find_all('link', rel='stylesheet') if 'assets/css' in l['href']]
    theme_color = (sp0.find('meta', attrs={'name': 'theme-color'}) or {}).get('content', '#1B3150')

    # ---- assets
    for d in ('css', 'js', 'fonts'):
        shutil.rmtree(os.path.join(pdir, d), ignore_errors=True)
    def copy_css(href):
        rel = href.replace('assets/css/', '')
        dst = os.path.join(pdir, 'css', rel)
        os.makedirs(os.path.dirname(dst), exist_ok=True)
        shutil.copy(os.path.join(src, href), dst)
        return f'themes/{slug}/css/{rel}'
    css = {'home': [copy_css(h) for h in css_home], 'inner': [copy_css(h) for h in css_inner],
           'legal': [copy_css(h) for h in css_legal]}
    os.makedirs(os.path.join(pdir, 'js'), exist_ok=True)
    js = open(os.path.join(src, 'assets/js/main.js'), encoding='utf-8').read()
    # forms are handled by the CMS (nv-forms.js) – drop the static "fake submit" block
    js = re.sub(r"\n  /\* Forms: prevent reload, show a confirmation \*/.*?\n  \}\);\n", '\n', js, flags=re.S)
    open(os.path.join(pdir, 'js', 'main.js'), 'w').write(js)
    rcss = '/* Generated from the per-page inline rules of the source HTML. Ids are derived from the rule itself, so a\n   section keeps its responsive behaviour on any page it is placed on. */\n'
    rcss += ''.join(f'.nv-scrolled [data-h="{k}"]{{{v}}}\n' for k, v in sorted(resp_h.items()))
    bymedia = {}
    for k, lst in sorted(resp_r.items()):
        for media, decl in lst:
            bymedia.setdefault(media, []).append(f'[data-r="{k}"]{{{decl}}}')
    for media, rules in bymedia.items():
        rcss += media + '{\n' + '\n'.join(rules) + '\n}\n'
    open(os.path.join(pdir, 'css', 'responsive.css'), 'w').write(rcss)
    for kind in css:
        css[kind].append(f'themes/{slug}/css/responsive.css')
    fonts_css = build_fonts(gf['href'] if gf else '', args.fonts, os.path.join(pdir, 'fonts'), f'/themes/{slug}/fonts')
    open(os.path.join(pdir, 'css', 'fonts.css'), 'w').write(fonts_css)

    # theme colours (from the original customizer) for the colour settings
    tc = open(os.path.join(src, 'assets/js/theme-customizer.js'), encoding='utf-8').read()
    vnum = re.search(r'(\d+)$', prefix).group(1).lstrip('0') or '1'
    m = re.search(r"'" + vnum + r"': \{ brand: '([^']+)', dark: '([^']+)', accent: '([^']+)', extra: \[([^\]]*)\], sans: '([^']+)', serif: '([^']+)'", tc)
    colours = {}
    if m:
        colours = {'brand': m.group(1), 'dark': m.group(2), 'accent': m.group(3),
                   'extra': re.findall(r"'([^']+)'", m.group(4)), 'sans': m.group(5), 'serif': m.group(6)}

    manifest = {
        'name': args.name, 'slug': slug, 'source_prefix': prefix, 'description': args.description,
        'version': '1.0.0', 'preview': f'themes/{slug}/preview.jpg',
        'css': css, 'fonts_css': f'themes/{slug}/css/fonts.css', 'js': [f'themes/{slug}/js/main.js'],
        'theme_color': theme_color, 'page_div': page_div_attrs, 'colours': colours,
        'pages': {p['key']: {'title': p['title'], 'slug': p['slug'], 'file': p['file'], 'sections': page_sections[p['key']]} for p in pages},
        'sections': manifest_sections,
        'link_map': lm,
    }
    # keep hand-written parts of an existing manifest (bindings etc.)
    mpath = os.path.join(tdir, 'theme.json')
    if os.path.exists(mpath):
        old = json.load(open(mpath))
        for k in ('bindings', 'compose', 'description', 'preview', 'prose', 'labels'):
            if k in old:
                manifest[k] = old[k]
        if not args.name and old.get('name'):
            manifest['name'] = old['name']
    if not manifest['name']:
        manifest['name'] = slug.replace('-', ' ').title()
    json.dump(manifest, open(mpath, 'w'), indent=1, ensure_ascii=False)
    # keep theme files small: drop SVG <metadata> from inline icons and share repeated icons in CSS variables
    import svgmeta
    for root in (tdir, os.path.join(args.out, 'public', 'themes', slug)):
        for d, _, files in os.walk(root):
            for name in files:
                fp = os.path.join(d, name)
                if name.endswith(('.css', '.blade.php', '.js')):
                    svgmeta.clean_file(fp)
                if name.startswith('custom') and name.endswith('.css'):
                    svgmeta.dedupe_file(fp)
    print(f'{slug}: {len(pages)} pages, {len(instances)} section types, header {len(hfields)} fields, footer {len(ffields)} fields')
    for t in instances:
        n = len(json.load(open(os.path.join(tdir, 'schema', f'{t}.json')))['fields'])
        print(f'  {t:32s} {n:3d} fields  pages={manifest_sections[t]["from"]}')


if __name__ == '__main__':
    main()
