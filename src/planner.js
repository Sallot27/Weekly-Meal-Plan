// محرك التخطيط — نسخة JavaScript من Planner.php
import recipesData from './data/recipes.json';
import { products as productList } from './data/products.json';
import stores from './data/stores.json';
import config from './data/config.json';
import { priceMap } from './prices.js';

export const recipes = recipesData;
export const bySlug = Object.fromEntries(recipes.map((r) => [r.slug, r]));
export const products = Object.fromEntries(productList.map((p) => [p.key, p]));

/** مولد أرقام عشوائية ثابت حسب البذرة (mulberry32) */
function rng(seed) {
    let a = seed >>> 0;
    return () => {
        a = (a + 0x6d2b79f5) >>> 0;
        let t = a;
        t = Math.imul(t ^ (t >>> 15), t | 1);
        t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    };
}

// البالغ حصة، الطفل نصف حصة، و boost = زيادة/نقص حصة الشخص الرئيسي ليصل لهدف سعراته
export const portionsOf = (prefs) => Math.max(1, Math.ceil((prefs.adults ?? 2) + (prefs.kids ?? 0) * 0.5 + (prefs.boost ?? 0) - 0.001));

export class Planner {
    constructor(prefs, storeSlug, seed = 1) {
        this.prefs = prefs;
        this.store = storeSlug;
        this.seed = seed;
        this.portions = portionsOf(prefs);
        this.pantry = new Set(prefs.pantry ?? []);
        this.prices = priceMap(storeSlug);
        this.cands = {};
        const dk = [], dt = [];
        for (const d of prefs.dislikes ?? []) {
            const c = config.dislikes[d];
            if (!c) continue;
            dk.push(...(c.products ?? []));
            if (c.tag) dt.push(c.tag);
        }
        this.dislikedKeys = new Set(dk);
        this.dislikedTags = dt;
    }

    /** الوصفات المناسبة: كل الخطط المختارة معًا. إذا كانت قليلة جدًا نأخذ الأقرب (أكثر خطط متحققة). */
    candidates(meal) {
        if (this.cands[meal]) return this.cands[meal];
        const p = this.prefs;
        const appl = p.appliances ?? Object.keys(config.appliances);
        const diets = p.diets ?? [];
        const hard = diets.filter((d) => ['vegetarian', 'vegan'].includes(d)); // لا تنازل عنها أبدًا
        const allergies = p.allergies ?? [];
        const base = recipes.filter((r) =>
            r.meals.includes(meal)
            && r.appliances.every((a) => appl.includes(a))
            && hard.every((d) => r.diets.includes(d))
            && !r.allergens.some((a) => allergies.includes(a))
            && !r.tags.some((t) => this.dislikedTags.includes(t))
            && !r.ing.some(([k]) => this.dislikedKeys.has(k)));
        const strict = base.filter((r) => diets.every((d) => r.diets.includes(d)));
        if (strict.length >= 2 || !diets.length) return (this.cands[meal] = strict);
        const hits = (r) => diets.filter((d) => r.diets.includes(d)).length;
        const ranked = [...base].sort((a, b) => hits(b) - hits(a));
        const cut = ranked.length > 3 ? hits(ranked[2]) : 0;
        this.relaxed[meal] = true;
        return (this.cands[meal] = ranked.filter((r) => hits(r) >= cut).slice(0, 6));
    }

    relaxed = {};

    unitCost(key, prices = this.prices) {
        return (prices[key]?.effective ?? products[key].price) / products[key].pack;
    }

    recipeCost(r, servings) {
        const scale = servings / r.base;
        let c = 0;
        for (const [k, q] of r.ing) if (!this.pantry.has(k)) c += q * scale * this.unitCost(k);
        return c;
    }

    needs(slots) {
        const need = {}, used = {};
        for (const s of slots) {
            if (s.leftover) continue;
            const r = bySlug[s.recipe];
            const scale = s.servings / r.base;
            for (const [k, q] of r.ing) {
                need[k] = (need[k] ?? 0) + q * scale;
                (used[k] ??= new Set()).add(r.name);
            }
        }
        return { need, used };
    }

    packs(key, qty) {
        return Math.max(1, Math.ceil(qty / products[key].pack - 0.08));
    }

    total(slots, prices = this.prices) {
        const { need } = this.needs(slots);
        let t = 0;
        for (const k in need) if (!this.pantry.has(k)) t += this.packs(k, need[k]) * (prices[k]?.effective ?? products[k].price);
        return t;
    }

    grocery(slots, prices = this.prices) {
        const { need, used } = this.needs(slots);
        const items = [];
        let total = 0, regular = 0;
        for (const k in need) {
            const p = products[k];
            const pr = prices[k] ?? { price: p.price, effective: p.price, inStock: true };
            const packs = this.packs(k, need[k]);
            const inPantry = this.pantry.has(k);
            const line = inPantry ? 0 : packs * pr.effective;
            const reg = inPantry ? 0 : packs * pr.price;
            total += line;
            regular += reg;
            items.push({ key: k, product: p, qty: need[k], packs, unitPrice: pr.effective, regularPrice: pr.price, line, regular: reg,
                onOffer: pr.effective < pr.price, inPantry, inStock: pr.inStock, usedIn: [...used[k]] });
        }
        return { items, total: +total.toFixed(2), regular: +regular.toFixed(2), savings: +(regular - total).toFixed(2) };
    }

    template() {
        const days = [...(this.prefs.days ?? [0, 1, 2, 3, 4, 5, 6])].sort((a, b) => a - b);
        const meals = this.prefs.meals ?? ['breakfast', 'lunch', 'dinner'];
        const prep = !!this.prefs.meal_prep;
        const slots = [];
        for (const meal of meals) {
            days.forEach((day, i) => {
                slots.push({ day, meal, leftover: prep && ['lunch', 'dinner'].includes(meal) && i % 2 === 1, servings: this.portions, recipe: null });
            });
        }
        return slots;
    }

    build(budget = null, mode = 'balanced') {
        const rand = rng(this.seed);
        const slots = this.template();
        const vibes = this.prefs.vibes ?? [];
        const kcal = this.prefs.calories ? +this.prefs.calories : null;
        const mpd = Math.max(1, (this.prefs.meals ?? []).filter((m) => m !== 'snack').length || 1);
        const uses = {}, last = {}, basket = new Set();
        const protein = this.prefs.protein ? +this.prefs.protein : null;
        const diets = this.prefs.diets ?? [];
        const carbsSport = ['cardio', 'endurance', 'team', 'hiit'].includes(this.prefs.activity);

        slots.forEach((slot, i) => {
            if (slot.leftover) { slot.recipe = slots[i - 1].recipe; return; }
            const cands = this.candidates(slot.meal);
            if (!cands.length) return;
            const next = slots[i + 1];
            const servings = this.portions * (next && next.leftover && next.meal === slot.meal ? 2 : 1);
            const costs = cands.map((r) => this.recipeCost(r, servings));
            const max = Math.max(1, ...costs);
            let best = null, bestScore = -Infinity;
            cands.forEach((r, j) => {
                let s = rand() * 0.9;
                s += r.vibes.filter((v) => vibes.includes(v)).length * 0.45;
                s -= (uses[r.slug] ?? 0) * 2.2;
                if (r.meals[0] === slot.meal) s += 0.7;
                if ((last[r.slug] ?? -9) >= slot.day - 1) s -= 3;
                s -= (costs[j] / max) * (mode === 'cheapest' ? 4 : 0.8);
                if (kcal) { const per = kcal / mpd; s -= Math.min(1.5, Math.abs(r.kcal - per) / per); }
                if (protein) s += Math.min(0.8, (r.protein / (protein / mpd)) * 0.5);
                if (carbsSport && r.carbs >= 50 && !diets.includes('diabetes')) s += 0.3;
                if (diets.includes('weight_loss')) s += Math.min(0.6, (r.protein * 4) / r.kcal);
                if (diets.includes('low_sodium')) s -= r.sodium / 3000;
                if (diets.includes('heart')) s -= r.satfat / 15;
                const keys = r.ing.map(([k]) => k);
                s += (keys.filter((k) => basket.has(k)).length / keys.length) * 0.6;
                s += (keys.filter((k) => this.pantry.has(k)).length / keys.length) * 0.3;
                if (s > bestScore) { bestScore = s; best = r; }
            });
            slot.recipe = best.slug;
            slot.servings = servings;
            uses[best.slug] = (uses[best.slug] ?? 0) + 1;
            last[best.slug] = slot.day;
            best.ing.forEach(([k]) => basket.add(k));
        });

        let out = slots.filter((s) => s.recipe);
        if (budget != null) out = this.fit(out, budget);
        return out;
    }

    replace(slots, i, slug) {
        const s = slots.map((x) => ({ ...x }));
        s[i].recipe = slug;
        if (s[i + 1]?.leftover && s[i + 1].meal === s[i].meal) s[i + 1].recipe = slug;
        return s;
    }

    fit(slots, budget, steps = 40) {
        for (let g = 0; g < steps; g++) {
            const cur = this.total(slots);
            if (cur <= budget) break;
            const used = {};
            slots.forEach((s) => (used[s.recipe] = (used[s.recipe] ?? 0) + 1));
            let bestGain = 0, move = null;
            slots.forEach((slot, i) => {
                if (slot.leftover) return;
                for (const r of this.candidates(slot.meal)) {
                    if (r.slug === slot.recipe || (used[r.slug] ?? 0) >= 3) continue;
                    if (slots.some((o) => o.recipe === r.slug && o.meal === slot.meal && Math.abs(o.day - slot.day) <= 1)) continue;
                    const gain = cur - this.total(this.replace(slots, i, r.slug));
                    if (gain > bestGain + 0.01) { bestGain = gain; move = [i, r.slug]; }
                }
            });
            if (!move) break;
            slots = this.replace(slots, ...move);
        }
        return slots;
    }

    /** متوسط سعرات اليوم للحصة الواحدة في خطة */
    static dailyKcal(slots) {
        const d = {};
        slots.forEach((s) => (d[s.day] = (d[s.day] ?? 0) + bySlug[s.recipe].kcal));
        const v = Object.values(d);
        return v.length ? v.reduce((a, b) => a + b, 0) / v.length : 0;
    }

    estimate() {
        const bal = this.build(null, 'balanced');
        const cheap = this.fit(this.build(null, 'cheapest'), 0, 12);
        const need = this.total(bal);
        const min = Math.min(need, this.total(cheap));
        const servings = bal.length * this.portions;
        return { need: Math.round(need), min: Math.round(min), servings, perServing: servings ? need / servings : 0 };
    }

    /** يختار بديلًا لوجبة ضمن الميزانية */
    swap(slots, index, budget, slug = null) {
        if (slots[index].leftover && index > 0) index--;
        const t = slots[index];
        if (!slug) {
            const used = {};
            slots.forEach((s) => (used[s.recipe] = (used[s.recipe] ?? 0) + 1));
            const rand = rng(Date.now() & 0xffffffff);
            const opts = this.candidates(t.meal).filter((r) => r.slug !== t.recipe).map((r) => {
                const total = this.total(this.replace(slots, index, r.slug));
                return { slug: r.slug, score: rand() * 100 - (used[r.slug] ?? 0) * 60 - (budget && total > budget ? 500 : 0) };
            }).sort((a, b) => b.score - a.score);
            slug = opts[0]?.slug ?? t.recipe;
        }
        const out = this.replace(slots, index, slug);
        out[index].cooked = false;
        out[index].rating = 0;
        return out;
    }

    compare(slots, city) {
        return stores.filter((s) => s.cities.includes(city)).map((s) => {
            const g = this.grocery(slots, priceMap(s.slug));
            return { store: s, total: g.total, savings: g.savings, missing: g.items.filter((i) => !i.inStock && !i.inPantry).length };
        }).sort((a, b) => a.total - b.total);
    }
}
