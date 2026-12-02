<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Household;
use App\Models\MealPlan;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\Store;
use App\Models\StorePrice;
use App\Services\PriceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function loginForm()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $expected = (string) config('app.admin_password');
        if ($expected === '' || (app()->isProduction() && $expected === 'change-me-please')) {
            return back()->withErrors(['password' => 'اضبط ADMIN_PASSWORD في متغيرات البيئة أولًا.']);
        }
        if (! hash_equals($expected, (string) $request->input('password'))) {
            return back()->withErrors(['password' => 'كلمة المرور غير صحيحة']);
        }
        $request->session()->regenerate();
        $request->session()->put('is_admin', true);

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('is_admin');

        return redirect()->route('welcome');
    }

    public function dashboard()
    {
        return view('admin.dashboard', [
            'stats' => [
                'العائلات' => Household::where('onboarded', true)->count(),
                'الخطط الأسبوعية' => MealPlan::count(),
                'المتاجر النشطة' => Store::where('is_active', true)->count(),
                'المنتجات' => Product::count(),
                'الوصفات' => Recipe::count(),
                'عروض فعّالة' => StorePrice::whereNotNull('offer_price')->count(),
            ],
            'avgBudget' => Household::whereNotNull('weekly_budget')->avg('weekly_budget'),
            'stores' => Store::orderBy('sort')->withCount(['prices as offers_count' => fn ($q) => $q->whereNotNull('offer_price')])->get(),
        ]);
    }

    public function updateStore(Request $request, Store $store)
    {
        $data = $request->validate(['price_factor' => 'required|numeric|min:0.5|max:2', 'is_active' => 'nullable|boolean']);
        $store->update(['price_factor' => $data['price_factor'], 'is_active' => $request->boolean('is_active')]);

        return back()->with('toast', 'تم تحديث '.$store->name_ar);
    }

    public function regenerate(Store $store, PriceService $prices)
    {
        $prices->regenerate($store);

        return back()->with('toast', 'أعيد حساب أسعار '.$store->name_ar.' من المعامل');
    }

    public function rotateOffers(PriceService $prices)
    {
        $n = $prices->rotateOffers();

        return back()->with('toast', "تم توليد {$n} عرضًا جديدًا لهذا الأسبوع");
    }

    public function prices(Request $request)
    {
        $store = Store::find($request->integer('store')) ?? Store::orderBy('sort')->first();
        $q = StorePrice::with('product.category')->where('store_id', $store->id)
            ->join('products', 'products.id', '=', 'store_prices.product_id')
            ->select('store_prices.*')->orderBy('products.category_id')->orderBy('products.name_ar');
        if ($s = trim((string) $request->query('q'))) $q->where('products.name_ar', 'like', "%{$s}%");
        if ($request->boolean('offers')) $q->whereNotNull('offer_price');

        return view('admin.prices', ['store' => $store, 'stores' => Store::orderBy('sort')->get(), 'rows' => $q->get()]);
    }

    public function savePrices(Request $request, Store $store)
    {
        $rows = $request->input('rows', []);
        foreach ($rows as $id => $r) {
            $sp = StorePrice::where('store_id', $store->id)->find($id);
            if (! $sp) continue;
            $price = (float) ($r['price'] ?? 0);
            $offer = ($r['offer_price'] ?? '') === '' ? null : (float) $r['offer_price'];
            $sp->update([
                'price' => max(0.25, $price),
                'offer_price' => $offer && $offer < $price ? $offer : null,
                'offer_ends_at' => $offer && $offer < $price ? ($r['offer_ends_at'] ?: now()->endOfWeek(\Carbon\Carbon::SATURDAY)->toDateString()) : null,
                'in_stock' => ! empty($r['in_stock']),
            ]);
        }

        return back()->with('toast', 'تم حفظ الأسعار');
    }

    public function export()
    {
        $rows = StorePrice::with(['store', 'product'])->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['store_slug', 'product_key', 'product_name', 'pack', 'price', 'offer_price', 'offer_ends_at', 'in_stock']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->store->slug, $r->product->key, $r->product->name_ar, $r->product->pack_label, $r->price, $r->offer_price, $r->offer_ends_at?->toDateString(), $r->in_stock ? 1 : 0]);
            }
            fclose($out);
        }, 'maqadi-prices-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:4096']);
        $fh = fopen($request->file('file')->getRealPath(), 'r');
        $header = array_map(fn ($h) => trim(str_replace("\xEF\xBB\xBF", '', $h)), fgetcsv($fh) ?: []);
        $stores = Store::pluck('id', 'slug');
        $products = Product::pluck('id', 'key');
        $n = 0;
        while (($line = fgetcsv($fh)) !== false) {
            $r = array_combine($header, array_pad($line, count($header), null));
            $sid = $stores[$r['store_slug'] ?? ''] ?? null;
            $pid = $products[$r['product_key'] ?? ''] ?? null;
            if (! $sid || ! $pid || ! is_numeric($r['price'] ?? null)) continue;
            $offer = is_numeric($r['offer_price'] ?? null) && $r['offer_price'] < $r['price'] ? (float) $r['offer_price'] : null;
            StorePrice::updateOrCreate(['store_id' => $sid, 'product_id' => $pid], [
                'price' => (float) $r['price'], 'offer_price' => $offer,
                'offer_ends_at' => $offer ? ($r['offer_ends_at'] ?: null) : null,
                'in_stock' => ($r['in_stock'] ?? '1') !== '0',
            ]);
            $n++;
        }

        return back()->with('toast', "تم استيراد {$n} سعرًا");
    }
}
