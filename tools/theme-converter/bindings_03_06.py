#!/usr/bin/env python3
"""Writes the content-module bindings for the NorthVale themes 03–06 (luxury-advisory, swiss-studio, soft-modern,
creative-collage) into their theme.json. Kept as a script so the bindings survive a re-conversion and serve as
a worked example for future themes.  python3 tools/theme-converter/bindings_03_06.py"""
import json, os

ROOT = os.path.join(os.path.dirname(__file__), '..', '..', 'resources', 'themes')


def g(source, m, **opt):
    return {'source': source, **opt, 'map': m}


def flat(source, keysets, **opt):
    """A list the design wrote out by hand (no repeat): one $root binding per slot."""
    out = {}
    for i, m in enumerate(keysets):
        key = '$root' if i == 0 else f'$root:{i + 1}'
        b = {'source': source, **opt, 'map': m}
        if i:
            b['offset'] = i + opt.get('offset', 0)
        out[key] = b
    return out


Q = '“{quote}”'
FAQ = {'faq-section': {'g1': g('faqs', {'t1': '{index|pad:2}', 't2': 'question', 't3': 'answer'})},
       'faq-section-2': {'g1': g('faqs', {'t1': 'question', 't2': 'answer'})},
       'faq-section--2': {'g1': g('faqs', {'t1': 'question', 't2': 'answer'})}}
SERVICES2 = {'services-section-2': {'g1': g('services', {'a1': 'url', 't1': 'title', 't2': 'summary',
                                                        'g1': {'each': 'features', 'map': {'t1': '$'}}})}}
OVERVIEW = {'overview-section': {
    'g1': g('context.service.paragraphs', {'t1': '$'}),
    'g2': g('context.service.features', {'t1': '$'}),
    '$root': g('context.service', {'a1': 'image', 'a2': 'image_alt'}),
    '$root:nav1': g('services', {'a3': 'url', 't5': 'title'}),
    '$root:nav2': g('services', {'a4': 'url', 't6': 'title'}, offset=1),
    'g3': g('services', {'a1': 'url', 't1': 'title'}, offset=2)}}
COMPOSE = {'custom': ['page-header-section', 'cta-section-2'],
           'legal': ['page-header-section', 'article-section', 'cta-section-2']}


def page_header(img, sep, case='upper'):
    f = '|upper' if case == 'upper' else '|lower'
    services = 'SERVICES' if case == 'upper' else 'Services'
    return {'page-header-section': {
        '$root': g('context.service', {'t2': f'{sep}{services} / {{title{f}}}', 't3': 'title_line1', 't4': 'title_line2',
                                       't5': 'summary', img: 'image'}),
        '$root:post': g('context.post', {'t3': 'title_line1', 't4': 'title_line2', 't5': 'meta_line', img: 'image'}),
        '$root:page': g('context.page', {'t2': f'{sep}{{title{"|upper" if case == "upper" else ""}}}', 't3': 'title_line1',
                                         't4': 'title_line2', 't5': 'excerpt'}, templates=['legal']),
    }}


def people(role='role|upper'):
    m = {'a2': 'photo', 'a3': 'name', 't1': role, 't2': 'name'}
    return {'leadership-section': {'g1': g('team', m, limit=4)},
            'leadership-section-2': {'g1': g('team', m, limit=4)},
            'people-section': {'g1': g('team_all', m)}}


def card_posts(m, related_limit=3):
    return {'related-section': {'g1': g('related_posts', m, limit=related_limit)},
            'articles-section': {'g1': g('posts', m, exclude_featured=True, paginate=True, limit=6)}}


def offices(city='city|upper'):
    return {'offices-section': {'g1': g('offices', {'a1': 'phone_link', 'a2': 'image', 'a3': 'image_alt', 't1': city,
                                                    't2': 'address', 't3': 'phone'})}}


def featured(label):
    return {'featured-section': {'$root': g('posts_featured', {'a1': 'url', 'a2': 'image', 'a3': 'image_alt', 't1': label,
                                                               't2': 'title', 't3': 'excerpt'})}}


def results(stat_label='label|upper', quote=Q, key='results-section'):
    return {key: {'g1': g('stats', {'t1': 'value', 't2': stat_label}),
                  '$root': g('testimonials', {'t4': quote, 'a1': 'photo', 'a2': 'author', 't5': 'author',
                                              't6': '{role} · {company|upper}'})}}


THEMES = {}

# ---------------------------------------------------------------- 03 luxury-advisory
b = {}
b.update(FAQ); b.update(SERVICES2); b.update(OVERVIEW); b.update(page_header('a1', '· ')); b.update(people())
work = {'a1': 'url', 'a2': 'image', 'a3': 'image_alt', 't1': 'client|upper', 't2': 'industry', 't3': '{result_value} {result_label|lower}'}
b.update({
    'services-section': {'g1': g('services', {'a1': 'url', 't1': 'title', 't2': 'summary'})},
    'process-section': {'g1': g('process', {'t1': 'title', 't2': 'description'})},
    'process-section-2': {'g1': g('process', {'t1': 'title', 't2': 'description'})},
    'numbers-section': {'g1': g('stats', {'t1': 'value', 't2': 'label'})},
    'numbers-section-2': {'g1': g('stats', {'t1': 'value', 't2': 'label|upper'})},
    'case-studies-section': {
        '$root': g('case_studies', {'a2': 'url', 'a3': 'image', 'a4': 'image_alt', 't5': '{result_value|upper} {result_label|upper}',
                                    't6': 'client|upper', 't7': 'industry'}),
        'g1': g('case_studies', {'a1': 'url', 'a2': 'image', 'a3': 'image_alt', 't1': 'client|upper', 't2': 'industry',
                                 't3': '{result_value} {result_label|lower}'}, offset=1, limit=2)},
    'testimonial-section': {'$root': g('testimonials', {'t2': Q, 't3': 'author', 't4': '{role} · {company|upper}'})},
    'related-work-section': {'g1': g('case_studies', work, limit=3)},
    'portfolio-section': {'g1': g('case_studies', work)},
})
b.update(results())
b.update(card_posts({'a1': 'url', 'a2': 'image', 'a3': 'image_alt', 't1': 'category|upper', 't2': 'title'}))
b.update(featured('FEATURED · {category|upper}')); b.update(offices())
THEMES['luxury-advisory'] = b

# ---------------------------------------------------------------- 04 swiss-studio
b = {}
b.update(FAQ); b.update(SERVICES2); b.update(OVERVIEW); b.update(page_header('a2', '/ ')); b.update(people())
work = {'a1': 'url', 'a2': 'image', 'a3': 'image_alt', 'g1': {'each': 'chips', 'map': {'t1': '$|upper'}}, 't1': 'industry',
        't2': 'result'}
b.update({
    'services-section': {'g1': g('services', {'a1': 'url', 't1': 'title', 't2': 'summary'})},
    'process-section': {
        '$root': g('process', {'t4': 'title', 't5': 'description'}),
        'g1': g('process', {'t1': 'title', 't2': 'description'}, offset=1, limit=2),
        '$root:last': g('process', {'t6': 'title', 't7': 'description'}, offset=3)},
    'process-section-2': {'g1': g('process', {'t1': 'title', 't2': 'description'})},
    'case-studies-section': {'g1': g('case_studies', {'a1': 'url', 'a2': 'image', 'a3': 'image_alt', 't1': 'result',
                                                      'g1': {'each': 'labels', 'map': {'t1': '$'}}, 't2': 'client',
                                                      't3': 'summary|limit:70'}, limit=4)},
    'testimonials-section': flat('testimonials', [
        {'t7': Q, 'a1': 'photo', 'a2': 'author', 't8': 'author', 't9': 'role_at'},
        {'t10': Q, 'a3': 'photo', 'a4': 'author', 't11': 'author', 't12': 'role_at'}]),
    'team-section': {'g1': g('team', {'a1': 'photo', 'a2': 'name', 't1': 'name', 't2': 'role'}, limit=4)},
    'blog-section': {'g1': g('posts', {'a1': 'url', 'a2': 'image', 'a3': 'image_alt', 't1': 'category',
                                       't2': 'date|date:M j, Y', 't3': 'title'}, limit=3)},
    'numbers-section': {'g1': g('stats', {'t1': 'value', 't2': 'label|upper'})},
    'related-work-section': {'g1': g('case_studies', work, limit=3)},
    'portfolio-section': {'g1': g('case_studies', work)},
})
b.update(results())
b.update(card_posts({'a1': 'url', 'a2': 'image', 'a3': 'image_alt', 'g1': {'each': 'chips', 'map': {'t1': '$|upper'}},
                     't1': 'title'}))
b.update(featured('FEATURED · {category|upper}')); b.update(offices())
THEMES['swiss-studio'] = b

# ---------------------------------------------------------------- 05 soft-modern
b = {}
b.update(FAQ); b.update(SERVICES2); b.update(OVERVIEW); b.update(page_header('a2', '/  ', case='lower'))
b.update(people('role|sentence'))
work = {'a1': 'url', 'a2': 'image', 'a3': 'image_alt', 't1': 'client|sentence', 't2': 'industry', 't3': '{result_value} {result_label|lower}'}
b.update({
    'clients-section': {'g1': g('clients', {'t1': 'name'}, limit=6)},
    'services-section': {'g1': g('services', {'a1': 'url', 't1': 'title', 't2': 'summary'})},
    'process-section': {'g1': g('process', {'t1': 'duration', 't2': 'title', 't3': 'description'})},
    'process-section-2': {'g1': g('process', {'t1': 'title', 't2': 'description'})},
    'case-studies-section': {'g1': g('case_studies', {'a1': 'url', 'a2': 'image', 'a3': 'image_alt', 't1': 'result_value',
                                                      't2': 'result_label|lower', 't3': 'client|upper', 't4': 'industry'},
                                     limit=3)},
    'testimonials-section': flat('testimonials', [
        {'t4': Q, 'a1': 'photo', 'a2': 'author', 't5': 'author', 't6': 'role_at'},
        {'t7': Q, 'a3': 'photo', 'a4': 'author', 't8': 'author', 't9': 'role_at'},
        {'t10': Q, 'a5': 'photo', 'a6': 'author', 't11': 'author', 't12': 'role_at'}]),
    'numbers-section': {'g1': g('stats', {'t1': 'value', 't2': 'label|upper'})},
    'related-work-section': {'g1': g('case_studies', work, limit=3)},
    'portfolio-section': {'g1': g('case_studies', work)},
})
b.update(results('label', key='results-section'))
b['results-section'] = {'g1': b['results-section']['g1']}          # home: numbers only
b.update(results(key='results-section-2'))
b.update(card_posts({'a1': 'url', 'a2': 'image', 'a3': 'image_alt', 't1': 'category', 't2': 'title'}))
b.update(featured('Featured · {category}')); b.update(offices('city|sentence'))
THEMES['soft-modern'] = b

# ---------------------------------------------------------------- 06 creative-collage
b = {}
b.update(FAQ); b.update(SERVICES2); b.update(OVERVIEW); b.update(page_header('a2', '/ '))


b.update({
    'clients-section': {'g2': g('clients', {'t1': 'name'}, limit=5, repeat=5),
                        'g3': g('clients', {'t1': 'name'}, offset=5, repeat=5)},
    'services-section': {**flat('services', [{'a1': 'url', 't4': 'title', 't5': 'summary'},
                                             {'a4': 'url', 't7': 'title', 't8': 'summary'},
                                             {'a5': 'url', 't9': 'title', 't10': 'summary'}]),
                         'g1': g('services', {'a1': 'url', 't1': 'title', 't2': 'summary'}, offset=3, limit=2)},
    'process-section': {'g1': g('process', {'t1': 'title', 't2': 'description'})},
    'process-section-2': flat('process', [{'t4': 'title', 't5': 'description'}, {'t6': 'title', 't7': 'description'},
                                          {'t8': 'title', 't9': 'description'}, {'t10': 'title', 't11': 'description'}]),
    'portfolio-section': {'g1': g('case_studies', {'a1': 'url', 'a2': 'image', 'a3': 'image_alt', 't1': '{result_value} {result_label|lower}',
                                                   't2': 'client|upper', 't3': 'industry'}, limit=4)},
    'numbers-section': {'g1': g('stats', {'t1': 'value', 't2': 'label'})},
    'numbers-section-2': {'g1': g('stats', {'t1': 'value', 't2': 'label|upper'})},
    'testimonials-section': flat('testimonials', [
        {'t4': 'quote', 'a1': 'photo', 'a2': 'author', 't5': 'author', 't6': 'role_at'},
        {'t7': 'quote', 'a3': 'photo', 'a4': 'author', 't8': 'author', 't9': 'role_at'},
        {'t10': 'quote', 'a5': 'photo', 'a6': 'author', 't11': 'author', 't12': 'role_at'}]),
    'team-section': {'g1': g('team', {'a1': 'photo', 'a2': 'name', 't1': 'name', 't2': 'role'}, limit=4)},
    'blog-section': {'g1': g('posts', {'a1': 'url', 'a2': 'image', 'a3': 'image_alt', 't1': 'category',
                                       't2': 'date|date:M j, Y', 't3': 'title'}, limit=3)},
})
b.update(results())
b.update(featured('✦ FEATURED · {category|upper}'))
THEMES['creative-collage'] = b

# 06 writes most card lists out by hand: each card is (link, image, alt) + its texts, bound slot by slot
def spaced(source, n, a0, t0, tfields, afields, step_a=3, **opt):
    ms = []
    for i in range(n):
        m = {f'a{a0 + i * step_a + j}': v for j, v in enumerate(afields)}
        m.update({f't{t0 + i * len(tfields) + j}': v for j, v in enumerate(tfields)})
        ms.append(m)
    out = flat(source, ms, **opt)
    for i, b in enumerate(out.values()):      # the card element is the slot's link: hide it when no record is left
        b['card'] = f'a{a0 + i * step_a - (0 if afields[0] in ("url", "phone_link") else 1)}'
    return out


cc = THEMES['creative-collage']
cc['leadership-section'] = spaced('team', 4, 2, 4, ['role|upper', 'name'], ['photo', 'name'])
cc['leadership-section-2'] = cc['leadership-section']
cc['people-section'] = spaced('team_all', 6, 2, 4, ['role|upper', 'name'], ['photo', 'name'])
cc['related-work-section'] = spaced('case_studies', 3, 1, 4, ['client|upper', 'industry', 'result'], ['url', 'image', 'image_alt'])
cc['portfolio-section-2'] = spaced('case_studies', 6, 1, 5, ['client|upper', 'industry', 'result'], ['url', 'image', 'image_alt'])
cc['related-section'] = spaced('related_posts', 3, 1, 4, ['category|upper', 'title'], ['url', 'image', 'image_alt'])
cc['articles-section'] = spaced('posts', 6, 1, 4, ['category|upper', 'title'], ['url', 'image', 'image_alt'], exclude_featured=True)
cc['offices-section'] = spaced('offices', 3, 1, 4, ['city|upper', 'address', 'phone'], ['phone_link', 'image', 'image_alt'])

for slug, bindings in THEMES.items():
    path = os.path.join(ROOT, slug, 'theme.json')
    m = json.load(open(path, encoding='utf-8'))
    m['bindings'] = bindings
    m['compose'] = COMPOSE
    json.dump(m, open(path, 'w', encoding='utf-8'), indent=1, ensure_ascii=False)
    print(slug, len(bindings), 'sections bound')
