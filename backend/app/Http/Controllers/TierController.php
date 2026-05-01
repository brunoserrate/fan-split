<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTierRequest;
use App\Http\Requests\UpdateTierRequest;
use App\Models\Collective;
use App\Models\SubscriptionTier;
use Illuminate\Http\JsonResponse;

class TierController extends Controller
{
    public function index(string $collectiveId): JsonResponse
    {
        $collective = Collective::findOrFail($collectiveId);

        $tiers = $collective->tiers()->orderBy('created_at', 'asc')->get();

        return response()->json([
            'data' => $tiers,
        ]);
    }

    public function store(StoreTierRequest $request, string $collectiveId): JsonResponse
    {
        $collective = Collective::findOrFail($collectiveId);

        if ($collective->tiers()->count() >= 3) {
            return response()->json([
                'message' => 'Maximum of 3 tiers per collective reached',
            ], 422);
        }

        $tier = $collective->tiers()->create($request->validated());

        return response()->json([
            'message' => 'Tier created successfully',
            'data' => $tier,
        ], 201);
    }

    public function update(UpdateTierRequest $request, string $collectiveId, string $tierId): JsonResponse
    {
        $tier = SubscriptionTier::where('collective_id', $collectiveId)
            ->findOrFail($tierId);

        $tier->update($request->validated());

        return response()->json([
            'message' => 'Tier updated successfully',
            'data' => $tier->fresh(),
        ]);
    }

    public function destroy(string $collectiveId, string $tierId): JsonResponse
    {
        $collective = Collective::findOrFail($collectiveId);

        if ($collective->creator_id !== request()->user()->id) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        $tier = SubscriptionTier::where('collective_id', $collectiveId)
            ->findOrFail($tierId);

        if ($tier->subscriptions()->exists()) {
            return response()->json([
                'message' => 'Cannot delete tier with active subscriptions',
            ], 422);
        }

        $tier->delete();

        return response()->json([
            'message' => 'Tier deleted successfully',
        ]);
    }
}
