#!/usr/bin/env python3
"""
Create custom/<type>.blade.php for a theme's single-article section so it renders a real document:
the blog post being viewed, or a legal page's own text. The design's paragraph/heading/quote/list classes are
read from the generated template and written to theme.json "prose".

  python3 make_article_template.py resources/themes/<slug> [article-section]
"""
import json, os, re, sys
from bs4 import BeautifulSoup

tdir = sys.argv[1]
stype = sys.argv[2] if len(sys.argv) > 2 else 'article-section'
slug = os.path.basename(os.path.normpath(tdir))
src = open(os.path.join(tdir, 'sections', stype + '.blade.php'), encoding='utf-8').read()
soup = BeautifulSoup(src, 'html.parser')

first_p = soup.find('p')
container = first_p.parent
cls = lambda el: ' '.join(el.get('class', [])) if el else ''
h3 = container.find(['h2', 'h3'])
bq = container.find('blockquote')
ul = container.find('ul')
li = ul.find('li') if ul else None
prefix = ''
if li and li.contents and getattr(li.contents[0], 'name', None) == 'span':
    prefix = str(li.contents[0])
author = None
for child in reversed([c for c in container.children if getattr(c, 'name', None)]):
    if child.find('img'):
        author = child
        break

prose = {'p': cls(first_p), 'first_p': cls(first_p), 'h2': cls(h3), 'h2_tag': h3.name if h3 else 'h2', 'h3': cls(h3),
         'blockquote': cls(bq), 'ul': cls(ul), 'ol': cls(ul), 'li': cls(li), 'li_prefix': prefix}

author_html = ''
if author is not None:
    img = author.find('img')
    texts = [d for d in author.find_all(['div', 'span', 'p']) if d.string and '{{' in d.string]
    img_attrs = ' '.join(f'{k}="{v if isinstance(v, str) else " ".join(v)}"' for k, v in img.attrs.items() if k not in ('src', 'alt'))
    a = str(author)
    a = a.replace(str(img), f'<img alt="{{{{ $doc[\'author\'] }}}}" {img_attrs} src="{{{{ $doc[\'author_photo\'] }}}}"/>')
    if len(texts) >= 1:
        a = a.replace(str(texts[0]), str(texts[0]).replace(texts[0].string, "{{ $doc['author'] }}"), 1)
    if len(texts) >= 2:
        a = a.replace(str(texts[1]), str(texts[1]).replace(texts[1].string, "{{ $doc['author_role'] }}"), 1)
    author_html = "@if($doc['author'])" + a + "@endif"

# rebuild: container keeps its tag/attributes, its content becomes the document
open_tag = str(container)[:str(container).index('>') + 1]
new_container = open_tag + "{!! $doc['html'] !!}" + author_html + f'</{container.name}>'
body = src.replace(str(container), new_container) if str(container) in src else None
if body is None:
    # serialisation differences: rebuild from the soup
    container.clear()
    container.append('')
    body = str(soup).replace('', "{!! $doc['html'] !!}" + author_html)

head = f"""{{{{-- Single article: the blog post being viewed, or a legal page's own text, in this theme's article design. --}}}}
@php
    $post = $ctx['post'] ?? null;
    $pg = $ctx['page'] ?? null;
    $doc = null;
    if ($post) {{
        $author = $post->author_name ? \\App\\Models\\TeamMember::where('name', $post->author_name)->first() : null;
        $doc = ['html' => app(\\App\\Cms\\Prose::class)->decorate($post->body, $manifest['prose'] ?? [])['html'],
            'author' => $post->author_name, 'author_role' => $post->author_role ?: $author?->role, 'author_photo' => $post->author_photo ?: $author?->photo];
    }} elseif ($pg && $pg->template === 'legal' && $pg->body) {{
        $doc = ['html' => app(\\App\\Cms\\Prose::class)->decorate($pg->body, $manifest['prose'] ?? [])['html'], 'author' => null, 'author_role' => null, 'author_photo' => null];
    }}
@endphp
@if(!$doc)
@include('themes::{slug}.sections.{stype}')
@else
"""
os.makedirs(os.path.join(tdir, 'custom'), exist_ok=True)
open(os.path.join(tdir, 'custom', stype + '.blade.php'), 'w', encoding='utf-8').write(head + body.strip() + "\n@endif\n")

mp = os.path.join(tdir, 'theme.json')
m = json.load(open(mp))
m['prose'] = {k: v for k, v in prose.items() if v}
json.dump(m, open(mp, 'w'), indent=1, ensure_ascii=False)
print(f'{slug}: custom/{stype}.blade.php written; prose map: {m["prose"]}')
