import './bootstrap';

// Interaksi kecil tanpa library. Semua halaman tetap berfungsi tanpa JavaScript.
const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Konten muncul bertahap: tiap blok langsung di bawah [data-stagger] diberi urutan
document.querySelectorAll('[data-stagger]').forEach((wrap) => {
    [...wrap.children].forEach((el, i) => {
        if (el.matches('script, template, [data-no-reveal]')) return;
        el.style.setProperty('--i', Math.min(i, 8));
        el.classList.add('reveal');
    });
});

// Label kolom untuk tabel versi kartu di ponsel
document.querySelectorAll('table.table-reflow').forEach((table) => {
    const heads = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());
    table.querySelectorAll('tbody tr').forEach((tr) => {
        [...tr.children].forEach((td, i) => { if (!td.hasAttribute('colspan') && heads[i]) td.dataset.label = heads[i]; });
    });
});

// Angka statistik dihitung naik: <span data-count="19">19</span>
document.querySelectorAll('[data-count]').forEach((el) => {
    const target = Number(el.dataset.count);
    if (reduceMotion || !Number.isFinite(target) || target <= 0) return;
    const duration = Math.min(1200, 500 + target * 20);
    const start = performance.now();
    const step = (t) => {
        const p = Math.min(1, (t - start) / duration);
        el.textContent = Math.round(target * (1 - Math.pow(1 - p, 3)));
        if (p < 1) requestAnimationFrame(step);
    };
    el.textContent = '0';
    requestAnimationFrame(step);
});

// Tombol kirim menampilkan status memproses agar tidak ditekan dua kali
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (form.method.toLowerCase() === 'get') return;
    const button = e.submitter ?? form.querySelector('[type="submit"]');
    if (!button || button.dataset.busy !== undefined) return;
    // Tidak di-disable agar nilai name=aksi tetap terkirim; cukup ditandai sibuk
    button.dataset.busy = '';
    button.setAttribute('aria-busy', 'true');
    button.insertAdjacentHTML('afterbegin', '<span class="spinner" aria-hidden="true"></span>');
});

// Posisi gulir dipertahankan saat berpindah filter/slot di halaman yang sama
const scrollKey = 'scroll:' + location.pathname;
const savedScroll = sessionStorage.getItem(scrollKey);
if (savedScroll !== null) {
    sessionStorage.removeItem(scrollKey);
    window.scrollTo({ top: Number(savedScroll), behavior: 'instant' });
}
const saveScroll = () => sessionStorage.setItem(scrollKey, String(window.scrollY));
document.addEventListener('click', (e) => {
    const a = e.target.closest('a[href]');
    if (!a || a.target || e.metaKey || e.ctrlKey) return;
    const url = new URL(a.href, location.href);
    if (url.origin === location.origin && url.pathname === location.pathname && !url.hash) saveScroll();
});
document.addEventListener('change', (e) => {
    if (e.target.form?.method.toLowerCase() === 'get') saveScroll();
});
// Popup menu (Pengaturan di bilah bawah): tutup saat klik di luar atau tekan Escape
document.addEventListener('click', (e) => {
    document.querySelectorAll('details[data-popover][open]').forEach((d) => d.contains(e.target) || d.removeAttribute('open'));
});
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') document.querySelectorAll('details[data-popover][open]').forEach((d) => d.removeAttribute('open'));
});

// Bilah bawah yang bisa digeser: tampilkan menu aktif
document.querySelector('[data-nav-scroll] [aria-current="page"]')?.scrollIntoView({ block: 'nearest', inline: 'center' });

// Form POST yang kembali ke halaman ini (pilih/lepas slot) menandai diri dengan data-keep-scroll
document.addEventListener('submit', (e) => {
    if (e.target.matches('[data-keep-scroll]')) saveScroll();
});

// Pesan sukses menghilang sendiri setelah beberapa detik
document.querySelectorAll('[data-autohide]').forEach((el) => {
    setTimeout(() => {
        el.style.transition = 'opacity .4s, transform .4s, margin .4s, max-height .4s, padding .4s';
        el.style.maxHeight = el.offsetHeight + 'px';
        requestAnimationFrame(() => {
            Object.assign(el.style, { opacity: '0', transform: 'translateY(-6px)', maxHeight: '0', marginTop: '0', marginBottom: '0', paddingTop: '0', paddingBottom: '0' });
        });
        setTimeout(() => el.remove(), 450);
    }, 5000);
});

// Kilau mengikuti kursor pada kartu bertanda [data-glow]
if (!reduceMotion && window.matchMedia('(pointer: fine)').matches) {
    document.addEventListener('pointermove', (e) => {
        const card = e.target.closest?.('[data-glow]');
        if (!card) return;
        const r = card.getBoundingClientRect();
        card.style.setProperty('--gx', `${e.clientX - r.left}px`);
        card.style.setProperty('--gy', `${e.clientY - r.top}px`);
    });
}
