<?php

use App\Http\Controllers\Website\Admin\GalleryController;
use App\Http\Controllers\Website\Admin\MessageController;
use App\Http\Controllers\Website\Admin\PageController as AdminPageController;
use App\Http\Controllers\Website\Admin\PostController as AdminPostController;
use App\Http\Controllers\Website\Admin\SectionController;
use App\Http\Controllers\Website\Admin\SettingController;
use App\Http\Controllers\Website\AdminEntryController;
use App\Http\Controllers\Website\ContactController;
use App\Http\Controllers\Website\PageController;
use App\Http\Controllers\Website\PostController;
use App\Http\Controllers\Website\SeoController;
use Illuminate\Support\Facades\Route;

Route::get('/admin', AdminEntryController::class)->name('admin');

Route::middleware(['auth', 'permission:website.manage'])->prefix('admin/website')->name('admin.website.')->group(function (): void {
    Route::get('/', [AdminPageController::class, 'index'])->name('index');
    Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');

    Route::resource('pages', AdminPageController::class)->except(['index', 'show']);
    Route::post('/pages/{page}/sections', [SectionController::class, 'store'])->name('sections.store');
    Route::post('/pages/{page}/move', [AdminPageController::class, 'move'])->name('pages.move');
    Route::post('/sections/{section}/move', [SectionController::class, 'move'])->name('sections.move');
    Route::post('/sections/{section}/toggle', [SectionController::class, 'toggle'])->name('sections.toggle');
    Route::get('/sections/{section}/edit', [SectionController::class, 'edit'])->name('sections.edit');
    Route::put('/sections/{section}', [SectionController::class, 'update'])->name('sections.update');
    Route::delete('/sections/{section}', [SectionController::class, 'destroy'])->name('sections.destroy');

    Route::resource('posts', AdminPostController::class)->except('show');
    Route::resource('gallery', GalleryController::class)->except('show')->parameters(['gallery' => 'item']);

    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::post('/messages/{message}/read', [MessageController::class, 'markRead'])->name('messages.read');
    Route::delete('/messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');
});

Route::get('/', [PageController::class, 'home'])->name('website.home');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('website.sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('website.robots');
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('website.llms');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('website.contact.store');
Route::get('/updates/{slug}', [PostController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('website.post');

// Keep this last: it matches any single-segment page slug.
Route::get('/{slug}', [PageController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('website.page');
