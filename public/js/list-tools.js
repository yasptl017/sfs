// Navigation helpers for all screens: back-to-top button, "/" jumps to the search box, Alt+Left / Alt+Right = previous / next page.
(function () {
    const btn = document.createElement('button');
    btn.id = 'backToTop';
    btn.type = 'button';
    btn.title = 'Back to top';
    btn.setAttribute('aria-label', 'Back to top');
    btn.textContent = '↑';
    btn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
        document.querySelectorAll('.overflow-x-auto').forEach((el) => { el.scrollTop = 0; });
    });
    document.addEventListener('DOMContentLoaded', () => document.body.appendChild(btn));
    const toggle = () => btn.classList.toggle('show', window.scrollY > 400);
    window.addEventListener('scroll', toggle, { passive: true });

    const typing = (el) => el && (el.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(el.tagName));
    document.addEventListener('keydown', (e) => {
        if (e.key === '/' && !typing(document.activeElement) && !e.ctrlKey && !e.metaKey && !e.altKey) {
            const search = document.querySelector('main input[name="q"], main input[name="search"], main input[type="search"]');
            if (search) {
                e.preventDefault();
                search.focus();
                search.select();
            }
        }
        if (e.altKey && (e.key === 'ArrowLeft' || e.key === 'ArrowRight') && !typing(document.activeElement)) {
            const link = document.querySelector(e.key === 'ArrowLeft' ? 'main a[rel="prev"]' : 'main a[rel="next"]');
            if (link) {
                e.preventDefault();
                window.location = link.href;
            }
        }
    });
})();

// Column resize: drag the right edge of a heading; double-click the edge to restore automatic widths.
// Widths are remembered per page and table in this browser.
(function () {
    const MIN = 40;
    const keyOf = (t, i) => 'sfs.cols:' + location.pathname + ':' + i;

    function freeze(table) {
        if (table.classList.contains('resized')) return;
        const ths = [...table.tHead.rows[0].cells];
        const widths = ths.map((th) => th.getBoundingClientRect().width);
        table.classList.add('resized');
        table.style.width = widths.reduce((a, b) => a + b, 0) + 'px';
        ths.forEach((th, c) => { th.style.width = widths[c] + 'px'; });
    }

    function apply(table, widths) {
        const ths = [...table.tHead.rows[0].cells];
        if (widths.length !== ths.length) return;
        table.classList.add('resized');
        table.style.width = widths.reduce((a, b) => a + b, 0) + 'px';
        ths.forEach((th, c) => { th.style.width = widths[c] + 'px'; });
    }

    function save(table, k) {
        const w = [...table.tHead.rows[0].cells].map((th) => Math.round(th.getBoundingClientRect().width));
        try { localStorage.setItem(k, JSON.stringify(w)); } catch (e) { /* storage full or blocked */ }
    }

    function reset(table, k) {
        table.classList.remove('resized');
        table.style.width = '';
        [...table.tHead.rows[0].cells].forEach((th) => { th.style.width = ''; });
        try { localStorage.removeItem(k); } catch (e) { /* ignore */ }
    }

    function setup(table, index) {
        const head = table.tHead && table.tHead.rows[0];
        if (!head || head.cells.length < 2 || table.querySelector('thead input, thead select')) return;
        const k = keyOf(table, index);
        [...head.cells].forEach((th, c) => {
            const h = document.createElement('span');
            h.className = 'col-resizer';
            h.title = 'Drag to resize the column - double-click to reset all columns';
            th.appendChild(h);
            h.addEventListener('click', (e) => { e.stopPropagation(); e.preventDefault(); });
            h.addEventListener('dblclick', (e) => { e.stopPropagation(); reset(table, k); });
            h.addEventListener('pointerdown', (e) => {
                e.preventDefault();
                e.stopPropagation();
                freeze(table);
                const startX = e.clientX;
                const startW = th.getBoundingClientRect().width;
                const startTable = table.getBoundingClientRect().width;
                h.setPointerCapture(e.pointerId);
                document.body.classList.add('col-resizing');
                const move = (ev) => {
                    const w = Math.max(MIN, startW + ev.clientX - startX);
                    th.style.width = w + 'px';
                    table.style.width = (startTable + w - startW) + 'px';
                };
                const up = () => {
                    h.removeEventListener('pointermove', move);
                    h.removeEventListener('pointerup', up);
                    h.removeEventListener('pointercancel', up);
                    document.body.classList.remove('col-resizing');
                    save(table, k);
                };
                h.addEventListener('pointermove', move);
                h.addEventListener('pointerup', up);
                h.addEventListener('pointercancel', up);
            });
        });
        try {
            const saved = JSON.parse(localStorage.getItem(k) || 'null');
            if (Array.isArray(saved)) apply(table, saved);
        } catch (e) { /* ignore */ }
    }

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('main table.data-table, table.data-table').forEach((t, i) => {
            if (!t.closest('.no-resize')) setup(t, i);
        });
    });
})();
