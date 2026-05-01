<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password', 'role', 'auth_type', 'wallet_address', 'nonce', 'google_id', 'avatar_url'])]
#[Hidden(['password', 'remember_token', 'nonce'])]
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isCreator(): bool
    {
        return $this->role === 'creator';
    }

    public function isFan(): bool
    {
        return $this->role === 'fan';
    }

    public function creatorProfile(): HasOne
    {
        return $this->hasOne(CreatorProfile::class);
    }

    public function fanProfile(): HasOne
    {
        return $this->hasOne(FanProfile::class);
    }

    public function collectives(): HasMany
    {
        return $this->hasMany(Collective::class, 'creator_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'fan_id');
    }
}
