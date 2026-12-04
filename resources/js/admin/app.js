import { Editor, Node, Mark, mergeAttributes } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Link from '@tiptap/extension-link';
import Placeholder from '@tiptap/extension-placeholder';
import Sortable from 'sortablejs';
import Chart from 'chart.js/auto';
import jsVectorMap from 'jsvectormap';
import 'jsvectormap/dist/maps/world.js';
import 'jsvectormap/dist/jsvectormap.min.css';

/* ---------- TipTap extensions matching the theme article blocks ---------- */
const StatsList = Node.create({
    name: 'statsList',
    group: 'block list',
    content: 'listItem+',
    priority: 1000,
    parseHTML() { return [{ tag: 'ul.nv-stats' }]; },
    renderHTML({ HTMLAttributes }) { return ['ul', mergeAttributes(HTMLAttributes, { class: 'nv-stats' }), 0]; },
});

const Cite = Mark.create({
    name: 'cite',
    parseHTML() { return [{ tag: 'cite' }]; },
    renderHTML() { return ['cite', 0]; },
});

const Figure = Node.create({
    name: 'figure',
    group: 'block',
    atom: true,
    draggable: true,
    addAttributes() { return { src: { default: null }, alt: { default: '' }, caption: { default: '' } }; },
    parseHTML() {
        return [
            { tag: 'figure', getAttrs: el => { const i = el.querySelector('img'); const c = el.querySelector('figcaption'); return i ? { src: i.getAttribute('src'), alt: i.getAttribute('alt') || '', caption: c ? c.textContent : '' } : false; } },
            { tag: 'img[src]', getAttrs: el => ({ src: el.getAttribute('src'), alt: el.getAttribute('alt') || '', caption: '' }) },
        ];
    },
    renderHTML({ node }) {
        const img = ['img', { src: node.attrs.src, alt: node.attrs.alt }];
        return node.attrs.caption ? ['figure', {}, img, ['figcaption', {}, node.attrs.caption]] : ['figure', {}, img];
    },
});

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine;

    /* Rich text editor bound to a Livewire property: x-data="richEditor($wire.entangle('body'))" */
    Alpine.data('richEditor', (model) => {
        let editor;
        return {
            content: model,
            state: 0,
            init() {
                const el = this.$refs.editor;
                editor = new Editor({
                    element: el,
                    extensions: [
                        StarterKit.configure({ heading: { levels: [2, 3] }, link: false }),
                        Link.configure({ openOnClick: false, autolink: true, HTMLAttributes: { rel: 'noopener' } }),
                        Placeholder.configure({ placeholder: el.dataset.placeholder || 'Start writing…' }),
                        StatsList, Cite, Figure,
                    ],
                    content: this.content || '',
                    editorProps: { attributes: { class: 'prose-editor' } },
                    onUpdate: ({ editor }) => { this.content = editor.getHTML(); },
                    onSelectionUpdate: () => { this.state++; },
                    onTransaction: () => { this.state++; },
                });
                this.$watch('content', (v) => { if (editor && v !== editor.getHTML()) editor.commands.setContent(v || '', false); });
                window.addEventListener('media-selected', (e) => {
                    if (e.detail.target !== this.$el.dataset.mediaTarget) return;
                    const caption = window.prompt('Caption (optional)', '') || '';
                    editor.chain().focus().insertContent({ type: 'figure', attrs: { src: e.detail.url, alt: e.detail.alt || '', caption } }).run();
                });
            },
            is(name, attrs) { this.state; return editor ? editor.isActive(name, attrs) : false; },
            run(cmd, arg) {
                const c = editor.chain().focus();
                switch (cmd) {
                    case 'bold': c.toggleBold().run(); break;
                    case 'italic': c.toggleItalic().run(); break;
                    case 'h2': c.toggleHeading({ level: 2 }).run(); break;
                    case 'h3': c.toggleHeading({ level: 3 }).run(); break;
                    case 'ul': c.toggleBulletList().run(); break;
                    case 'ol': c.toggleOrderedList().run(); break;
                    case 'quote': c.toggleBlockquote().run(); break;
                    case 'cite': c.toggleMark('cite').run(); break;
                    case 'undo': c.undo().run(); break;
                    case 'redo': c.redo().run(); break;
                    case 'hr': c.setHorizontalRule().run(); break;
                    case 'stats':
                        c.insertContent('<ul class="nv-stats"><li><p><strong>62%</strong> of deals included a direct lender</p></li><li><p><strong>4.5 wks</strong> faster time to close</p></li><li><p><strong>+180 bps</strong> average pricing premium</p></li></ul>').run();
                        break;
                    case 'link': {
                        const prev = editor.getAttributes('link').href || '';
                        const url = window.prompt('Link URL (leave empty to remove)', prev);
                        if (url === null) return;
                        if (url === '') c.extendMarkRange('link').unsetLink().run();
                        else c.extendMarkRange('link').setLink({ href: url, target: /^https?:\/\//.test(url) && !url.includes(location.host) ? '_blank' : null }).run();
                        break;
                    }
                }
            },
            destroy() { editor && editor.destroy(); },
        };
    });

    /* Drag & drop ordering: x-sortable="methodName" on the list, data-sort-id on children, [data-handle] as handle */
    Alpine.directive('sortable', (el, { expression }, { evaluateLater, cleanup }) => {
        const call = evaluateLater(expression);
        const s = Sortable.create(el, {
            handle: '[data-handle]', animation: 160, ghostClass: 'opacity-40', draggable: '[data-sort-id]',
            onEnd(evt) {
                if (evt.oldDraggableIndex === evt.newDraggableIndex) return;
                const ids = Array.from(el.querySelectorAll(':scope > [data-sort-id]')).map(n => n.dataset.sortId);
                // restore DOM order; Livewire re-renders in the new order
                const item = evt.item; const ref = el.children[evt.oldIndex > evt.newIndex ? evt.oldIndex + 1 : evt.oldIndex];
                el.insertBefore(item, ref || null);
                call(() => {}, { params: [ids, evt.oldDraggableIndex, evt.newDraggableIndex] });
            },
        });
        cleanup(() => s.destroy());
    });

    /* Line/bar charts: x-data="nvChart(config)" */
    Alpine.data('nvChart', (cfg) => ({
        chart: null,
        init() {
            const css = getComputedStyle(document.documentElement);
            Chart.defaults.font.family = 'Schibsted Grotesk, system-ui, sans-serif';
            Chart.defaults.color = '#6B7584';
            this.chart = new Chart(this.$refs.canvas, cfg);
            this.$el.addEventListener('chart-update', (e) => { this.chart.data = e.detail.data; this.chart.update(); });
        },
        destroy() { this.chart && this.chart.destroy(); },
    }));

    /* World map: x-data="nvMap({ US: 12, GB: 4 })" */
    Alpine.data('nvMap', (values) => ({
        init() {
            const max = Math.max(1, ...Object.values(values));
            new jsVectorMap({
                selector: this.$refs.map, map: 'world', zoomButtons: false, zoomOnScroll: false,
                regionStyle: { initial: { fill: '#E6E3DA', stroke: '#fff', strokeWidth: .4 }, hover: { fillOpacity: .8 } },
                series: { regions: [{ attribute: 'fill', scale: ['#F5E6C6', '#1B3150'], normalizeFunction: 'polynomial', values, min: 0, max }] },
                onRegionTooltipShow(e, tooltip, code) { tooltip.text(tooltip.text() + ' — ' + (values[code] || 0) + ' visitors', true); },
            });
        },
    }));

    Alpine.data('copyText', () => ({
        copied: false,
        copy(text) { navigator.clipboard.writeText(text).then(() => { this.copied = true; setTimeout(() => this.copied = false, 1400); }); },
    }));
});

/* Confirm dialogs for destructive Livewire actions: wire:confirm is built in; this adds a fallback for links */
document.addEventListener('click', (e) => {
    const a = e.target.closest('[data-confirm]');
    if (a && !window.confirm(a.dataset.confirm)) { e.preventDefault(); e.stopPropagation(); }
}, true);
