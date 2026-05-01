<?php

namespace App\Http\Requests;

use App\Models\Collective;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTierRequest extends FormRequest
{
    public function authorize(): bool
    {
        $collective = $this->route()->parameter('id');

        return Collective::where('id', $collective)
            ->where('creator_id', $this->user()->id)
            ->exists();
    }

    public function rules(): array
    {
        return [
            'name' => 'sometimes|string|max:64',
            'price_usdc' => 'sometimes|integer|min:1',
        ];
    }
}
