<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

Route::get('/robots.txt', function (): Response {
    $sitemapUrl = rtrim((string) config('app.url'), '/').'/sitemap.xml';
    $directives = app()->isProduction()
        ? "User-agent: *\nAllow: /\nDisallow: /login\nDisallow: /register\nDisallow: /laporan\nDisallow: /lapor-hilang\nDisallow: /lapor-temuan\n"
        : "User-agent: *\nDisallow: /\n";

    return response($directives."\nSitemap: ".$sitemapUrl."\n", 200, [
        'Content-Type' => 'text/plain; charset=UTF-8',
    ]);
})->name('robots');

Route::get('/sitemap.xml', function (): Response {
    $homeUrl = htmlspecialchars(rtrim((string) config('app.url'), '/').'/', ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
        .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n"
        ."  <url>\n    <loc>{$homeUrl}</loc>\n  </url>\n"
        .'</urlset>';

    return response($xml, 200, [
        'Content-Type' => 'application/xml; charset=UTF-8',
    ]);
})->name('sitemap');

Route::get('/', [BarangController::class, 'home'])->name('home');
Route::redirect('/nemu', '/', 301)->name('nemu');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/laporan', [BarangController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/create', [BarangController::class, 'create'])->name('laporan.create');
    Route::post('/laporan', [BarangController::class, 'store'])->name('laporan.store');
    Route::get('/laporan/{barang}/edit', [BarangController::class, 'edit'])->name('laporan.edit');
    Route::put('/laporan/{barang}', [BarangController::class, 'update'])->name('laporan.update');
    Route::delete('/laporan/{barang}', [BarangController::class, 'destroy'])->name('laporan.destroy');
    Route::get('/lapor-hilang', [BarangController::class, 'createLost'])->name('laporan.lost.create');
    Route::get('/lapor-temuan', [BarangController::class, 'createFound'])->name('laporan.found.create');
});
