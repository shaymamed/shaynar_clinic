// assets/js/main.js — Homepage JS

// ── Scroll-reveal animation ───────────────────────────────────────────────
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('visible');
            observer.unobserve(entry.target);
        }
    });
}, { threshold: 0.1 });

document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

// ── Header shadow on scroll ────────────────────────────────────────────────
window.addEventListener('scroll', () => {
    const hdr = document.querySelector('.site-header');
    if (hdr) hdr.style.boxShadow = scrollY > 20
        ? '0 4px 20px rgba(0,0,0,.12)'
        : '0 2px 8px rgba(0,0,0,.06)';
});
