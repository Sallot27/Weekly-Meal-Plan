import './style.css';
import Alpine from 'alpinejs';
import stores from './data/stores.json';
import config from './data/config.json';
import productsData from './data/products.json';
import { Planner, recipes, bySlug, products, portionsOf } from './planner.js';
import { priceMap, weekStart, ymd } from './prices.js';
import { healthPlans, goals, activities, calcTargets, tips } from './health.js';

const KEY = 'maqadi.v1';
const AI_KEY = 'maqadi.ai';
const DAYS = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

const load = (k, d) => { try { return JSON.parse(localStorage.getItem(k)) ?? d; } catch { return d; } };
const save = (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch {} };

window.sar = (v, sym = true) => {
    const s = Number(v || 0).toLocaleString('en-US', { maximumFractionDigits: 2, minimumFractionDigits: Number.isInteger(+(+v).toFixed(2)) ? 0 : 2 });
    return sym ? `${s} ر.س` : s;
};
const WORDS = { eggs: 'بيضة', arabic_bread: 'رغيف', tamees: 'رغيف', toast: 'شريحة', burger_bun: 'خبزة', parsley: 'ربطة', coriander: 'ربطة', mint: 'ربطة', green_onion: 'ربطة', stock_cubes: 'مكعب', yeast: 'كيس' };
window.fmtQty = (qty, unit, key = '') => {
    const half = (v) => { const r = Math.max(0.5, Math.round(v * 2) / 2); return Number.isInteger(r) ? String(r) : r.toFixed(1); };
    if (unit === 'pcs') return `${half(qty)} ${WORDS[key] ?? 'حبة'}`;
    if (qty <= 7) return `${half(qty / 5)} ملعقة صغيرة`;
    if (qty <= 45) return `${half(qty / 15)} ملعقة كبيرة`;
    if (qty >= 1000) return `${parseFloat((qty / 1000).toFixed(2))} ${unit === 'ml' ? 'لتر' : 'كجم'}`;
    return `${Math.round(qty / 5) * 5} ${unit === 'ml' ? 'مل' : 'غ'}`;
};

const b64 = {
    enc: (o) => btoa(String.fromCharCode(...new TextEncoder().encode(JSON.stringify(o)))).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, ''),
    dec: (s) => JSON.parse(new TextDecoder().decode(Uint8Array.from(atob(s.replace(/-/g, '+').replace(/_/g, '/')), (c) => c.charCodeAt(0)))),
};

const defaultPrefs = () => ({
    city: 'riyadh', store: null, adults: 2, kids: 2, meals: ['breakfast', 'lunch', 'dinner'], days: [0, 1, 2, 3, 4, 5, 6], meal_prep: false,
    appliances: ['stove', 'oven', 'microwave'], diets: [], vibes: [], goal: 'maintain', activity: 'none',
    body: { sex: 'm', age: null, weight: null, height: null }, calories: null, protein: null,
    allergies: [], dislikes: [], pantry: [], budget: null,
});

Alpine.data('app', () => ({
    // ثوابت للعرض
    stores, config, recipes, bySlug, products, DAYS, healthPlans, goals, activities, tips,
    categories: productsData.categories,
    // الحالة
    route: '', param: null,
    prefs: defaultPrefs(),
    plan: null,
    favorites: [],
    toastMsg: '',
    // معالج الإعداد
    step: 0,
    steps: ['city', 'store', 'people', 'meals', 'days', 'kitchen', 'health', 'goal', 'vibes', 'allergies', 'dislikes', 'pantry', 'budget'],
    dislikeSearch: '', pantryTab: 'all', estimate: null, loadingEstimate: false, budgetTouched: false,
    // واجهات
    dayFilter: 'all', groceryFilter: 'all', recipeQ: '', recipeMeal: '', recipeDiet: '', servings: 4, tab: 'ingredients', timers: {},
    // المساعد
    ai: load(AI_KEY, { key: '', model: 'claude-haiku-5-5' }), chat: [], chatInput: '', chatBusy: false, chatError: '',

    init() {
        const st = load(KEY, {});
        if (st.prefs) this.prefs = { ...defaultPrefs(), ...st.prefs };
        this.plan = st.plan ?? null;
        this.favorites = st.favorites ?? [];
        this.chat = st.chat ?? [];
        window.addEventListener('hashchange', () => this.navigate());
        this.navigate();
        this.$watch('step', () => { window.scrollTo({ top: 0 }); if (this.currentStep === 'budget') this.loadEstimate(); });
    },
    persist() { save(KEY, { prefs: this.prefs, plan: this.plan, favorites: this.favorites, chat: this.chat.slice(-30) }); },
    toast(m) { this.toastMsg = m; clearTimeout(this._t); this._t = setTimeout(() => (this.toastMsg = ''), 3000); },
    go(path) { location.hash = '#/' + path; },

    navigate() {
        const [r, ...rest] = location.hash.replace(/^#\/?/, '').split('/');
        this.param = rest.length ? decodeURIComponent(rest.join('/')) : null;
        const needsPlan = ['plan', 'grocery', 'compare', 'favorites', 'settings'];
        if (needsPlan.includes(r) && !this.plan) { this.go(''); return; }
        if (r === 'share') { this.importShare(this.param); return; }
        if (r === 'recipe') { this.servings = this.currentItem()?.servings ?? (this.plan ? portionsOf(this.prefs) : 4); this.tab = 'ingredients'; }
        if (r === 'start' && this.route !== 'start') { this.step = 0; this.budgetTouched = !!this.prefs.budget; }
        this.route = r;
        window.scrollTo({ top: 0 });
    },

    // ---------------------------------------------------- الإعداد
    get currentStep() { return this.steps[this.step]; },
    get progress() { return ((this.step + 1) / this.steps.length) * 100; },
    get portions() { return portionsOf(this.prefs); },
    get cityStores() { return stores.filter((s) => s.cities.includes(this.prefs.city)); },
    get store() { return stores.find((s) => s.slug === (this.plan?.store ?? this.prefs.store)); },
    get targets() { return calcTargets({ ...this.prefs.body, activity: this.prefs.activity, goal: this.prefs.goal }); },
    toggle(list, v) { const a = this.prefs[list]; const i = a.indexOf(v); i === -1 ? a.push(v) : a.splice(i, 1); },
    has(list, v) { return this.prefs[list].includes(v); },
    inc(k, d, min = 0, max = 20) { this.prefs[k] = Math.min(max, Math.max(min, this.prefs[k] + d)); },
    toggleDiet(k) {
        this.toggle('diets', k);
        if (k === 'vegan' && this.has('diets', 'vegan') && !this.has('diets', 'vegetarian')) this.prefs.diets.push('vegetarian');
        if (k === 'weight_loss' && this.has('diets', 'weight_loss')) this.prefs.goal = 'lose';
    },
    canNext() {
        switch (this.currentStep) {
            case 'store': return this.cityStores.some((s) => s.slug === this.prefs.store);
            case 'meals': return this.prefs.meals.length > 0;
            case 'days': return this.prefs.days.length > 0;
            case 'budget': return this.prefs.budget >= config.budget.min;
            default: return true;
        }
    },
    next() {
        if (!this.canNext()) return;
        if (this.currentStep === 'goal') {
            const t = this.targets;
            this.prefs.calories = t?.kcal ?? null;
            this.prefs.protein = t?.protein ?? null;
        }
        this.step < this.steps.length - 1 ? this.step++ : this.createPlan();
    },
    back() { this.step > 0 ? this.step-- : this.go(this.plan ? 'settings' : ''); },
    dislikeList() { const q = this.dislikeSearch.trim(); return Object.entries(config.dislikes).filter(([, v]) => !q || v.label.includes(q)); },
    pantryList() {
        const cats = this.pantryTab === 'all' ? this.categories : this.categories.filter((c) => c.section === this.pantryTab);
        const slugs = cats.map((c) => c.slug);
        return productsData.products.filter((p) => slugs.includes(p.cat));
    },
    addStaples() { productsData.products.filter((p) => p.staple).forEach((p) => this.has('pantry', p.key) || this.prefs.pantry.push(p.key)); },
    async loadEstimate() {
        this.loadingEstimate = true;
        await new Promise((r) => setTimeout(r, 30));
        this.computeBoost(7);
        this.estimate = new Planner(this.prefs, this.prefs.store, 7).estimate();
        if (!this.budgetTouched) this.prefs.budget = Math.ceil(this.estimate.need / 10) * 10;
        this.loadingEstimate = false;
    },
    get sliderMax() { return Math.max(config.budget.max, this.estimate ? Math.ceil((this.estimate.need * 2) / 50) * 50 : 0); },
    get budgetStatus() {
        const e = this.estimate; if (!e) return null;
        const b = this.prefs.budget;
        if (b >= e.need) return { tone: 'bg-brand-50', icon: '⭐', title: 'ميزانية مريحة', text: `ميزانيتك أعلى بحوالي ${sar(Math.round(b - e.need))} مما يحتاجه هذا الأسبوع (~${sar(e.need)}).` };
        if (b >= e.min) return { tone: 'bg-amber-50', icon: '🧮', title: 'ميزانية مضبوطة', text: `سنختار وصفات أوفر ونستفيد من عروض الأسبوع لتبقى ضمن ${sar(b)}.` };
        return { tone: 'bg-red-50', icon: '⚠️', title: 'أقل من الحد الأدنى', text: `أوفر خطة ممكنة تكلف تقريبًا ${sar(e.min)}. قلّل الوجبات أو الأيام، أو أضف ما عندك بالبيت.` };
    },
    editBudget() {
        const v = prompt('اكتب ميزانيتك الأسبوعية بالريال', this.prefs.budget);
        if (v && !isNaN(parseFloat(v))) { this.prefs.budget = Math.max(config.budget.min, Math.round(parseFloat(v))); this.budgetTouched = true; }
    },

    // ---------------------------------------------------- الخطة
    planner(store = null) { return new Planner(this.prefs, store ?? this.plan?.store ?? this.prefs.store, this.plan?.seed ?? 1); },
    /** يحسب كم يحتاج الشخص الرئيسي من حصة (مثلًا ×1.5) ليقترب من هدف سعراته */
    computeBoost(seed) {
        this.prefs.boost = 0;
        if (!this.prefs.calories) return;
        const kcal = Planner.dailyKcal(new Planner(this.prefs, this.prefs.store, seed).build(null));
        if (!kcal) return;
        this.prefs.boost = Math.max(-0.5, Math.min(1.5, Math.round((this.prefs.calories / kcal - 1) * 2) / 2));
    },
    createPlan() {
        const seed = Math.floor(Math.random() * 1e6);
        this.computeBoost(seed);
        const p = new Planner(this.prefs, this.prefs.store, seed);
        const slots = p.build(this.prefs.budget);
        this.plan = { store: this.prefs.store, budget: this.prefs.budget, seed, week: ymd(weekStart()), status: 'draft', checked: [],
            relaxed: Object.keys(p.relaxed), slots: slots.map((s) => ({ ...s, cooked: false, rating: 0 })) };
        this.persist();
        this.go('generating');
        setTimeout(() => this.go('plan'), 4200);
    },
    regenerate() { if (confirm('نجهّز لك خطة جديدة بالكامل؟')) { this.prefs.store = this.plan.store; this.createPlan(); } },
    get grocery() { return this.plan ? this.planner().grocery(this.plan.slots) : null; },
    get planDays() {
        const g = {};
        (this.plan?.slots ?? []).forEach((s, i) => (g[s.day] ??= []).push({ ...s, i }));
        const order = { breakfast: 1, lunch: 2, dinner: 3, snack: 4 };
        return Object.entries(g).sort((a, b) => a[0] - b[0]).map(([d, items]) => ({ day: +d, items: items.sort((a, b) => order[a.meal] - order[b.meal]) }));
    },
    get missingMeals() { return this.prefs.meals.filter((m) => !(this.plan?.slots ?? []).some((s) => s.meal === m)); },
    get planStats() {
        const sl = this.plan.slots, g = this.grocery;
        const byDay = {};
        sl.forEach((s) => {
            const r = bySlug[s.recipe], d = (byDay[s.day] ??= { k: 0, p: 0, na: 0 });
            d.k += r.kcal; d.p += r.protein; d.na += r.sodium;
        });
        const days = Object.values(byDay);
        const avg = (f) => Math.round(days.reduce((a, d) => a + d[f], 0) / Math.max(1, days.length));
        const mult = 1 + (this.prefs.boost ?? 0);
        return { mult, myKcal: Math.round(avg('k') * mult), myProtein: Math.round(avg('p') * mult), kcal: avg('k'), protein: avg('p'), sodium: avg('na'), perServing: g.total / Math.max(1, sl.length * this.portions), cooked: sl.filter((s) => s.cooked).length, items: g.items.filter((i) => !i.inPantry).length };
    },
    swap(i) {
        const p = this.planner();
        this.plan.slots = p.swap(this.plan.slots, i, this.plan.budget);
        this.persist();
        this.toast(`تم الاستبدال بـ «${bySlug[this.plan.slots[i].recipe].name}»`);
    },
    addToPlan(slug, i) {
        this.plan.slots = this.planner().swap(this.plan.slots, +i, this.plan.budget, slug);
        this.persist(); this.toast('تمت الإضافة إلى خطتك'); this.go('plan');
    },
    confirmPlan() { this.plan.status = 'confirmed'; this.persist(); this.toast('تم اعتماد خطة الأسبوع 🎉'); this.go('grocery'); },
    changeStore(slug) { this.plan.store = slug; this.prefs.store = slug; this.persist(); this.toast('تم نقل سلتك إلى ' + stores.find((s) => s.slug === slug).name_ar); this.go('grocery'); },

    // ---------------------------------------------------- المشتريات
    get groceryGroups() {
        const items = this.grocery.items.filter((i) => this.groceryFilter === 'all' || (this.groceryFilter === 'todo' && !i.inPantry && !this.plan.checked.includes(i.key)) || (this.groceryFilter === 'offers' && i.onOffer));
        return this.categories.map((c) => ({ cat: c, items: items.filter((i) => i.product.cat === c.slug).sort((a, b) => a.product.name.localeCompare(b.product.name, 'ar')) })).filter((g) => g.items.length);
    },
    toggleCheck(k) { const c = this.plan.checked; const i = c.indexOf(k); i === -1 ? c.push(k) : c.splice(i, 1); this.persist(); },
    get boughtCount() { return this.grocery.items.filter((i) => !i.inPantry && this.plan.checked.includes(i.key)).length; },
    get whatsappList() {
        const g = this.grocery;
        const lines = g.items.filter((i) => !i.inPantry).map((i) => `▫️ ${i.product.name} — ${i.packs} × ${i.product.label}`).join('\n');
        return 'https://wa.me/?text=' + encodeURIComponent(`🛒 قائمة مقاضي الأسبوع — ${this.store?.name_ar}\n\n${lines}\n\nالإجمالي التقديري: ${sar(g.total)}`);
    },
    get comparison() { return this.planner().compare(this.plan.slots, this.prefs.city); },

    // ---------------------------------------------------- الوصفات
    get filteredRecipes() {
        const q = this.recipeQ.trim();
        return recipes.filter((r) => (!this.recipeMeal || r.meals.includes(this.recipeMeal)) && (!this.recipeDiet || r.diets.includes(this.recipeDiet)) && (!q || r.name.includes(q) || r.desc.includes(q)));
    },
    costPerServing(r) { return this.plan ? this.planner().recipeCost(r, 1) : null; },
    get recipe() { return bySlug[this.param]; },
    currentItem() { const m = /item=(\d+)/.exec(location.hash); return m && this.plan ? { ...this.plan.slots[+m[1]], i: +m[1] } : null; },
    recipeLink(slug, i = null) { return `#/recipe/${slug}` + (i !== null ? `?item=${i}` : ''); },
    get recipeSlug() { return (this.param ?? '').split('?')[0]; },
    get r() { return bySlug[this.recipeSlug]; },
    ingCost(key, qty) { return this.plan && !this.prefs.pantry.includes(key) ? qty * this.planner().unitCost(key) : 0; },
    get recipeCost() { const r = this.r; return r ? r.ing.reduce((s, [k, q]) => s + this.ingCost(k, (q * this.servings) / r.base), 0) : 0; },
    stepsBySection(r) { const g = {}; r.steps.forEach((s, i) => (g[s.section] ??= []).push({ ...s, n: i + 1 })); return Object.entries(g); },
    sectionName: (s) => ({ prep: 'التحضير', cook: 'الطبخ', serve: 'التقديم' })[s] ?? s,
    isFav(slug) { return this.favorites.includes(slug); },
    toggleFav(slug) { const i = this.favorites.indexOf(slug); i === -1 ? this.favorites.push(slug) : this.favorites.splice(i, 1); this.persist(); },
    markCooked(i, cooked, rating = null) { const s = this.plan.slots[i]; s.cooked = cooked; if (rating) s.rating = rating; this.persist(); },
    healthBadges(r) { return r.diets.filter((d) => healthPlans[d]).map((d) => healthPlans[d]); },
    startTimer(id, min) {
        const t = this.timers[id];
        if (t?.h) { clearInterval(t.h); this.timers[id] = { ...t, h: null }; return; }
        const left = t?.left > 0 ? t.left : min * 60;
        this.timers[id] = { left, h: setInterval(() => {
            const x = this.timers[id]; x.left--;
            if (x.left <= 0) { clearInterval(x.h); x.h = null; try { navigator.vibrate?.([300, 100, 300]); } catch {} }
        }, 1000) };
    },
    timerLabel(id, min) { const t = this.timers[id]; if (!t) return `${min} د`; if (t.left <= 0) return 'انتهى ✓'; return `${Math.floor(t.left / 60)}:${String(t.left % 60).padStart(2, '0')}`; },

    // ---------------------------------------------------- المشاركة
    get shareLink() { return `${location.origin}${location.pathname}#/share/${b64.enc({ prefs: this.prefs, plan: this.plan })}`; },
    async copyShare() { try { await navigator.clipboard.writeText(this.shareLink); this.toast('تم نسخ رابط الخطة'); } catch { prompt('انسخ الرابط:', this.shareLink); } },
    importShare(data) {
        try {
            const d = b64.dec(data);
            if (this.plan && !confirm('عندك خطة محفوظة. تبي تستبدلها بالخطة المشاركة؟')) { this.go('plan'); return; }
            this.prefs = { ...defaultPrefs(), ...d.prefs }; this.plan = d.plan; this.persist();
            this.toast('تم استيراد خطة العائلة 🎉'); this.go('plan');
        } catch { this.toast('الرابط غير صالح'); this.go(''); }
    },
    reset() { if (confirm('حذف كل البيانات من هذا الجهاز؟')) { localStorage.removeItem(KEY); location.hash = ''; location.reload(); } },

    // ---------------------------------------------------- نصائح ومساعد ذكي
    get myTips() { return [...this.prefs.diets, this.prefs.activity].flatMap((k) => (tips[k] ?? []).map((t) => ({ k, t }))); },
    saveAi() { save(AI_KEY, this.ai); this.toast('تم حفظ إعدادات المساعد على جهازك فقط'); },
    clearChat() { this.chat = []; this.persist(); },
    systemPrompt() {
        const p = this.prefs, t = this.targets;
        const plan = this.plan ? this.planDays.map((d) => `${DAYS[d.day]}: ` + d.items.map((s) => `${config.meals[s.meal].label}=${bySlug[s.recipe].name}${s.leftover ? ' (بواقي)' : ''}`).join('، ')).join('\n') : 'لا توجد خطة بعد';
        return `أنت "مساعد مقاضي"، أخصائي تغذية ومدرب صحي سعودي ودود. تكلّم بالعربية بلهجة سعودية بسيطة وإجابات قصيرة ومنظمة.
ساعد المستخدم في خطة وجباته، النظام الصحي، الرياضة، والتوفير في المقاضي. اقترح بدائل من الأكل السعودي المتوفر في السوبرماركت.
لا تشخّص أمراضًا ولا تغيّر أدوية؛ لمرضى السكري والضغط والكوليسترول ذكّر بمراجعة الطبيب عند تعديل جذري.

معلومات العائلة: ${p.adults} كبار و${p.kids} أطفال، المدينة: ${config.cities[p.city]}، المتجر: ${this.store?.name_ar ?? '-'}، الميزانية الأسبوعية: ${p.budget ?? '-'} ريال.
الخطط الصحية: ${p.diets.map((d) => healthPlans[d]?.label).join('، ') || 'بدون'}.
الهدف: ${goals[p.goal]?.label}، الرياضة: ${activities[p.activity]?.label}.
${t ? `السعرات اليومية المستهدفة: ${t.kcal}، البروتين: ${t.protein}غ، الوزن ${p.body.weight}كجم، الطول ${p.body.height}سم، العمر ${p.body.age}.` : ''}
الحساسية: ${p.allergies.map((a) => config.allergens[a]).join('، ') || 'لا يوجد'}. لا يحبون: ${p.dislikes.map((d) => config.dislikes[d]?.label).join('، ') || '-'}.
تكلفة سلة هذا الأسبوع: ${this.plan ? sar(this.grocery.total) : '-'}.
خطة الأسبوع:
${plan}
الوصفات المتاحة في التطبيق: ${recipes.map((r) => r.name).join('، ')}.`;
    },
    async ask(text = null) {
        const msg = (text ?? this.chatInput).trim();
        if (!msg || this.chatBusy) return;
        if (!this.ai.key) { this.chatError = 'أضف مفتاح Claude API أولًا من الإعدادات بالأسفل.'; return; }
        this.chatError = ''; this.chatInput = '';
        this.chat.push({ role: 'user', content: msg });
        this.chatBusy = true;
        try {
            const res = await fetch('https://api.anthropic.com/v1/messages', {
                method: 'POST',
                headers: { 'content-type': 'application/json', 'x-api-key': this.ai.key, 'anthropic-version': '2023-06-01', 'anthropic-dangerous-direct-browser-access': 'true' },
                body: JSON.stringify({ model: this.ai.model, max_tokens: 1200, system: this.systemPrompt(), messages: this.chat.slice(-12).map(({ role, content }) => ({ role, content })) }),
            });
            const data = await res.json();
            if (!res.ok) throw new Error(data?.error?.message ?? res.status);
            this.chat.push({ role: 'assistant', content: data.content.filter((c) => c.type === 'text').map((c) => c.text).join('\n') });
            this.persist();
        } catch (e) {
            this.chat.pop();
            this.chatInput = msg;
            this.chatError = 'تعذّر الاتصال بالمساعد: ' + e.message;
        }
        this.chatBusy = false;
        this.$nextTick(() => window.scrollTo({ top: document.body.scrollHeight, behavior: 'smooth' }));
    },
    /** تنسيق بسيط وآمن لرد المساعد: عريض وقوائم */
    md(t) {
        const esc = t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        return esc.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').replace(/^#{1,3} (.+)$/gm, '<strong>$1</strong>').replace(/^[-*] /gm, '• ').replace(/\n/g, '<br>');
    },
}));

window.Alpine = Alpine;
Alpine.start();
