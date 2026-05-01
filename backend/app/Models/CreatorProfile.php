<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'display_name', 'wallet_address', 'avatar_url', 'bio'])]
class CreatorProfile extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function collectives()
    {
        return $this->hasMany(Collective::class, 'creator_id', 'user_id');
    }
}
