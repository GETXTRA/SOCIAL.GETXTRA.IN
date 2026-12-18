import Alpine from 'alpinejs';
import QRCode from 'qrcode';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

async function postJson(url) {
    return fetch(url, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
        credentials: 'same-origin',
    });
}

/* ---------- Theme (light / dark / system) ---------- */
function applyTheme(theme) {
    const dark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
    document.documentElement.classList.toggle('dark', dark);
}

Alpine.store('theme', {
    value: localStorage.getItem('theme') || document.documentElement.dataset.theme || 'system',
    set(theme) {
        this.value = theme;
        localStorage.setItem('theme', theme);
        applyTheme(theme);
    },
    toggle() {
        this.set(document.documentElement.classList.contains('dark') ? 'light' : 'dark');
    },
});
window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => applyTheme(Alpine.store('theme').value));

/* ---------- Collapsible sidebar ---------- */
Alpine.store('sidebar', {
    collapsed: localStorage.getItem('sidebar-collapsed') === '1',
    mobileOpen: false,
    toggle() {
        this.collapsed = !this.collapsed;
        localStorage.setItem('sidebar-collapsed', this.collapsed ? '1' : '0');
    },
});

/* ---------- Command palette / advanced search (Ctrl+K) ---------- */
Alpine.data('commandPalette', (items = []) => ({
    open: false,
    query: '',
    active: 0,
    items,
    get results() {
        const q = this.query.trim().toLowerCase();
        if (!q) return this.items.slice(0, 12);
        return this.items
            .filter((i) => (i.label + ' ' + (i.keywords || '') + ' ' + (i.group || '')).toLowerCase().includes(q))
            .slice(0, 12);
    },
    show() {
        this.open = true;
        this.query = '';
        this.active = 0;
        this.$nextTick(() => this.$refs.search?.focus());
    },
    move(step) {
        const n = this.results.length;
        if (n) this.active = (this.active + step + n) % n;
    },
    go(item = this.results[this.active]) {
        if (item) window.location.href = item.url;
    },
}));

/* ---------- Notifications bell (polls every 30 s) ---------- */
Alpine.data('notifications', (endpoint, readEndpoint) => ({
    open: false,
    unread: 0,
    items: [],
    async load() {
        try {
            const res = await fetch(endpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
            if (!res.ok) return;
            const data = await res.json();
            this.unread = data.unread;
            this.items = data.items;
        } catch (e) {
            /* offline: try again on next tick */
        }
    },
    init() {
        this.load();
        setInterval(() => document.visibilityState === 'visible' && this.load(), 30000);
    },
    async markAllRead() {
        await postJson(readEndpoint);
        this.unread = 0;
        this.items = this.items.map((i) => ({ ...i, read: true }));
    },
}));

/* ---------- Interactive product walkthrough ---------- */
Alpine.data('tour', (steps, completeUrl, autostart = false) => ({
    steps,
    index: 0,
    active: false,
    box: { top: 0, left: 0, width: 0, height: 0 },
    init() {
        if (autostart && window.innerWidth >= 1024) setTimeout(() => this.start(), 600);
        window.addEventListener('resize', () => this.active && this.position());
        window.addEventListener('start-tour', () => this.start());
    },
    get step() {
        return this.steps[this.index];
    },
    start() {
        this.index = 0;
        this.active = true;
        this.$nextTick(() => this.position());
    },
    position() {
        const el = document.querySelector(this.step.target);
        if (!el) return;
        el.scrollIntoView({ block: 'nearest' });
        const r = el.getBoundingClientRect();
        this.box = { top: r.top - 6, left: r.left - 6, width: r.width + 12, height: r.height + 12 };
    },
    next() {
        if (this.index < this.steps.length - 1) {
            this.index++;
            this.$nextTick(() => this.position());
        } else {
            this.finish();
        }
    },
    prev() {
        if (this.index > 0) {
            this.index--;
            this.$nextTick(() => this.position());
        }
    },
    finish() {
        this.active = false;
        postJson(completeUrl);
    },
}));

/* ---------- 2FA QR code (rendered client-side, the secret never leaves the page) ---------- */
Alpine.data('qrCode', (text) => ({
    async init() {
        this.$el.innerHTML = await QRCode.toString(text, { type: 'svg', margin: 1, width: 192 });
    },
}));

/* ---------- Copy to clipboard ---------- */
Alpine.data('copy', (text) => ({
    copied: false,
    async copy() {
        await navigator.clipboard.writeText(text);
        this.copied = true;
        setTimeout(() => (this.copied = false), 1500);
    },
}));

window.Alpine = Alpine;
Alpine.start();
