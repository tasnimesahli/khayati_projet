<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Notifications\ResetPasswordNotification;
use InvalidArgumentException;

#[Fillable(['name', 'first_name', 'last_name', 'username', 'email', 'password', 'phone', 'city', 'role', 'avatar_path', 'locale', 'theme', 'notify_requests', 'notify_reviews', 'notify_orders', 'show_phone', 'show_whatsapp', 'show_call', 'show_city'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_CLIENT = 'client';
    public const ROLE_TAILOR = 'tailor';
    public const LOCALES = ['ar', 'fr', 'en'];

    protected $attributes = [
        'notify_requests' => true, 'notify_reviews' => true, 'notify_orders' => true,
        'show_phone' => false, 'show_whatsapp' => true, 'show_call' => true, 'show_city' => true,
    ];

    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if (! in_array($user->role, [self::ROLE_CLIENT, self::ROLE_TAILOR], true)) {
                throw new InvalidArgumentException('Invalid user role.');
            }
            if (! in_array($user->locale ?? 'fr', self::LOCALES, true)) {
                throw new InvalidArgumentException('Invalid locale.');
            }
            if ($user->role === self::ROLE_CLIENT) {
                $user->username = null;
            }
        });
        // Morph notifications have no FK cascade; clean them with the account.
        static::deleting(fn (User $user) => $user->notifications()->delete());
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notify_requests' => 'boolean', 'notify_reviews' => 'boolean', 'notify_orders' => 'boolean',
            'show_phone' => 'boolean', 'show_whatsapp' => 'boolean', 'show_call' => 'boolean', 'show_city' => 'boolean',
        ];
    }

    public function avatarUrl(): ?string
    {
        if (! $this->avatar_path) { return null; }
        return str_starts_with($this->avatar_path, 'http') ? $this->avatar_path : asset('storage/'.$this->avatar_path);
    }
    public function phoneDigits(): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $this->phone);
        if (str_starts_with($digits, '00')) { $digits = substr($digits, 2); }
        return strlen($digits) >= 8 ? $digits : null;
    }
    public function whatsappUrl(): ?string { return $this->phoneDigits() ? 'https://wa.me/'.$this->phoneDigits() : null; }
    public function callUrl(): ?string { return $this->phoneDigits() ? 'tel:+'.$this->phoneDigits() : null; }
    /** Send the localized Khayati password-reset email instead of the framework default. */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /** Keep the legacy single name in sync with nom + prénom. */
    public function syncFullName(): void
    {
        if (! $this->isDirty(['first_name', 'last_name'])) { return; }
        $full = trim(($this->first_name ?? '').' '.($this->last_name ?? ''));
        if ($full !== '') { $this->name = $full; }
    }
    public function isTailor(): bool { return $this->role === self::ROLE_TAILOR; }
    public function isClient(): bool { return $this->role === self::ROLE_CLIENT; }

    public function scopeTailors(Builder $query): Builder { return $query->where('role', self::ROLE_TAILOR); }
    public function scopeClients(Builder $query): Builder { return $query->where('role', self::ROLE_CLIENT); }

    public function tailorProfile(): HasOne { return $this->hasOne(TailorProfile::class); }
    public function clientProfile(): HasOne { return $this->hasOne(ClientProfile::class); }
    public function measurements(): HasOne { return $this->hasOne(Measurement::class, 'client_id'); }
    public function tailorClients(): HasMany { return $this->hasMany(TailorClient::class, 'tailor_id'); }
    public function linkedTailorClients(): HasMany { return $this->hasMany(TailorClient::class, 'linked_user_id'); }
    public function orders(): HasMany { return $this->hasMany(Order::class, 'tailor_id'); }
    public function sentRequests(): HasMany { return $this->hasMany(TailoringRequest::class, 'client_id'); }
    public function receivedRequests(): HasMany { return $this->hasMany(TailoringRequest::class, 'tailor_id'); }
    public function writtenReviews(): HasMany { return $this->hasMany(Review::class, 'client_id'); }
    public function receivedReviews(): HasMany { return $this->hasMany(Review::class, 'tailor_id'); }
    public function portfolioItems(): HasMany { return $this->hasMany(PortfolioItem::class, 'tailor_id'); }
    /** First portfolio post, used as the tailor card cover. */
    public function coverPortfolioItem(): HasOne
    {
        return $this->hasOne(PortfolioItem::class, 'tailor_id')
            ->ofMany(['sort_order' => 'min', 'id' => 'min']);
    }
}
