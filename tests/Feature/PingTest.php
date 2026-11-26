<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\Ping;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PingTest extends TestCase
{
    use RefreshDatabase;

    public function test_ping_can_be_stored_for_a_device(): void
    {
        $device = Device::factory()->create();

        $this->postJson("/api/devices/{$device->uuid}/ping", [
            'battery_percent' => 85,
        ])
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);

        $this->assertDatabaseHas('pings', [
            'device_id' => $device->id,
            'battery_percent' => 85,
        ]);
    }

    public function test_ping_is_timestamped_but_has_no_updated_at_column(): void
    {
        $this->travelTo('2026-05-26 10:00:00');

        $device = Device::factory()->create();
        $this->postJson("/api/devices/{$device->uuid}/ping", ['battery_percent' => 10])
            ->assertOk();

        $ping = Ping::query()->sole();

        $this->assertFalse(Schema::hasColumn('pings', 'updated_at'));
        $this->assertSame('2026-05-26 10:00:00', $ping->created_at->format('Y-m-d H:i:s'));
    }

    #[DataProvider('invalidBatteryPercentValues')]
    public function test_ping_validates_battery_percent(array $payload): void
    {
        $device = Device::factory()->create();

        $this->postJson("/api/devices/{$device->uuid}/ping", $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('battery_percent');

        $this->assertDatabaseCount('pings', 0);
    }

    /**
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function invalidBatteryPercentValues(): array
    {
        return [
            'missing value' => [[]],
            'negative value' => [['battery_percent' => -1]],
            'above 100' => [['battery_percent' => 101]],
            'not a number' => [['battery_percent' => 'abc']],
            'decimal number' => [['battery_percent' => 85.5]],
        ];
    }

    public function test_ping_accepts_boundary_values(): void
    {
        $device = Device::factory()->create();

        foreach ([0, 100] as $value) {
            $this->postJson("/api/devices/{$device->uuid}/ping", ['battery_percent' => $value])
                ->assertOk();
        }

        $this->assertDatabaseCount('pings', 2);
    }

    public function test_ping_returns_404_for_unknown_device(): void
    {
        $this->postJson('/api/devices/'.Str::uuid().'/ping', ['battery_percent' => 50])
            ->assertNotFound()
            ->assertHeader('content-type', 'application/json')
            ->assertJsonPath('message', 'Device not found.');

        $this->assertDatabaseCount('pings', 0);
    }
}
