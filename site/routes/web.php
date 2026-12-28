<?php

use App\Http\Controllers\Admin\AnalyticsController as AdminAnalyticsController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InstitucionalController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\MetaDeliveryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\QueueMonitorController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VideoController;
use App\Http\Controllers\Site\AnalyticsController;
use App\Http\Controllers\Site\CatalogController;
use App\Http\Controllers\Site\FileController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\MetaTrackingController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\RobotsController;
use App\Http\Controllers\Site\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home.index');
Route::get(config('site.catalog_path'), [CatalogController::class, 'index'])->name('site.catalog');
Route::get(config('site.catalog_path').'/{slug}', [CatalogController::class, 'show'])->name('site.product');
Route::get(config('site.catalog_path').'/lote/{ids}', [CatalogController::class, 'batch'])
    ->where('ids', '\d{1,10}(,\d{1,10})*')
    ->middleware('throttle:120,1')
    ->name('site.catalog.batch');
Route::get(config('site.pages.about.path'), [PageController::class, 'about'])->name('site.about');
Route::get(config('site.pages.services.path'), [PageController::class, 'services'])->name('site.services');
Route::get(config('site.pages.videos.path'), [PageController::class, 'videos'])->name('site.videos');
Route::get(config('site.pages.videos.path').'/{slug}', [PageController::class, 'video'])->name('site.video');
Route::get(config('site.pages.videos.path').'/lote/{ids}', [PageController::class, 'videoBatch'])
    ->where('ids', '\d{1,10}(,\d{1,10})*')
    ->middleware('throttle:120,1')
    ->name('site.videos.batch');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap.xml');
Route::get('/robots.txt', RobotsController::class)->name('robots.txt');
Route::get('/media/{uuid}', [FileController::class, 'index'])->whereUuid('uuid')->name('file.index');

Route::post('/analytics/collect', [AnalyticsController::class, 'collect'])
    ->middleware(['signed:relative', 'throttle:120,1'])
    ->name('analytics.collect');

Route::post('/meta/events', MetaTrackingController::class)
    ->middleware('throttle:60,1')
    ->name('meta.events');

Route::prefix('gestao')->group(function () {
    Route::get('/', function () {
        return redirect()->route('login');
    });

    Route::middleware(['auth', 'auth.session', 'password.definitive'])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/analytics', [AdminAnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/analytics/metrics', [AdminAnalyticsController::class, 'metrics'])->name('analytics.metrics');

        Route::middleware('can:super-admin')->group(function () {
            Route::prefix('users')->group(function () {
                Route::get('/', [UserController::class, 'index'])->name('user.index');
                Route::get('/create', [UserController::class, 'create'])->name('user.create');
                Route::post('/store', [UserController::class, 'store'])->name('user.store');
                Route::get('/edit/{user}', [UserController::class, 'edit'])->name('user.edit');
                Route::post('/save/{user}', [UserController::class, 'update'])->name('user.update');
                Route::post('/reset-password/{user}', [UserController::class, 'resetPassword'])->name('user.reset-password');
                Route::delete('/delete/{user}', [UserController::class, 'destroy'])->name('user.delete');
            });

            Route::get('/queue-monitor', [QueueMonitorController::class, 'index'])->name('queue-monitor.index');
            Route::get('/queue-monitor/data', [QueueMonitorController::class, 'data'])->name('queue-monitor.data');
            Route::get('/meta-deliveries', [MetaDeliveryController::class, 'index'])->name('meta-deliveries.index');
            Route::get('/meta-deliveries/data', [MetaDeliveryController::class, 'data'])->name('meta-deliveries.data');
        });

        Route::get('/site-settings', [SiteSettingController::class, 'edit'])->name('site.setting.edit');
        Route::post('/site-settings', [SiteSettingController::class, 'update'])->name('site.setting.update');

        Route::prefix('institucional')->group(function () {
            Route::get('/', [InstitucionalController::class, 'index'])->name('institucional.index');
            Route::get('/create', [InstitucionalController::class, 'create'])->name('institucional.create');
            Route::post('/store', [InstitucionalController::class, 'store'])->name('institucional.store');
            Route::get('/edit/{institucional}', [InstitucionalController::class, 'edit'])->name('institucional.edit');
            Route::post('/save/{institucional}', [InstitucionalController::class, 'update'])->name('institucional.update');
            Route::delete('/delete/{institucional}', [InstitucionalController::class, 'destroy'])->middleware('can:super-admin')->name('institucional.delete');
            Route::delete('/delete-file/{fileId}/{institucional}', [InstitucionalController::class, 'destroyFile'])->name('institucional.removeFile');
        });

        Route::prefix('videos')->group(function () {
            Route::get('/', [VideoController::class, 'index'])->name('video.index');
            Route::get('/create', [VideoController::class, 'create'])->name('video.create');
            Route::post('/store', [VideoController::class, 'store'])->name('video.store');
            Route::get('/edit/{video}', [VideoController::class, 'edit'])->name('video.edit');
            Route::post('/save/{video}', [VideoController::class, 'update'])->name('video.update');
            Route::delete('/delete/{video}', [VideoController::class, 'destroy'])->name('video.delete');
        });

        Route::prefix('categories')->group(function () {
            Route::get('/', [CategoryController::class, 'index'])->name('category.index');
            Route::get('/create', [CategoryController::class, 'create'])->name('category.create');
            Route::post('/store', [CategoryController::class, 'store'])->name('category.store');
            Route::get('/edit/{category}', [CategoryController::class, 'edit'])->name('category.edit');
            Route::post('/save/{category}', [CategoryController::class, 'update'])->name('category.update');
            Route::delete('/delete/{category}', [CategoryController::class, 'destroy'])->name('category.delete');
        });

        Route::prefix('file')->group(function () {
            Route::post('/sort', [MediaController::class, 'sort'])->name('media.sort');
        });

        Route::prefix('products')->group(function () {
            Route::get('/', [ProductController::class, 'index'])->name('product.index');
            Route::get('/create', [ProductController::class, 'create'])->name('product.create');
            Route::post('/store', [ProductController::class, 'store'])->name('product.store');
            Route::post('/sort', [ProductController::class, 'sort'])->name('product.sort');
            Route::get('/edit/{product}', [ProductController::class, 'edit'])->name('product.edit');
            Route::post('/save/{product}', [ProductController::class, 'update'])->name('product.update');
            Route::delete('/delete/{product}', [ProductController::class, 'destroy'])->name('product.delete');
            Route::delete('/delete-file/{fileId}/{product}', [ProductController::class, 'destroyFile'])->name('product.removeFile');
        });

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });

    require __DIR__.'/auth.php';
});

// Endereço desconhecido passa pelo grupo web, para a página 404 ter sessão e dados do site.
Route::fallback(fn () => abort(404));
