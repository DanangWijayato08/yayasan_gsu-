<?php

use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => 'Gerakan Sedekah Umat API',
        'status' => 'ok',
    ]);
});

Route::get('/sitemap.xml', SitemapController::class);
