<?php

namespace App\Http\Controllers;

use App\Models\FanProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function generateNonce(Request $request): JsonResponse
    {
        $request->validate([
            'wallet_address' => 'required|string',
        ]);

        $walletAddress = $request->input('wallet_address');

        $user = User::where('wallet_address', $walletAddress)->first();

        if (! $user) {
            $user = User::create([
                'wallet_address' => $walletAddress,
                'role' => 'fan',
                'auth_type' => 'wallet',
                'nonce' => Str::random(32),
            ]);

            FanProfile::create([
                'user_id' => $user->id,
                'wallet_address' => $walletAddress,
            ]);
        } else {
            $user->update(['nonce' => Str::random(32)]);
        }

        return response()->json([
            'message' => 'Nonce generated',
            'data' => [
                'nonce' => $user->nonce,
                'wallet_address' => $walletAddress,
            ],
        ]);
    }

    public function verifySignature(Request $request): JsonResponse
    {
        $request->validate([
            'wallet_address' => 'required|string',
            'signature' => 'required|string',
        ]);

        $walletAddress = $request->input('wallet_address');
        $signature = $request->input('signature');

        $user = User::where('wallet_address', $walletAddress)->first();

        if (! $user || ! $user->nonce) {
            return response()->json([
                'message' => 'No nonce found. Request a new nonce first.',
            ], 400);
        }

        $message = $this->buildSiwsMessage($user->nonce, $walletAddress);
        $isValid = $this->verifyEd25519Signature(
            $message,
            $signature,
            $walletAddress
        );

        if (! $isValid) {
            return response()->json([
                'message' => 'Invalid signature',
            ], 401);
        }

        $user->update(['nonce' => null]);

        $token = $user->createToken('fan-auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Authentication successful',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'role' => $user->role,
                    'wallet_address' => $user->wallet_address,
                ],
                'token' => $token,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully',
        ]);
    }

    public function me(Request $request): JsonResponse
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

    private function buildSiwsMessage(string $nonce, string $walletAddress): string
    {
        return implode("\n", [
            'FanSplit Authentication',
            '',
            'Wallet: ' . $walletAddress,
            'Nonce: ' . $nonce,
            '',
            'Sign this message to verify your wallet ownership.',
        ]);
    }

    private function verifyEd25519Signature(
        string $message,
        string $signature,
        string $walletAddress
    ): bool {
        $messageBytes = array_values(unpack('C*', $message));
        $signatureBytes = array_values(unpack('C*', base64_decode($signature)));
        $publicKeyBytes = array_values(unpack('C*', base58Decode($walletAddress)));

        if (count($publicKeyBytes) !== 32 || count($signatureBytes) !== 64) {
            return false;
        }

        $result = sodium_crypto_sign_verify_detached(
            pack('C*', ...$signatureBytes),
            pack('C*', ...$messageBytes),
            pack('C*', ...$publicKeyBytes)
        );

        return $result;
    }
}
