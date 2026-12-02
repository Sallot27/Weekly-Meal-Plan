/**
 * معالج الإعداد — 13 خطوة مثل التطبيق في الفيديو:
 * المدينة → المتجر → من سيأكل → الوجبات → الأيام → المطبخ → النظام الغذائي →
 * الأسلوب → السعرات → الحساسية → ما لا تحبه → ما عندك بالبيت → الميزانية
 */
export default (init) => ({
    ...init,
    step: 0,
    steps: ['city', 'store', 'people', 'meals', 'days', 'kitchen', 'diet', 'vibes', 'calories', 'allergies', 'dislikes', 'pantry', 'budget'],
    dislikeSearch: '',
    pantryTab: 'all',
    estimate: null,
    loadingEstimate: false,
    budgetTouched: false,
    hasTarget: false,
    submitting: false,

    initWizard() {
        this.hasTarget = !!this.prefs.calories;
        if (this.prefs.budget) this.budgetTouched = true;
        this.$watch('step', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
            if (this.current === 'budget') this.loadEstimate();
        });
    },

    get current() { return this.steps[this.step]; },
    get progress() { return ((this.step + 1) / this.steps.length) * 100; },
    get portions() { return Math.max(1, Math.ceil(this.prefs.adults + this.prefs.kids * 0.5)); },
    get cityStores() { return this.stores.filter((s) => s.cities.includes(this.prefs.city)); },
    get selectedStore() { return this.stores.find((s) => s.id === this.prefs.store_id); },
    get mealsPerDay() { return this.prefs.meals.length; },

    canNext() {
        switch (this.current) {
            case 'store': return !!this.prefs.store_id && this.cityStores.some((s) => s.id === this.prefs.store_id);
            case 'meals': return this.prefs.meals.length > 0;
            case 'days': return this.prefs.days.length > 0;
            case 'calories': return !this.hasTarget || this.prefs.calories >= 800;
            case 'budget': return this.prefs.budget >= this.limits.min;
            default: return true;
        }
    },
    next() {
        if (!this.canNext()) return;
        if (this.current === 'calories' && !this.hasTarget) { this.prefs.calories = null; this.prefs.protein = null; }
        if (this.step < this.steps.length - 1) this.step++;
        else this.submit();
    },
    back() { if (this.step > 0) this.step--; },

    toggle(list, value) {
        const arr = this.prefs[list];
        const i = arr.indexOf(value);
        i === -1 ? arr.push(value) : arr.splice(i, 1);
    },
    has(list, value) { return this.prefs[list].includes(value); },
    inc(key, d, min = 0, max = 20) { this.prefs[key] = Math.min(max, Math.max(min, this.prefs[key] + d)); },

    filteredDislikes() {
        const q = this.dislikeSearch.trim();
        return Object.entries(this.config.dislikes).filter(([, v]) => !q || v.label.includes(q));
    },
    pantryProducts() {
        const cats = this.pantryTab === 'all' ? this.pantry : this.pantry.filter((c) => c.section === this.pantryTab);
        return cats.flatMap((c) => c.products);
    },
    addStaples() {
        this.pantry.flatMap((c) => c.products).filter((p) => p.staple).forEach((p) => {
            if (!this.prefs.pantry.includes(p.key)) this.prefs.pantry.push(p.key);
        });
    },

    async loadEstimate() {
        this.loadingEstimate = true;
        try {
            this.estimate = await postJson(this.urls.estimate, { prefs: this.prefs });
            if (!this.budgetTouched) this.prefs.budget = Math.ceil(this.estimate.need / 10) * 10;
        } catch (e) {
            this.estimate = null;
        }
        this.loadingEstimate = false;
    },
    get sliderMax() {
        return Math.max(this.limits.max, this.estimate ? Math.ceil(this.estimate.need * 2 / 50) * 50 : 0);
    },
    get budgetStatus() {
        if (!this.estimate) return null;
        const b = this.prefs.budget, need = this.estimate.need, min = this.estimate.min;
        if (b >= need) return { tone: 'good', icon: '⭐', title: 'ميزانية مريحة', text: `ميزانيتك أعلى بحوالي ${sar(Math.round(b - need))} مما يحتاجه هذا الأسبوع (~${sar(need)}) — مساحة لاختيارات أفضل.` };
        if (b >= min) return { tone: 'ok', icon: '🧮', title: 'ميزانية مضبوطة', text: `سنختار وصفات أوفر ونستفيد من عروض الأسبوع لتبقى ضمن ${sar(b)}.` };
        return { tone: 'low', icon: '⚠️', title: 'أقل من الحد الأدنى', text: `أوفر خطة ممكنة لعائلتك تكلف تقريبًا ${sar(min)}. جرّب تقليل الوجبات أو الأيام، أو أضف ما عندك بالبيت.` };
    },
    get perServing() {
        if (!this.estimate || !this.estimate.servings) return 0;
        return (Math.min(this.prefs.budget, this.estimate.need) / this.estimate.servings).toFixed(2);
    },
    editBudget() {
        const v = prompt('اكتب ميزانيتك الأسبوعية بالريال', this.prefs.budget);
        if (v && !isNaN(parseFloat(v))) { this.prefs.budget = Math.max(this.limits.min, Math.round(parseFloat(v))); this.budgetTouched = true; }
    },

    submit() {
        this.submitting = true;
        this.$refs.payload.value = JSON.stringify(this.prefs);
        this.$refs.form.submit();
    },
});
