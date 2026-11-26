<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePingRequest;
use App\Models\Device;
use Illuminate\Http\JsonResponse;

class PingController extends Controller
{
    public function store(StorePingRequest $request, Device $device): JsonResponse
    {
        $device->pings()->create($request->validated());

        return response()->json(['status' => 'ok']);
    }
}
