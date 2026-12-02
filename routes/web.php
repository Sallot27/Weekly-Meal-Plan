<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\GroceryController;
use App\Http\Controllers\HouseholdController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\RecipeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [OnboardingController::class, 'welcome'])->name('welcome');
Route::get('/start', [OnboardingController::class, 'start'])->name('start');
Route::post('/start', [OnboardingController::class, 'store'])->name('start.store')->middleware('throttle:20,1');
Route::post('/estimate', [OnboardingController::class, 'estimate'])->name('estimate')->middleware('throttle:60,1');
Route::post('/join', [HouseholdController::class, 'join'])->name('join')->middleware('throttle:10,1');
Route::get('/generating', [OnboardingController::class, 'generating'])->name('generating');

Route::get('/recipes', [RecipeController::class, 'index'])->name('recipes.index');
Route::get('/recipes/{recipe}', [RecipeController::class, 'show'])->name('recipes.show');

Route::middleware('household')->group(function () {
    Route::get('/plan', [PlanController::class, 'show'])->name('plan');
    Route::post('/plan/confirm', [PlanController::class, 'confirm'])->name('plan.confirm');
    Route::post('/plan/regenerate', [PlanController::class, 'regenerate'])->name('plan.regenerate');
    Route::post('/plan/store', [PlanController::class, 'changeStore'])->name('plan.store');
    Route::post('/plan/items/{item}/swap', [PlanController::class, 'swap'])->name('plan.swap');
    Route::post('/plan/items/{item}/cooked', [PlanController::class, 'cooked'])->name('plan.cooked');
    Route::post('/recipes/{recipe}/add-to-plan', [PlanController::class, 'replace'])->name('plan.replace');

    Route::get('/grocery', [GroceryController::class, 'index'])->name('grocery');
    Route::post('/grocery/toggle', [GroceryController::class, 'toggle'])->name('grocery.toggle');
    Route::get('/grocery/compare', [GroceryController::class, 'compare'])->name('grocery.compare');

    Route::post('/recipes/{recipe}/favorite', [RecipeController::class, 'favorite'])->name('recipes.favorite');
    Route::get('/favorites', [RecipeController::class, 'favorites'])->name('favorites');

    Route::get('/settings', [HouseholdController::class, 'settings'])->name('settings');
    Route::post('/settings', [HouseholdController::class, 'update'])->name('settings.update');
    Route::post('/leave', [HouseholdController::class, 'leave'])->name('leave');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AdminController::class, 'loginForm'])->name('login');
    Route::post('/login', [AdminController::class, 'login'])->middleware('throttle:5,1');
    Route::middleware('admin')->group(function () {
        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::post('/logout', [AdminController::class, 'logout'])->name('logout');
        Route::post('/stores/{store}', [AdminController::class, 'updateStore'])->name('stores.update');
        Route::post('/stores/{store}/regenerate', [AdminController::class, 'regenerate'])->name('stores.regenerate');
        Route::post('/offers/rotate', [AdminController::class, 'rotateOffers'])->name('offers.rotate');
        Route::get('/prices', [AdminController::class, 'prices'])->name('prices');
        Route::post('/prices/{store}', [AdminController::class, 'savePrices'])->name('prices.save');
        Route::get('/export', [AdminController::class, 'export'])->name('export');
        Route::post('/import', [AdminController::class, 'import'])->name('import');
    });
});
