<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['collective_id', 'wallet_address', 'split_basis_points'])]
class CollectiveMember extends Model
{
    public function collective(): BelongsTo
    {
        return $this->belongsTo(Collective::class);
    }
}
