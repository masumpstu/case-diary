import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import { scanner } from './scanner';

const CD = (window.CD = window.CD || {});
const BN_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

/** Show digits in Bangla or English depending on the user's setting. */
window.cdNum = function (n) {
    const s = n === null || n === undefined ? '' : String(n);
    return CD.numerals === 'bn' ? s.replace(/[0-9]/g, (d) => BN_DIGITS[d]) : s;
};

/** How many SMS parts a message needs (Bangla text uses Unicode: 70/67 characters). */
window.smsSegments = function (text) {
    text = text || '';
    if (!text.length) return 0;
    const unicode = /[^\u0000-\u007F]/.test(text);
    const single = unicode ? 70 : 160;
    const multi = unicode ? 67 : 153;
    return text.length <= single ? 1 : Math.ceil(text.length / multi);
};

async function getJson(url, params = {}) {
    const u = new URL(url, window.location.origin);
    Object.entries(params).forEach(([k, v]) => v !== undefined && v !== null && v !== '' && u.searchParams.set(k, v));
    const res = await fetch(u, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    return res.json();
}

async function postJson(url, body = {}) {
    const res = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CD.csrf, 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(body),
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw Object.assign(new Error(data.message || 'HTTP ' + res.status), { data });
    return data;
}
window.cdPost = postJson;

function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const raw = atob(base64);
    return Uint8Array.from([...raw].map((c) => c.charCodeAt(0)));
}

const t = (bn, en) => (CD.locale === 'en' ? en : bn);

/* ---------------------------------------------------------------- shell */
function appShell() {
    return {
        sidebar: false,
        loading: false,
        init() {
            if ('serviceWorker' in navigator && CD.sw) {
                navigator.serviceWorker.register(CD.sw, { scope: new URL('./', CD.sw).pathname }).catch(() => {});
            }
            window.addEventListener('beforeunload', () => (this.loading = true));
            window.addEventListener('pageshow', () => (this.loading = false));
            window.addEventListener('enable-push', () => this.enablePush());
            document.addEventListener('submit', (e) => {
                const form = e.target;
                if (form.target !== '_blank' && !e.defaultPrevented) {
                    form.querySelectorAll('button[type=submit],button:not([type])').forEach((b) => setTimeout(() => (b.disabled = true), 0));
                    setTimeout(() => form.querySelectorAll('button').forEach((b) => (b.disabled = false)), 8000);
                }
            });
        },
        toggleDark() {
            const dark = !document.documentElement.classList.contains('dark');
            document.documentElement.classList.toggle('dark', dark);
            localStorage.setItem('cd-dark', dark ? 'dark' : 'light');
        },
        fontScale(step) {
            let s = parseFloat(localStorage.getItem('cd-font-scale') || '1');
            s = step === 0 ? 1 : Math.min(1.3, Math.max(0.85, +(s + step * 0.075).toFixed(3)));
            localStorage.setItem('cd-font-scale', s);
            document.documentElement.style.setProperty('--fs-scale', s);
        },
        async enablePush() {
            if (!('serviceWorker' in navigator) || !('PushManager' in window) || !CD.vapid || !CD.push) {
                alert(t('এই ব্রাউজারে পুশ নোটিফিকেশন চালু করা যাচ্ছে না।', 'Push notifications are not available in this browser.'));
                return;
            }
            try {
                const perm = await Notification.requestPermission();
                if (perm !== 'granted') return;
                const reg = await navigator.serviceWorker.ready;
                let sub = await reg.pushManager.getSubscription();
                if (!sub) sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: urlBase64ToUint8Array(CD.vapid) });
                const json = sub.toJSON();
                json.contentEncoding = (PushManager.supportedContentEncodings || ['aes128gcm'])[0];
                await postJson(CD.push, json);
                alert(t('পুশ নোটিফিকেশন চালু হয়েছে।', 'Push notifications are on.'));
            } catch (e) {
                alert(t('পুশ চালু করা গেল না: ', 'Could not turn on push: ') + e.message);
            }
        },
    };
}

function globalSearch(url) {
    return {
        q: '',
        open: false,
        results: [],
        async run() {
            if (this.q.trim().length < 2) {
                this.results = [];
                this.open = false;
                return;
            }
            try {
                const d = await getJson(url, { q: this.q });
                this.results = [
                    ...(d.cases || []).map((c) => ({ type: t('মামলা', 'Case'), title: c.label, sub: '', url: c.url })),
                    ...(d.clients || []).map((c) => ({ type: t('মক্কেল', 'Client'), title: c.label, sub: '', url: c.url })),
                ];
                this.open = this.results.length > 0;
            } catch (e) {
                this.results = [];
            }
        },
    };
}

function bell(feedUrl, readUrl) {
    return {
        open: false,
        unread: 0,
        items: [],
        async load() {
            try {
                const d = await getJson(feedUrl);
                this.unread = d.unread;
                this.items = d.items;
            } catch (e) {}
            setTimeout(() => this.load(), 120000);
        },
        async toggle() {
            this.open = !this.open;
            if (this.open && this.unread > 0) {
                try {
                    await postJson(readUrl);
                    this.unread = 0;
                } catch (e) {}
            }
        },
    };
}

function dashStats(url) {
    return {
        ready: false,
        v: {},
        async load() {
            try {
                const d = await getJson(url);
                this.v = d.formatted;
                this.ready = true;
            } catch (e) {
                this.ready = true;
            }
        },
    };
}

function courtPicker({ selected, searchUrl, treeUrl, storeUrl }) {
    return {
        selected,
        query: '',
        results: [],
        active: 0,
        open: false,
        cascade: false,
        tree: {},
        division: '',
        district: '',
        courts: [],
        async openList() {
            this.open = true;
            if (!this.results.length) await this.search();
        },
        async search() {
            try {
                this.results = await getJson(searchUrl, { q: this.query });
                this.active = 0;
                this.open = true;
            } catch (e) {
                this.results = [];
            }
        },
        move(step) {
            if (!this.results.length) return;
            this.active = (this.active + step + this.results.length) % this.results.length;
        },
        choose(r) {
            if (!r) return;
            this.selected = { id: r.id, label: r.label };
            this.query = '';
            this.open = false;
            this.$dispatch('court-selected', this.selected);
        },
        clear() {
            this.selected = null;
            this.query = '';
        },
        async loadTree() {
            if (Object.keys(this.tree).length) return;
            try {
                this.tree = await getJson(treeUrl);
            } catch (e) {}
        },
        async loadDistrict() {
            this.courts = [];
            if (!this.district) return;
            try {
                this.courts = await getJson(searchUrl, { district: this.district, strict: 1 });
            } catch (e) {}
        },
        async addCustom(name) {
            name = (name || '').trim();
            if (!name) return;
            try {
                const c = await postJson(storeUrl, { name_bn: name, district: this.district || null });
                this.choose(c);
                this.cascade = false;
            } catch (e) {
                alert(e.message);
            }
        },
    };
}

function clientPicker({ selected, url }) {
    return {
        selected,
        query: '',
        results: [],
        open: false,
        async search() {
            try {
                this.results = await getJson(url, { q: this.query });
            } catch (e) {
                this.results = [];
            }
        },
    };
}

function casePicker(searchUrl, initial = null) {
    return {
        q: '',
        results: [],
        selected: initial,
        async run() {
            if (this.q.trim().length < 2) {
                this.results = [];
                return;
            }
            try {
                const d = await getJson(searchUrl, { q: this.q });
                this.results = (d.cases || []).map((c) => ({ id: c.id, label: c.label }));
            } catch (e) {
                this.results = [];
            }
        },
    };
}

function hearingCalendar(eventsUrl) {
    return {
        cal: null,
        async init() {
            if (this.cal) return;
            const [{ Calendar }, dayGrid, timeGrid, list, interaction, bnLocale] = await Promise.all([
                import('@fullcalendar/core'),
                import('@fullcalendar/daygrid'),
                import('@fullcalendar/timegrid'),
                import('@fullcalendar/list'),
                import('@fullcalendar/interaction'),
                import('@fullcalendar/core/locales/bn'),
            ]);
            const mobile = window.matchMedia('(max-width: 640px)').matches;
            const bn = CD.locale !== 'en';
            this.cal = new Calendar(this.$refs.cal, {
                plugins: [dayGrid.default, timeGrid.default, list.default, interaction.default],
                initialView: mobile ? 'listWeek' : 'dayGridMonth',
                firstDay: 6,
                height: 'auto',
                locales: [bnLocale.default],
                locale: bn ? 'bn' : 'en',
                headerToolbar: { left: 'prev,next today', center: 'title', right: mobile ? 'dayGridMonth,listWeek' : 'dayGridMonth,timeGridWeek,timeGridDay,listWeek' },
                buttonText: bn ? { today: 'আজ', month: 'মাস', week: 'সপ্তাহ', day: 'দিন', list: 'তালিকা' } : { list: 'List' },
                noEventsContent: bn ? 'কোনো শুনানি নেই' : 'No hearings',
                dayMaxEvents: 4,
                events: (info, ok, fail) => getJson(eventsUrl, { start: info.startStr.slice(0, 10), end: info.endStr.slice(0, 10) }).then(ok).catch(fail),
                dayCellContent: (arg) => ({ html: window.cdNum(arg.dayNumberText.replace(/\D/g, '') || arg.dayNumberText) }),
                eventClick: (info) => {
                    if (info.event.url) {
                        info.jsEvent.preventDefault();
                        window.location.href = info.event.url;
                    }
                },
                eventDidMount: (info) => {
                    const p = info.event.extendedProps;
                    if (p.purpose || p.court) info.el.title = [info.event.title, p.purpose, p.court].filter(Boolean).join('\n');
                },
                dateClick: (info) => {
                    if (this.$refs.cal.dataset.addUrl) window.location.href = this.$refs.cal.dataset.addUrl + '?date=' + info.dateStr;
                },
            });
            this.cal.render();
        },
    };
}

function richEditor(initialHtml) {
    return {
        init() {
            this.$refs.area.innerHTML = initialHtml || '<p><br></p>';
            this.sync();
            const form = this.$el.closest('form');
            if (form) form.addEventListener('submit', () => this.sync());
        },
        exec(cmd, val = null) {
            this.$refs.area.focus();
            document.execCommand(cmd, false, val);
            this.sync();
        },
        sync() {
            this.$refs.input.value = this.$refs.area.innerHTML;
        },
    };
}

function themeEditor({ theme, presets, googleFonts }) {
    const loaded = new Set();
    return {
        t: { ...theme },
        init() {
            this.$watch('t', () => this.apply(), { deep: true });
            this.apply();
        },
        applyPreset(key) {
            const p = presets[key];
            if (!p) return;
            ['primary', 'secondary', 'accent', 'background', 'surface', 'text'].forEach((k) => p[k] && (this.t[k] = p[k]));
            if (p.heading_font) this.t.heading_font = p.heading_font;
            if (p.body_font) this.t.body_font = p.body_font;
            this.t.preset = key;
        },
        loadFont(name) {
            if (!name || loaded.has(name) || !googleFonts.includes(name)) return;
            loaded.add(name);
            const link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = 'https://fonts.googleapis.com/css2?family=' + name.replace(/ /g, '+') + ':wght@400;600;700&display=swap';
            document.head.appendChild(link);
        },
        apply() {
            const s = document.documentElement.style;
            const x = this.t;
            const stack = (f) => `'${f}', 'Tiro Bangla', 'Noto Sans Bengali', system-ui, sans-serif`;
            this.loadFont(x.heading_font);
            this.loadFont(x.body_font);
            s.setProperty('--c-primary', x.primary);
            s.setProperty('--c-primary-soft', `color-mix(in srgb, ${x.primary} 12%, transparent)`);
            s.setProperty('--c-secondary', x.secondary);
            s.setProperty('--c-accent', x.accent);
            s.setProperty('--c-bg', x.background);
            s.setProperty('--c-surface', x.surface);
            s.setProperty('--c-surface-2', `color-mix(in srgb, ${x.background} 70%, ${x.primary} 4%)`);
            s.setProperty('--c-text', x.text);
            s.setProperty('--c-muted', `color-mix(in srgb, ${x.text} 58%, ${x.background})`);
            s.setProperty('--c-line', `color-mix(in srgb, ${x.text} 11%, ${x.background})`);
            s.setProperty('--f-heading', stack(x.heading_font));
            s.setProperty('--f-body', stack(x.body_font));
            s.setProperty('--fs-mobile', x.font_size_mobile + 'px');
            s.setProperty('--fs-desktop', x.font_size_desktop + 'px');
            s.setProperty('--lh', x.line_height);
            s.setProperty('--r-card', x.radius + 'px');
        },
    };
}

/** Small helper for copy-to-clipboard buttons: x-data="copyText('…')" @click="copy()". */
function copyText(text) {
    return {
        copied: false,
        async copy() {
            try {
                await navigator.clipboard.writeText(text);
                this.copied = true;
                setTimeout(() => (this.copied = false), 1500);
            } catch (e) {}
        },
    };
}

Object.assign(window, { appShell, globalSearch, bell, dashStats, courtPicker, clientPicker, casePicker, hearingCalendar, richEditor, themeEditor, scanner, copyText });

Alpine.plugin(collapse);
window.Alpine = Alpine;
Alpine.start();
