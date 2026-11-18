<?php

use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::compress')->name('compress');
Route::livewire('/enhance', 'pages::enhance')->name('enhance');
Route::livewire('/about', 'pages::about')->name('about');

Route::livewire('/settings', 'pages::settings')->name('settings');
