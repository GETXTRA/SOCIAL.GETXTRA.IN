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

/* ---------- Media upload (XHR for progress) ---------- */
function uploadXhr(url, files, onProgress) {
    return new Promise((resolve) => {
        const form = new FormData();
        [...files].forEach((f) => form.append('files[]', f));
        const xhr = new XMLHttpRequest();
        xhr.open('POST', url);
        xhr.setRequestHeader('X-CSRF-TOKEN', csrf());
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.upload.onprogress = (e) => e.lengthComputable && onProgress(Math.round((e.loaded / e.total) * 100));
        xhr.onload = () => {
            let data = {};
            try {
                data = JSON.parse(xhr.responseText);
            } catch (e) {
                data = { errors: [xhr.status === 413 ? 'The file is larger than the server allows.' : 'Upload failed (' + xhr.status + ').'] };
            }
            const errors = data.errors ? (Array.isArray(data.errors) ? data.errors : Object.values(data.errors).flat()) : [];
            if (data.message && !errors.length && xhr.status >= 400) errors.push(data.message);
            resolve({ media: data.media || [], errors });
        };
        xhr.onerror = () => resolve({ media: [], errors: ['Network error while uploading.'] });
        xhr.send(form);
    });
}

Alpine.data('uploader', (url) => ({
    over: false,
    busy: false,
    progress: 0,
    errors: [],
    async upload(files) {
        if (!files.length) return;
        this.busy = true;
        this.progress = 0;
        const result = await uploadXhr(url, files, (p) => (this.progress = p));
        this.busy = false;
        this.errors = result.errors;
        if (result.media.length) window.location.reload();
    },
}));

/* ---------- Post composer ---------- */
Alpine.data('composer', (cfg) => ({
    ...cfg,
    uploading: false,
    progress: 0,
    uploadErrors: [],
    library: { open: false, items: [], loaded: false },
    get hasInstagram() {
        return this.accounts.some((id) => this.platforms[id] === 'instagram');
    },
    get hasFacebook() {
        return this.accounts.some((id) => this.platforms[id] === 'facebook');
    },
    get hashtags() {
        return (this.caption.match(/#[\p{L}\p{N}_]+/gu) || []).length;
    },
    get captionTooLong() {
        return this.hasInstagram && (this.caption.length > 2200 || this.hashtags > 30);
    },
    get warnings() {
        const w = [];
        const videos = this.media.filter((m) => m.type === 'video').length;
        if (this.kind === 'reel' && (this.media.length !== 1 || videos !== 1)) w.push('A Reel needs exactly one video.');
        if (this.kind === 'story' && this.media.length !== 1) w.push('A Story needs exactly one photo or video.');
        if (this.hasInstagram && this.media.length === 0) w.push('Instagram needs at least one photo or video.');
        if (this.hasFacebook && this.kind === 'post' && videos > 0 && this.media.length > 1) w.push('Facebook: several photos or one video, not both.');
        if (this.hasInstagram && this.kind === 'post') {
            this.media.filter((m) => m.type === 'image' && m.width && m.height).forEach((m) => {
                const r = m.width / m.height;
                if (r < 0.8 || r > 1.91) w.push(`"${m.name}" will get white borders to fit Instagram's 4:5–1.91:1 limits.`);
            });
        }
        return w;
    },
    move(i, step) {
        const j = i + step;
        if (j < 0 || j >= this.media.length) return;
        [this.media[i], this.media[j]] = [this.media[j], this.media[i]];
    },
    selected(item) {
        return this.media.some((m) => m.id === item.id);
    },
    toggle(item) {
        if (this.selected(item)) this.media = this.media.filter((m) => m.id !== item.id);
        else if (this.media.length < 10) this.media.push(item);
    },
    async openLibrary() {
        this.library.open = true;
        if (this.library.loaded) return;
        const res = await fetch(this.libraryUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        this.library.items = res.ok ? await res.json() : [];
        this.library.loaded = true;
    },
    async uploadFiles(files) {
        if (!files.length) return;
        this.uploading = true;
        this.progress = 0;
        const result = await uploadXhr(this.uploadUrl, files, (p) => (this.progress = p));
        this.uploading = false;
        this.uploadErrors = result.errors;
        result.media.forEach((m) => this.media.length < 10 && this.media.push(m));
        this.library.items = [...result.media, ...this.library.items];
    },
}));

/* ---------- Calendar drag and drop ---------- */
Alpine.data('calendar', (baseUrl) => ({
    dragging: null,
    hover: null,
    message: '',
    async drop(date) {
        this.hover = null;
        if (!this.dragging) return;
        const res = await fetch(`${baseUrl}/${this.dragging}`, {
            method: 'PATCH',
            headers: { 'X-CSRF-TOKEN': csrf(), Accept: 'application/json', 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ date }),
        });
        const data = await res.json().catch(() => ({}));
        this.dragging = null;
        this.message = data.message || (res.ok ? 'Moved.' : 'Could not move the post.');
        if (res.ok) setTimeout(() => window.location.reload(), 600);
        else setTimeout(() => (this.message = ''), 3500);
    },
}));

window.Alpine = Alpine;
Alpine.start();
