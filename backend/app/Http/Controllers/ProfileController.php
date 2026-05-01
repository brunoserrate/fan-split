<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(string $wallet): JsonResponse
    {
        return response()->json([
            'message' => 'Profile retrieved successfully',
            'data' => ['wallet' => $wallet],
        ]);
    }

    public function update(Request $request, string $wallet): JsonResponse
    {
        return response()->json([
            'message' => 'Profile updated successfully',
            'data' => ['wallet' => $wallet],
        ]);
    }
}
