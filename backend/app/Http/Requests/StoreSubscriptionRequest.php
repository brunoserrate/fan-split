<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSubscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tier_id' => 'required|integer|exists:subscription_tiers,id',
            'sc_subscription_id' => 'nullable|string',
            'nft_mint_address' => 'nullable|string',
        ];
    }
}
