<?php

namespace App\Cms;

use DOMDocument;
use DOMElement;
use DOMXPath;
use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Rich text for blog articles and service pages.
 *  - sanitize(): whitelist HTML from the editor (no scripts, no inline styles, safe links)
 *  - decorate(): add a theme's article classes so editor HTML renders exactly like the design
 *  - extractArticle(): turn a theme's sample article markup back into clean editor HTML (used on install)
 */
class Prose
{
    public function sanitize(?string $html): string
    {
        if (!$html) {
            return '';
        }
        static $purifier;
        if (!$purifier) {
            $config = HTMLPurifier_Config::createDefault();
            $config->set('Cache.SerializerPath', storage_path('framework/cache'));
            $config->set('HTML.Doctype', 'HTML 4.01 Transitional');
            $config->set('HTML.Allowed', 'p,br,strong,b,em,i,u,s,a[href|title|target|rel],ul[class],ol,li,h2[id],h3[id],h4,blockquote,cite,img[src|alt|width|height],hr,code,pre,figure,figcaption,span');
            $config->set('Attr.AllowedFrameTargets', ['_blank']);
            $config->set('Attr.EnableID', true);
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
            $config->set('AutoFormat.RemoveEmpty', true);
            $config->set('Attr.AllowedClasses', ['nv-stats']);
            $def = $config->getHTMLDefinition(true);
            $def->addElement('figure', 'Block', 'Optional: (figcaption, Flow) | (Flow, figcaption) | Flow', 'Common');
            $def->addElement('figcaption', 'Inline', 'Flow', 'Common');
            $purifier = new HTMLPurifier($config);
        }
        return trim($purifier->purify($html));
    }

    protected function load(string $html): DOMDocument
    {
        $doc = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        return $doc;
    }

    protected function inner(DOMDocument $doc, DOMElement $el): string
    {
        $out = '';
        foreach ($el->childNodes as $c) {
            $out .= $doc->saveHTML($c);
        }
        return $out;
    }

    protected function addClass(DOMElement $el, ?string $cls): void
    {
        if ($cls) {
            $el->setAttribute('class', trim($el->getAttribute('class') . ' ' . $cls));
        }
    }

    /**
     * @return array{html:string,toc:array<int,array{id:string,n:string,text:string}>}
     */
    public function decorate(?string $html, array $map): array
    {
        $html = $this->sanitize($html);
        if ($html === '') {
            return ['html' => '', 'toc' => []];
        }
        $doc = $this->load($html);
        $root = $doc->getElementById('__root');
        $xp = new DOMXPath($doc);
        $toc = [];
        $n = 0;
        $firstP = true;
        foreach (iterator_to_array($root->childNodes) as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($node->nodeName);
            if ($tag === 'p') {
                // a paragraph that only holds an image becomes a figure
                $imgs = $node->getElementsByTagName('img');
                if ($imgs->length === 1 && trim($node->textContent) === '') {
                    $fig = $doc->createElement('figure');
                    $node->parentNode->replaceChild($fig, $node);
                    $fig->appendChild($imgs->item(0));
                    $node = $fig;
                    $tag = 'figure';
                }
            }
            switch ($tag) {
                case 'p':
                    if ($firstP && !empty($map['first_p'])) {
                        $this->addClass($node, $map['first_p']);
                        if (!empty($map['dropcap']) && !\App\Support\I18n\Locale::isRtl()) {   // Arabic letters join: no drop cap
                            $this->dropcap($doc, $node, $map['dropcap']);
                        }
                    } else {
                        $this->addClass($node, $map['p'] ?? null);
                    }
                    $firstP = false;
                    break;
                case 'h2':
                    if (!empty($map['h2_tag'])) {
                        $node = $this->rename($doc, $node, $map['h2_tag']);
                    }
                    $n++;
                    $num = str_pad((string) $n, 2, '0', STR_PAD_LEFT);
                    $id = str_replace('{n}', (string) $n, $map['h2_id'] ?? 'section-{n}');
                    $text = trim($node->textContent);
                    $node->setAttribute('id', $id);
                    $this->addClass($node, $map['h2'] ?? null);
                    if (!empty($map['h2_number'])) {
                        $span = $doc->createElement('span', $num);
                        $span->setAttribute('class', $map['h2_number']);
                        $node->insertBefore($span, $node->firstChild);
                    }
                    $toc[] = ['id' => $id, 'n' => $num, 'text' => $text];
                    break;
                case 'h3':
                case 'h4':
                    $this->addClass($node, $map[$tag] ?? null);
                    break;
                case 'ul':
                    if (str_contains($node->getAttribute('class'), 'nv-stats') && !empty($map['stats'])) {
                        $grid = $doc->createElement('div');
                        $grid->setAttribute('class', $map['stats']);
                        foreach (iterator_to_array($xp->query('./li', $node)) as $li) {
                            $strong = $li->getElementsByTagName('strong')->item(0);
                            $value = $strong ? trim($strong->textContent) : '';
                            if ($strong) {
                                $strong->parentNode->removeChild($strong);
                            }
                            $item = $doc->createElement('div');
                            $item->setAttribute('class', $map['stats_item'] ?? '');
                            $v = $doc->createElement('div', htmlspecialchars($value));
                            $v->setAttribute('class', $map['stats_value'] ?? '');
                            $l = $doc->createElement('div', htmlspecialchars(trim($li->textContent)));
                            $l->setAttribute('class', $map['stats_label'] ?? '');
                            $item->appendChild($v);
                            $item->appendChild($l);
                            $grid->appendChild($item);
                        }
                        $node->parentNode->replaceChild($grid, $node);
                        break;
                    }
                    if (str_contains($node->getAttribute('class'), 'nv-stats')) {
                        // no key-figures design in this theme: plain list with bold values
                        $node->removeAttribute('class');
                    }
                    // no break
                case 'ol':
                    $this->addClass($node, $map[$tag] ?? null);
                    foreach (iterator_to_array($xp->query('./li', $node)) as $li) {
                        foreach (iterator_to_array($xp->query('./p', $li)) as $lp) {
                            while ($lp->firstChild) {
                                $li->insertBefore($lp->firstChild, $lp);
                            }
                            $li->removeChild($lp);
                        }
                        if (!empty($map['li_tag'])) {
                            $li = $this->rename($doc, $li, $map['li_tag']);
                        }
                        $this->addClass($li, $map['li'] ?? null);
                        if (!empty($map['li_prefix'])) {
                            $frag = $doc->createDocumentFragment();
                            $frag->appendXML($map['li_prefix']);
                            $li->insertBefore($frag, $li->firstChild);
                        }
                    }
                    if (!empty($map['ul_tag'])) {
                        $this->rename($doc, $node, $map['ul_tag']);
                    }
                    break;
                case 'blockquote':
                    $this->addClass($node, $map['blockquote'] ?? null);
                    // unwrap paragraphs inside quotes (theme quotes are plain text + optional cite)
                    foreach (iterator_to_array($xp->query('./p', $node)) as $p) {
                        while ($p->firstChild) {
                            $node->insertBefore($p->firstChild, $p);
                        }
                        $node->removeChild($p);
                    }
                    foreach (iterator_to_array($xp->query('.//cite', $node)) as $cite) {
                        $span = $doc->createElement('span');
                        while ($cite->firstChild) {
                            $span->appendChild($cite->firstChild);
                        }
                        if (!empty($map['blockquote_cite'])) {
                            $span->setAttribute('class', $map['blockquote_cite']);
                        }
                        $cite->parentNode->replaceChild($span, $cite);
                    }
                    break;
                case 'figure':
                    $this->addClass($node, $map['figure'] ?? null);
                    $img = $node->getElementsByTagName('img')->item(0);
                    if ($img) {
                        $this->addClass($img, $map['img'] ?? null);
                        if (!empty($map['figure_inner'])) {
                            $wrap = $doc->createElement('div');
                            $wrap->setAttribute('class', $map['figure_inner']);
                            $img->parentNode->replaceChild($wrap, $img);
                            $wrap->appendChild($img);
                        }
                    }
                    foreach ($node->getElementsByTagName('figcaption') as $fc) {
                        $this->addClass($fc, $map['figcaption'] ?? null);
                    }
                    break;
            }
        }
        return ['html' => $this->inner($doc, $root), 'toc' => $toc];
    }

    protected function rename(DOMDocument $doc, DOMElement $el, string $tag): DOMElement
    {
        if (strtolower($el->nodeName) === $tag) {
            return $el;
        }
        $new = $doc->createElement($tag);
        foreach (iterator_to_array($el->attributes) as $a) {
            $new->setAttribute($a->nodeName, $a->nodeValue);
        }
        while ($el->firstChild) {
            $new->appendChild($el->firstChild);
        }
        $el->parentNode->replaceChild($new, $el);
        return $new;
    }

    /** Split document HTML at each <h2>: [['title' => …, 'html' => …], …]; content before the first h2 has title null. */
    public function sections(?string $html): array
    {
        $html = $this->sanitize($html);
        $parts = preg_split('#(<h2[^>]*>.*?</h2>)#s', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        $out = [];
        $cur = ['title' => null, 'html' => ''];
        foreach ($parts as $p) {
            if (preg_match('#^<h2[^>]*>(.*?)</h2>$#s', $p, $m)) {
                if ($cur['title'] !== null || trim(strip_tags($cur['html'])) !== '') {
                    $out[] = $cur;
                }
                $cur = ['title' => trim(html_entity_decode(strip_tags($m[1]))), 'html' => ''];
            } else {
                $cur['html'] .= $p;
            }
        }
        if ($cur['title'] !== null || trim(strip_tags($cur['html'])) !== '') {
            $out[] = $cur;
        }
        return $out;
    }

    /** Theme-01 style policy markup -> clean editor HTML (h2 per numbered block, paragraphs, bullet lists). */
    public function extractPolicy(string $sectionHtml): ?string
    {
        $doc = $this->load($sectionHtml);
        $xp = new DOMXPath($doc);
        $out = '';
        foreach ($xp->query('//*[@id and starts-with(@id, "sec-")]') as $block) {
            $h2 = $block->getElementsByTagName('h2')->item(0);
            if ($h2) {
                $out .= '<h2>' . e(trim($h2->textContent)) . '</h2>';
            }
            foreach ($xp->query('.//p', $block) as $p) {
                $out .= '<p>' . $this->clean($doc, $p) . '</p>';
            }
            $items = [];
            foreach ($xp->query('.//div[span and not(*[not(self::span)])]', $block) as $li) {
                $t = trim($li->textContent);
                if ($t !== '' && !$li->getElementsByTagName('h2')->length) {
                    $items[] = '<li>' . e($t) . '</li>';
                }
            }
            if ($items) {
                $out .= '<ul>' . implode('', $items) . '</ul>';
            }
        }
        return $out ?: null;
    }

    protected function dropcap(DOMDocument $doc, DOMElement $p, string $cls): void
    {
        $first = $p->firstChild;
        while ($first && $first->nodeType !== XML_TEXT_NODE) {
            $first = $first->firstChild;
        }
        if (!$first || trim($first->nodeValue) === '') {
            return;
        }
        $text = ltrim($first->nodeValue);
        $letter = mb_substr($text, 0, 1);
        $first->nodeValue = mb_substr($text, 1);
        $span = $doc->createElement('span', $letter);
        $span->setAttribute('class', $cls);
        $first->parentNode->insertBefore($span, $first);
    }

    /** Theme sample-article markup -> clean editor HTML. */
    public function extractArticle(string $sectionHtml): ?string
    {
        $doc = $this->load($sectionHtml);
        $xp = new DOMXPath($doc);
        $article = $xp->query('//article')->item(0);
        if (!$article) {
            return null;
        }
        $out = '';
        foreach ($article->childNodes as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($node->nodeName);
            if ($tag === 'p') {
                $out .= '<p>' . $this->clean($doc, $node) . '</p>';
            } elseif (in_array($tag, ['h2', 'h3'], true)) {
                foreach (iterator_to_array($node->childNodes) as $c) {
                    if ($c instanceof DOMElement && preg_match('/^\d+$/', trim($c->textContent))) {
                        $node->removeChild($c);
                    }
                }
                $out .= "<$tag>" . e(trim($node->textContent)) . "</$tag>";
            } elseif (in_array($tag, ['ul', 'ol'], true)) {
                $out .= "<$tag>";
                foreach ($node->getElementsByTagName('li') as $li) {
                    $out .= '<li>' . e(trim($li->textContent)) . '</li>';
                }
                $out .= "</$tag>";
            } elseif ($tag === 'blockquote') {
                $cite = '';
                foreach (iterator_to_array($node->childNodes) as $c) {
                    if ($c instanceof DOMElement) {
                        $cite = trim($c->textContent);
                        $node->removeChild($c);
                    }
                }
                $out .= '<blockquote>' . e(trim($node->textContent)) . ($cite ? '<cite>' . e($cite) . '</cite>' : '') . '</blockquote>';
            } elseif ($tag === 'div' && $this->looksLikeStats($node)) {
                $out .= '<ul class="nv-stats">';
                foreach ($node->childNodes as $item) {
                    if ($item instanceof DOMElement) {
                        $parts = [];
                        foreach ($item->childNodes as $c) {
                            if ($c instanceof DOMElement) {
                                $parts[] = trim($c->textContent);
                            }
                        }
                        $out .= '<li><strong>' . e($parts[0] ?? '') . '</strong> ' . e($parts[1] ?? '') . '</li>';
                    }
                }
                $out .= '</ul>';
            } elseif ($tag === 'figure') {
                $img = $node->getElementsByTagName('img')->item(0);
                $cap = $node->getElementsByTagName('figcaption')->item(0);
                if ($img) {
                    $out .= '<figure><img src="' . e($img->getAttribute('src')) . '" alt="' . e($img->getAttribute('alt')) . '">'
                        . ($cap ? '<figcaption>' . e(trim($cap->textContent)) . '</figcaption>' : '') . '</figure>';
                }
            }
        }
        return $out ?: null;
    }

    protected function looksLikeStats(DOMElement $node): bool
    {
        $items = array_filter(iterator_to_array($node->childNodes), fn ($c) => $c instanceof DOMElement);
        if (count($items) < 2) {
            return false;
        }
        foreach ($items as $it) {
            $kids = array_values(array_filter(iterator_to_array($it->childNodes), fn ($c) => $c instanceof DOMElement));
            if (count($kids) !== 2 || !preg_match('/\d/', $kids[0]->textContent) || mb_strlen(trim($kids[0]->textContent)) > 16) {
                return false;
            }
        }
        return true;
    }

    protected function clean(DOMDocument $doc, DOMElement $el): string
    {
        // join drop-cap style splits ("F" + "ive years…") and keep inline emphasis
        $html = '';
        foreach ($el->childNodes as $c) {
            if ($c instanceof DOMElement && in_array(strtolower($c->nodeName), ['strong', 'em', 'b', 'i', 'a'], true)) {
                $tag = strtolower($c->nodeName);
                $href = $tag === 'a' ? ' href="' . e($c->getAttribute('href')) . '"' : '';
                $html .= "<$tag$href>" . e($c->textContent) . "</$tag>";
            } else {
                $html .= e($c->textContent);
            }
        }
        return $html;
    }
}
