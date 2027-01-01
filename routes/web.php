<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MusicController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TitleController;
use App\Http\Controllers\Webhooks\SoundcloudTrackWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/films', [TitleController::class, 'films'])->name('films.index');
Route::get('/films/{slug}', [TitleController::class, 'film'])->name('films.show');
Route::get('/tv', [TitleController::class, 'tv'])->name('tv.index');
Route::get('/tv/{slug}', [TitleController::class, 'series'])->name('tv.show');
Route::get('/music', [MusicController::class, 'index'])->name('music.index');

Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/feed', [BlogController::class, 'feed'])->name('blog.feed');
Route::get('/blog/category/{slug}', [BlogController::class, 'category'])->name('blog.category');
Route::get('/blog/tag/{tag}', [BlogController::class, 'tag'])->name('blog.tag');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->name('blog.show');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::post('/webhooks/soundcloud-track', [SoundcloudTrackWebhookController::class, 'store'])
    ->name('webhooks.soundcloud-track');
