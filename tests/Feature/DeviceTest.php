<?php

namespace Tests\Feature;

use App\Models\Device;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class DeviceTest extends TestCase
{
    use RefreshDatabase;

    private const UUID = '550e8400-e29b-41d4-a716-446655440000';

    public function test_device_can_be_created(): void
    {
        $response = $this->postJson('/api/devices', [
            'uuid' => self::UUID,
            'name' => 'Sensor 01',
        ]);

        $response->assertCreated()
            ->assertExactJson([
                'id' => 1,
                'uuid' => self::UUID,
                'name' => 'Sensor 01',
            ]);

        $this->assertDatabaseHas('devices', [
            'uuid' => self::UUID,
            'name' => 'Sensor 01',
        ]);
    }

    public function test_device_creation_requires_uuid_and_name(): void
    {
        $this->postJson('/api/devices', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['uuid', 'name']);
    }

    public function test_device_creation_rejects_invalid_uuid(): void
    {
        $this->postJson('/api/devices', [
            'uuid' => 'not-a-uuid',
            'name' => 'Sensor 01',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('uuid');
    }

    public function test_device_creation_rejects_duplicate_uuid(): void
    {
        Device::factory()->create(['uuid' => self::UUID]);

        $this->postJson('/api/devices', [
            'uuid' => self::UUID,
            'name' => 'Sensor 02',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('uuid');

        $this->assertDatabaseCount('devices', 1);
    }

    public function test_device_creation_rejects_too_long_name(): void
    {
        $this->postJson('/api/devices', [
            'uuid' => (string) Str::uuid(),
            'name' => str_repeat('a', 256),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_device_detail_returns_the_last_ping(): void
    {
        $this->travelTo('2026-05-26 10:00:00');

        $device = Device::factory()->create([
            'uuid' => self::UUID,
            'name' => 'Sensor 01',
        ]);
        $device->pings()->create(['battery_percent' => 85]);

        $this->getJson('/api/devices/'.self::UUID)
            ->assertOk()
            ->assertExactJson([
                'uuid' => self::UUID,
                'name' => 'Sensor 01',
                'last_ping' => '2026-05-26T10:00:00Z',
                'last_battery_percent' => 85,
            ]);
    }

    public function test_device_detail_uses_the_most_recent_ping(): void
    {
        $this->travelTo('2026-05-26 10:00:00');

        $device = Device::factory()->create(['uuid' => self::UUID]);
        $device->pings()->create(['battery_percent' => 85]);
        $device->pings()->create(['battery_percent' => 42]);

        // Both pings share the same created_at, so the newest row must win.
        $this->getJson('/api/devices/'.self::UUID)
            ->assertOk()
            ->assertJsonPath('last_battery_percent', 42);
    }

    public function test_device_detail_returns_nulls_when_device_has_no_pings(): void
    {
        Device::factory()->create(['uuid' => self::UUID, 'name' => 'Sensor 01']);

        $this->getJson('/api/devices/'.self::UUID)
            ->assertOk()
            ->assertExactJson([
                'uuid' => self::UUID,
                'name' => 'Sensor 01',
                'last_ping' => null,
                'last_battery_percent' => null,
            ]);
    }

    public function test_device_detail_returns_404_for_unknown_uuid(): void
    {
        $this->getJson('/api/devices/'.Str::uuid())
            ->assertNotFound()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('message', 'Device not found.');
    }

    public function test_device_list_returns_last_battery_percent_without_pagination(): void
    {
        $first = Device::factory()->create([
            'uuid' => '11111111-1111-4111-8111-111111111111',
            'name' => 'Sensor 01',
        ]);
        $first->pings()->create(['battery_percent' => 85]);

        Device::factory()->create([
            'uuid' => '22222222-2222-4222-8222-222222222222',
            'name' => 'Sensor 02',
        ]);

        $this->getJson('/api/devices')
            ->assertOk()
            ->assertExactJson([
                [
                    'uuid' => '11111111-1111-4111-8111-111111111111',
                    'name' => 'Sensor 01',
                    'last_battery_percent' => 85,
                ],
                [
                    'uuid' => '22222222-2222-4222-8222-222222222222',
                    'name' => 'Sensor 02',
                    'last_battery_percent' => null,
                ],
            ]);
    }

    public function test_device_list_is_empty_when_no_devices_exist(): void
    {
        $this->getJson('/api/devices')
            ->assertOk()
            ->assertExactJson([]);
    }
}
