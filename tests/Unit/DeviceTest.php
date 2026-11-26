<?php

namespace Tests\Unit;

use App\Models\Device;
use PHPUnit\Framework\TestCase;

class DeviceTest extends TestCase
{
    public function test_devices_are_addressed_by_uuid_in_routes(): void
    {
        $this->assertSame('uuid', (new Device)->getRouteKeyName());
    }
}
