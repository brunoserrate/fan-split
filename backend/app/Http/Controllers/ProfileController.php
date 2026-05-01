<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        $profile = $user->isCreator()
            ? $user->creatorProfile
            : $user->fanProfile;

        return response()->json([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'auth_type' => $user->auth_type,
                'wallet_address' => $user->wallet_address,
                'avatar_url' => $user->avatar_url,
                'profile' => $profile,
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isCreator()) {
            $validated = $request->validate([
                'name' => 'sometimes|string|max:255',
                'display_name' => 'sometimes|string|max:255',
                'bio' => 'sometimes|nullable|string|max:1000',
                'avatar_url' => 'sometimes|nullable|url|max:2048',
            ]);

            if (isset($validated['name'])) {
                $user->update(['name' => $validated['name']]);
            }

            $profileData = array_filter(
                $validated,
                fn ($key) => in_array($key, ['display_name', 'bio', 'avatar_url']),
                ARRAY_FILTER_USE_KEY
            );

            if (! empty($profileData)) {
                $user->creatorProfile()->update($profileData);
            }
        } else {
            $validated = $request->validate([
                'name' => 'sometimes|string|max:255',
                'display_name' => 'sometimes|nullable|string|max:255',
                'avatar_url' => 'sometimes|nullable|url|max:2048',
            ]);

            if (isset($validated['name'])) {
                $user->update(['name' => $validated['name']]);
            }

            $profileData = collect($validated)
                ->only(['display_name', 'avatar_url'])
                ->toArray();

            if (! empty($profileData)) {
                $user->fanProfile()->update($profileData);
            }
        }

        $user->refresh();

        return response()->json([
            'message' => 'Profile updated successfully',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'role' => $user->role,
                'profile' => $user->isCreator()
                    ? $user->creatorProfile
                    : $user->fanProfile,
            ],
        ]);
    }
}
