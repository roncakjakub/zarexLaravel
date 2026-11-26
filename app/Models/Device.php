<?php

namespace App\Models;

use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Device extends Model
{
    /** @use HasFactory<DeviceFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid',
        'name',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * @return HasMany<Ping, $this>
     */
    public function pings(): HasMany
    {
        return $this->hasMany(Ping::class);
    }

    /**
     * @return HasOne<Ping, $this>
     */
    public function latestPing(): HasOne
    {
        return $this->hasOne(Ping::class)->latestOfMany();
    }
}
