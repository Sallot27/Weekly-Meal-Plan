// أسعار المتاجر: السعر المتوسط × معامل المتجر ± تفاوت ثابت لكل منتج، + عروض أسبوعية تتجدد كل أحد تلقائيًا
import stores from './data/stores.json';
import { products } from './data/products.json';
import overrides from './data/price-overrides.json';

const table = new Uint32Array(256).map((_, n) => {
    let c = n;
    for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
    return c >>> 0;
});
export function crc32(str) {
    const bytes = new TextEncoder().encode(str);
    let c = 0xffffffff;
    for (const b of bytes) c = table[(c ^ b) & 0xff] ^ (c >>> 8);
    return (c ^ 0xffffffff) >>> 0;
}

export const round = (v) => Math.max(0.25, Math.round(v * 4) / 4);

const BAQALA_MISSING = ['shrimp', 'fish_fillet', 'halloumi', 'cooking_cream', 'avocado', 'broccoli', 'samosa_sheets', 'peanut_butter', 'jareesh', 'mushrooms'];

/** بداية الأسبوع (الأحد) لتاريخ معيّن */
export function weekStart(d = new Date()) {
    const x = new Date(d.getFullYear(), d.getMonth(), d.getDate());
    x.setDate(x.getDate() - x.getDay());
    return x;
}
export const ymd = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

const cache = new Map();

/** خريطة أسعار متجر: key -> { price, effective, inStock, offerEnds } */
export function priceMap(storeSlug, date = new Date()) {
    const wk = ymd(weekStart(date));
    const ck = `${storeSlug}|${wk}`;
    if (cache.has(ck)) return cache.get(ck);
    const store = stores.find((s) => s.slug === storeSlug) ?? stores[0];
    const ends = new Date(weekStart(date));
    ends.setDate(ends.getDate() + 6);
    const map = {};
    for (const p of products) {
        const h = crc32(`${store.slug}|${p.key}`);
        const variation = (h % 1300) / 10000 - 0.065;
        const price = overrides[store.slug]?.[p.key] ?? round(p.price * store.price_factor * (1 + variation));
        const inStock = !(store.type === 'baqala' && BAQALA_MISSING.includes(p.key));
        let effective = price;
        const o = crc32(`${wk}|${store.slug}|${p.key}`);
        if (inStock && o % 100 < 12) {
            const discount = 0.1 + ((o >>> 8) % 21) / 100;
            effective = round(price * (1 - discount));
        }
        map[p.key] = { price, effective, inStock, offerEnds: effective < price ? ymd(ends) : null };
    }
    cache.set(ck, map);
    return map;
}
