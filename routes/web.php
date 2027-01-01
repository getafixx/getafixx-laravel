<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\Webhooks\SoundcloudTrackWebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::post('/webhooks/soundcloud-track', [SoundcloudTrackWebhookController::class, 'store'])
    ->name('webhooks.soundcloud-track');
