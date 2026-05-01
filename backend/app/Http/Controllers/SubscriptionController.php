<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSubscriptionRequest;
use App\Models\Subscription;
use App\Models\SubscriptionTier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $subscriptions = Subscription::where('fan_id', $user->id)
            ->where('status', 'active')
            ->with(['tier.collective'])
            ->orderBy('expires_at', 'desc')
            ->get();

        return response()->json([
            'data' => $subscriptions,
        ]);
    }

    public function store(StoreSubscriptionRequest $request): JsonResponse
    {
        $user = $request->user();
        $tier = SubscriptionTier::findOrFail($request->validated('tier_id'));

        $existingActive = Subscription::where('fan_id', $user->id)
            ->where('tier_id', $tier->id)
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->exists();

        if ($existingActive) {
            return response()->json([
                'message' => 'Already subscribed to this tier',
            ], 422);
        }

        $existingInCollective = Subscription::where('fan_id', $user->id)
            ->whereHas('tier', fn ($q) => $q->where('collective_id', $tier->collective_id))
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->exists();

        if ($existingInCollective) {
            return response()->json([
                'message' => 'Already subscribed to a tier in this collective',
            ], 422);
        }

        $subscription = Subscription::create([
            'fan_id' => $user->id,
            'tier_id' => $tier->id,
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addDays(30),
            'sc_subscription_id' => $request->validated('sc_subscription_id'),
            'nft_mint_address' => $request->validated('nft_mint_address'),
        ]);

        $subscription->load(['tier.collective']);

        return response()->json([
            'message' => 'Subscription recorded successfully',
            'data' => $subscription,
        ], 201);
    }

    public function verify(Request $request, string $subscriptionId): JsonResponse
    {
        $subscription = Subscription::with(['tier.collective'])
            ->findOrFail($subscriptionId);

        $expiresAt = $subscription->expires_at;
        $isActive = $subscription->status === 'active'
            && $expiresAt !== null
            && now()->lt($expiresAt);

        return response()->json([
            'data' => [
                'subscription' => $subscription,
                'is_active' => $isActive,
                'verified_at' => now()->toIso8601String(),
            ],
        ]);
    }
}
