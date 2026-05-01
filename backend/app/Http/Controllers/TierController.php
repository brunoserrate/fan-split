<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TierController extends Controller
{
    public function index(string $collectiveId): JsonResponse
    {
        return response()->json([
            'message' => 'Tiers retrieved successfully',
            'data' => [],
        ]);
    }

    public function store(Request $request, string $collectiveId): JsonResponse
    {
        return response()->json([
            'message' => 'Tier created successfully',
            'data' => null,
        ], 201);
    }
}
