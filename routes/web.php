<?php

use App\Http\Controllers\CompressController;
use Illuminate\Support\Facades\Route;

Route::get('/info', function () {
    phpinfo();
});

Route::get('/', [CompressController::class, 'index']);
Route::post('/compress', [CompressController::class, 'store']);
