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
