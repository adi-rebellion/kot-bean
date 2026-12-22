<?php

namespace App\Models;

use Database\Factories\GoTripFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class GoTrip extends Model
{
    /** @use HasFactory<GoTripFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'share_token',
    ];

    protected static function booted(): void
    {
        static::creating(function (GoTrip $trip): void {
            $trip->share_token ??= Str::lower(Str::random(12));
        });
    }

    public function getRouteKeyName(): string
    {
        return 'share_token';
    }

    public function members(): HasMany
    {
        return $this->hasMany(GoExpenseMember::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(GoSharedExpense::class);
    }
}
