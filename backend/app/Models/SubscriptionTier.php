<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['collective_id', 'name', 'price_usdc', 'sc_tier_id'])]
class SubscriptionTier extends Model
{
    public function collective(): BelongsTo
    {
        return $this->belongsTo(Collective::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'tier_id');
    }
}
