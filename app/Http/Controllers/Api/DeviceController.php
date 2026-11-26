<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDeviceRequest;
use App\Http\Resources\DeviceDetailResource;
use App\Http\Resources\DeviceIndexResource;
use App\Http\Resources\DeviceResource;
use App\Models\Device;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DeviceController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $devices = Device::query()
            ->with('latestPing')
            ->orderBy('id')
            ->get();

        return DeviceIndexResource::collection($devices);
    }

    public function store(StoreDeviceRequest $request): JsonResponse
    {
        $device = Device::create($request->validated());

        return (new DeviceResource($device))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Device $device): DeviceDetailResource
    {
        $device->loadMissing('latestPing');

        return new DeviceDetailResource($device);
    }
}
