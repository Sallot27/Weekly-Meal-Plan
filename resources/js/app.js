import Alpine from 'alpinejs';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

window.postJson = async (url, body = {}) => {
    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: JSON.stringify(body),
    });
    if (!res.ok) throw new Error('request failed');
    return res.json();
};

/** صيغة الكميات — مطابقة لدالة fmt_qty في PHP */
window.fmtQty = (qty, unit, word = 'حبة') => {
    const half = (v) => {
        const r = Math.max(0.5, Math.round(v * 2) / 2);
        return Number.isInteger(r) ? String(r) : r.toFixed(1);
    };
    if (unit === 'pcs') return `${half(qty)} ${word}`;
    if (qty <= 7) return `${half(qty / 5)} ملعقة صغيرة`;
    if (qty <= 45) return `${half(qty / 15)} ملعقة كبيرة`;
    if (qty >= 1000) return `${parseFloat((qty / 1000).toFixed(2))} ${unit === 'ml' ? 'لتر' : 'كجم'}`;
    return `${Math.round(qty / 5) * 5} ${unit === 'ml' ? 'مل' : 'غ'}`;
};

window.sar = (v) => `${Number(v).toLocaleString('en-US', { maximumFractionDigits: 2 })} ر.س`;

import onboarding from './onboarding';

Alpine.data('onboarding', onboarding);

/** مؤقت للخطوات */
Alpine.data('timer', (minutes) => ({
    left: minutes * 60,
    running: false,
    handle: null,
    get label() {
        const m = Math.floor(this.left / 60);
        const s = String(this.left % 60).padStart(2, '0');
        return `${m}:${s}`;
    },
    toggle() {
        if (this.running) {
            clearInterval(this.handle);
            this.running = false;
            return;
        }
        if (this.left <= 0) this.left = minutes * 60;
        this.running = true;
        this.handle = setInterval(() => {
            this.left--;
            if (this.left <= 0) {
                clearInterval(this.handle);
                this.running = false;
                try { navigator.vibrate?.([300, 100, 300]); } catch (e) {}
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const o = ctx.createOscillator();
                    o.connect(ctx.destination);
                    o.start();
                    setTimeout(() => o.stop(), 600);
                } catch (e) {}
            }
        }, 1000);
    },
}));

/** قائمة المشتريات: الشطب مع الحفظ */
Alpine.data('grocery', (checked, url) => ({
    checked: checked.map(Number),
    filter: 'all',
    has(id) { return this.checked.includes(id); },
    async toggle(id) {
        this.checked = this.has(id) ? this.checked.filter((x) => x !== id) : [...this.checked, id];
        try { await postJson(url, { product_id: id }); } catch (e) {}
    },
}));

window.Alpine = Alpine;
Alpine.start();
