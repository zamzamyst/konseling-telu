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
    if (form.method.toLowerCase() === 'get' || form.matches('[data-download]')) return; // unduhan tidak memuat ulang halaman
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

// Formulir bertanda [data-guard]: tanya dulu sebelum pindah halaman bila ada isian yang belum disimpan
const guard = document.querySelector('form[data-guard]');
if (guard) {
    const dialog = document.querySelector('[data-guard-dialog]');
    let dirty = guard.hasAttribute('data-dirty');
    let tujuan = null;
    guard.addEventListener('input', () => { dirty = true; });
    guard.addEventListener('change', () => { dirty = true; });
    guard.addEventListener('submit', () => { dirty = false; });
    // Tombol Kembali browser, muat ulang, atau tutup tab: peramban hanya mengizinkan peringatan bawaannya
    window.addEventListener('beforeunload', (e) => { if (dirty) e.preventDefault(); });
    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[href]');
        if (!dirty || !a || a.target || e.metaKey || e.ctrlKey || a.getAttribute('href').startsWith('#')) return;
        e.preventDefault();
        tujuan = a.href;
        dialog.showModal();
    });
    dialog.querySelector('[data-guard-stay]').addEventListener('click', () => dialog.close());
    dialog.querySelector('[data-guard-discard]').addEventListener('click', () => { dirty = false; location.href = tujuan; });
    dialog.querySelector('[data-guard-save]').addEventListener('click', () => {
        dialog.close(); // ditutup dulu agar pesan isian wajib dari peramban terlihat
        guard.requestSubmit(guard.querySelector('[value="draf"]'));
    });
}

// Pilih banyak laporan untuk diunduh sebagai ZIP
const pilihSemua = document.querySelector('[data-pilih-semua]');
if (pilihSemua) {
    const pilihan = [...document.querySelectorAll('[data-pilih]')];
    const tombol = document.querySelector('[data-unduh-zip]');
    const segarkan = () => {
        const n = pilihan.filter((c) => c.checked).length;
        tombol.disabled = n === 0;
        tombol.classList.toggle('opacity-50', n === 0);
        pilihSemua.checked = n > 0 && n === pilihan.length;
        pilihSemua.indeterminate = n > 0 && n < pilihan.length;
    };
    pilihSemua.addEventListener('change', () => { pilihan.forEach((c) => { c.checked = pilihSemua.checked; }); segarkan(); });
    pilihan.forEach((c) => c.addEventListener('change', segarkan));
    segarkan();
}

// Kalender registrasi: tampilkan satu bulan, pindah dengan tombol sebelumnya/berikutnya
const bulanKalender = [...document.querySelectorAll('[data-kalender] [data-bulan]')];
if (bulanKalender.length) {
    let aktif = Math.max(0, bulanKalender.findIndex((b) => b.hasAttribute('data-aktif')));
    const tampil = () => bulanKalender.forEach((b, i) => { b.hidden = i !== aktif; });
    bulanKalender.forEach((b) => b.querySelectorAll('[data-geser]').forEach((t) => t.addEventListener('click', () => {
        aktif += Number(t.dataset.geser);
        tampil();
        bulanKalender[aktif].querySelector(`[data-geser="${t.dataset.geser}"]:not(:disabled), [data-geser]:not(:disabled)`)?.focus();
    })));
    tampil();
}
