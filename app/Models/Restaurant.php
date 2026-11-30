<?php

namespace App\Models;

use App\Support\MenuProductFields;
use App\Support\OnlineOrderingSettings;
use App\Support\Timezones;
use Database\Factories\RestaurantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Restaurant extends Model
{
    /** @use HasFactory<RestaurantFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'logo_path',
        'address',
        'phone',
        'email',
        'gstin',
        'currency',
        'timezone',
        'default_tax_rate',
        'settings',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
            'default_tax_rate' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('role_id')
            ->withTimestamps();
    }

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function restaurantTables(): HasMany
    {
        return $this->hasMany(RestaurantTable::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function kots(): HasMany
    {
        return $this->hasMany(Kot::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function inventoryTransactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function vendors(): HasMany
    {
        return $this->hasMany(Vendor::class);
    }

    public function stockItems(): HasMany
    {
        return $this->hasMany(StockItem::class);
    }

    public function aiImageGenerations(): HasMany
    {
        return $this->hasMany(AiImageGeneration::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function cashRegisterSessions(): HasMany
    {
        return $this->hasMany(CashRegisterSession::class);
    }

    public function usesTables(): bool
    {
        return (bool) ($this->settings['tables_enabled'] ?? true);
    }

    /** @return array<string, bool> */
    public function menuProductFields(): array
    {
        return MenuProductFields::resolve($this->settings['menu_product_fields'] ?? null);
    }

    public function menuProductFieldEnabled(string $field): bool
    {
        return MenuProductFields::enabled($this->settings['menu_product_fields'] ?? null, $field);
    }

    public function resolvedTimezone(): string
    {
        return Timezones::resolve($this->timezone);
    }

    public function loyaltyEnabled(): bool
    {
        return (bool) ($this->settings['loyalty_enabled'] ?? false);
    }

    public function themeColor(): string
    {
        $color = $this->settings['theme_color'] ?? '#f59e0b';

        return preg_match('/^#[0-9A-Fa-f]{6}$/', $color) ? $color : '#f59e0b';
    }

    public function onlineOrderingSettings(): OnlineOrderingSettings
    {
        return OnlineOrderingSettings::forRestaurant($this);
    }

    public function onlineOrderingEnabled(): bool
    {
        return $this->onlineOrderingSettings()->enabled();
    }

    public function isOnlineOrderingOpen(): bool
    {
        return $this->onlineOrderingSettings()->isOpenNow($this);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path
            ? Storage::disk('public')->url($this->logo_path)
            : null;
    }
}
