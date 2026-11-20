<?php

use App\Http\Controllers\CompressController;
use Illuminate\Support\Facades\Route;

Route::get('/compress-view', [CompressController::class, 'index']);

Route::livewire('/', 'pages::compress')->name('compress');
Route::livewire('/compress/result/{token}', 'pages::compress-result')->name('compress.result');
Route::livewire('/enhance', 'pages::enhance')->name('enhance');
Route::livewire('/about', 'pages::about')->name('about');

Route::livewire('/settings', 'pages::settings')->name('settings');
