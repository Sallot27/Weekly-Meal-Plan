<?php

use App\Services\PriceService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('offers:rotate', function (PriceService $prices) {
    $this->info('تم توليد '.$prices->rotateOffers().' عرضًا لهذا الأسبوع.');
})->purpose('تجديد عروض الأسبوع في كل المتاجر');

Artisan::command('prices:regenerate {--keep-manual}', function (PriceService $prices) {
    $this->info('تم تحديث '.$prices->regenerate(null, (bool) $this->option('keep-manual')).' سعرًا.');
})->purpose('إعادة حساب أسعار المتاجر من معاملات الأسعار');

// العروض الأسبوعية تتجدد كل أحد بعد منتصف الليل بتوقيت الرياض
Schedule::command('offers:rotate')->weeklyOn(0, '00:05')->timezone('Asia/Riyadh');
