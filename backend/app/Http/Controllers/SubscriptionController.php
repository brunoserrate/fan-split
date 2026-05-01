<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class SubscriptionController extends Controller
{
    public function index(string $wallet): JsonResponse
    {
        return response()->json([
            'message' => 'Subscriptions retrieved successfully',
            'data' => [],
        ]);
    }
}
