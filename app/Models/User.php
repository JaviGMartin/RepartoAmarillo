<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Casts\Utf8Scrub;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => Utf8Scrub::class,
            'email' => Utf8Scrub::class,
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->role === UserRole::Admin,
            'tienda' => $this->shops()->exists()
                && in_array($this->role, [UserRole::ShopStaff, UserRole::Admin], true),
            'repartidor' => $this->role === UserRole::Driver,
            default => false,
        };
    }

    /**
     * Tiendas donde este usuario puede operar en el panel Tienda (personal o admin con tiendas).
     *
     * @return BelongsToMany<Shop, $this>
     */
    public function shops(): BelongsToMany
    {
        return $this->belongsToMany(Shop::class, 'shop_user')
            ->withTimestamps();
    }

    /**
     * Núcleos (hubs) donde este usuario puede operar como repartidor.
     *
     * @return BelongsToMany<Hub, $this>
     */
    public function hubs(): BelongsToMany
    {
        return $this->belongsToMany(Hub::class, 'hub_user')
            ->withTimestamps();
    }

    /**
     * Turnos de reparto abiertos y cerrados por este usuario (repartidor).
     *
     * @return HasMany<DriverSession, $this>
     */
    public function driverSessions(): HasMany
    {
        return $this->hasMany(DriverSession::class, 'driver_id');
    }

    /**
     * Pedidos donde este usuario actúa como repartidor.
     *
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'driver_id');
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function deliveredOrdersAsDriver(): HasMany
    {
        return $this->orders();
    }

    /**
     * Liquidaciones de repartidor registradas en administración.
     *
     * @return HasMany<Settlement, $this>
     */
    public function driverSettlements(): HasMany
    {
        return $this->hasMany(Settlement::class, 'driver_id');
    }
}
