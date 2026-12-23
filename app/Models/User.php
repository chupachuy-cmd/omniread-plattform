<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_CLIENT = 'client';

    public const CLIENT_TYPE_AUTHOR_SIMPLE = 'author_simple';

    public const CLIENT_TYPE_PUBLISHER = 'publisher';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'client_type',
        'organization_name',
        'country_code',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => self::ROLE_CLIENT,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Editorial profiles managed by this user.
     *
     * @return HasMany<EditorialProfile, $this>
     */
    public function editorialProfiles(): HasMany
    {
        return $this->hasMany(EditorialProfile::class);
    }

    /**
     * Books submitted by this user.
     *
     * @return HasMany<Book, $this>
     */
    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }

    /**
     * Commercial orders where this user is the payer.
     *
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Determine whether the user belongs to OmniRead Studio's internal team.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Determine whether the user is a client account.
     */
    public function isClient(): bool
    {
        return $this->role === self::ROLE_CLIENT;
    }

    /**
     * Determine whether the user is an express/simple author client.
     */
    public function isAuthorSimple(): bool
    {
        return $this->isClient() && $this->client_type === self::CLIENT_TYPE_AUTHOR_SIMPLE;
    }

    /**
     * Determine whether the user is a publisher client with editorial profiles.
     */
    public function isPublisher(): bool
    {
        return $this->isClient() && $this->client_type === self::CLIENT_TYPE_PUBLISHER;
    }
}
