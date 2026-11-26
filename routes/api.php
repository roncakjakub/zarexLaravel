<?php

use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\PingController;
use Illuminate\Support\Facades\Route;

Route::get('/devices', [DeviceController::class, 'index'])->name('devices.index');
Route::post('/devices', [DeviceController::class, 'store'])->name('devices.store');
Route::get('/devices/{device}', [DeviceController::class, 'show'])->name('devices.show');
Route::post('/devices/{device}/ping', [PingController::class, 'store'])->name('devices.ping');
