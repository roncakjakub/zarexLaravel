<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'status' => 'ok',
    'endpoints' => [
        'GET /api/devices',
        'POST /api/devices',
        'GET /api/devices/{uuid}',
        'POST /api/devices/{uuid}/ping',
    ],
]));
