<?php

namespace App\Http\Controllers;

use App\Models\Collective;
use App\Models\CollectiveMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CollectiveController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $collectives = Collective::where('creator_id', $user->id)
            ->with(['members', 'tiers'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'data' => $collectives,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'required|string|max:64',
            'description' => 'nullable|string|max:1000',
            'members' => 'nullable|array|max:9',
            'members.*.wallet_address' => 'required|string',
            'members.*.split_basis_points' => 'required|integer|min:1|max:10000',
        ]);

        $members = $validated['members'] ?? [];
        $totalBps = collect($members)->sum('split_basis_points');

        if ($totalBps > 10000) {
            return response()->json([
                'message' => 'Total splits exceed 10000 basis points',
            ], 422);
        }

        if ($totalBps === 10000 && count($members) > 0) {
            return response()->json([
                'message' => 'Creator must have a non-zero split',
            ], 422);
        }

        $collective = Collective::create([
            'creator_id' => $user->id,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
        ]);

        $creatorBps = 10000 - $totalBps;
        CollectiveMember::create([
            'collective_id' => $collective->id,
            'wallet_address' => $user->wallet_address,
            'split_basis_points' => $creatorBps,
        ]);

        foreach ($members as $member) {
            CollectiveMember::create([
                'collective_id' => $collective->id,
                'wallet_address' => $member['wallet_address'],
                'split_basis_points' => $member['split_basis_points'],
            ]);
        }

        $collective->load('members');

        return response()->json([
            'message' => 'Collective created successfully',
            'data' => $collective,
        ], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $collective = Collective::with(['members', 'tiers'])
            ->findOrFail($id);

        if ($collective->creator_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        return response()->json([
            'data' => $collective,
        ]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $collective = Collective::findOrFail($id);

        if ($collective->creator_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:64',
            'description' => 'nullable|string|max:1000',
        ]);

        $collective->update($validated);
        $collective->load('members');

        return response()->json([
            'message' => 'Collective updated successfully',
            'data' => $collective,
        ]);
    }

    public function addMember(Request $request, string $id): JsonResponse
    {
        $collective = Collective::with('members')->findOrFail($id);

        if ($collective->creator_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        $validated = $request->validate([
            'wallet_address' => 'required|string',
            'split_basis_points' => 'required|integer|min:1|max:10000',
        ]);

        $memberCount = $collective->members->count();
        if ($memberCount >= 10) {
            return response()->json([
                'message' => 'Maximum of 10 members reached',
            ], 422);
        }

        $exists = $collective->members
            ->contains('wallet_address', $validated['wallet_address']);
        if ($exists) {
            return response()->json([
                'message' => 'Member already exists in the collective',
            ], 422);
        }

        CollectiveMember::create([
            'collective_id' => $collective->id,
            'wallet_address' => $validated['wallet_address'],
            'split_basis_points' => $validated['split_basis_points'],
        ]);

        $collective->load('members');

        return response()->json([
            'message' => 'Member added successfully',
            'data' => $collective,
        ], 201);
    }

    public function removeMember(Request $request, string $id, string $memberId): JsonResponse
    {
        $collective = Collective::findOrFail($id);

        if ($collective->creator_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        $member = CollectiveMember::where('collective_id', $collective->id)
            ->findOrFail($memberId);

        if ($member->wallet_address === $request->user()->wallet_address) {
            return response()->json([
                'message' => 'Cannot remove the collective creator',
            ], 422);
        }

        $member->delete();
        $collective->load('members');

        return response()->json([
            'message' => 'Member removed successfully',
            'data' => $collective,
        ]);
    }

    public function updateSplits(Request $request, string $id): JsonResponse
    {
        $collective = Collective::findOrFail($id);

        if ($collective->creator_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Unauthorized',
            ], 403);
        }

        $validated = $request->validate([
            'splits' => 'required|array|min:1',
            'splits.*.wallet_address' => 'required|string',
            'splits.*.split_basis_points' => 'required|integer|min:0|max:10000',
        ]);

        $totalBps = collect($validated['splits'])->sum('split_basis_points');
        if ($totalBps !== 10000) {
            return response()->json([
                'message' => 'Splits must sum to exactly 10000 basis points (got ' . $totalBps . ')',
            ], 422);
        }

        foreach ($validated['splits'] as $split) {
            CollectiveMember::where('collective_id', $collective->id)
                ->where('wallet_address', $split['wallet_address'])
                ->update(['split_basis_points' => $split['split_basis_points']]);
        }

        $collective->load('members');

        return response()->json([
            'message' => 'Splits updated successfully',
            'data' => $collective,
        ]);
    }
}
