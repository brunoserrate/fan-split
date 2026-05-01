<?php

namespace Database\Seeders;

use App\Models\Collective;
use App\Models\CollectiveMember;
use App\Models\CreatorProfile;
use App\Models\FanProfile;
use App\Models\Subscription;
use App\Models\SubscriptionTier;
use App\Models\User;
use Illuminate\Database\Seeder;

class FanSplitSeeder extends Seeder
{
    public function run(): void
    {
        $creator1 = User::factory()->create([
            'name' => 'Alice Creator',
            'email' => 'alice@fansplit.test',
            'role' => 'creator',
            'auth_type' => 'google',
            'google_id' => 'google-alice-123',
        ]);
        CreatorProfile::create([
            'user_id' => $creator1->id,
            'display_name' => 'Alice',
            'wallet_address' => 'ALiCeWALLeT11111111111111111111111111111111',
            'bio' => 'Music producer and digital artist',
        ]);

        $creator2 = User::factory()->create([
            'name' => 'Bob Creator',
            'email' => 'bob@fansplit.test',
            'role' => 'creator',
            'auth_type' => 'google',
            'google_id' => 'google-bob-456',
        ]);
        CreatorProfile::create([
            'user_id' => $creator2->id,
            'display_name' => 'Bob',
            'wallet_address' => 'BoBWaLLeT22222222222222222222222222222222',
            'bio' => 'Illustrator and concept artist',
        ]);

        $fan1 = User::create([
            'name' => 'Carol Fan',
            'email' => null,
            'password' => null,
            'role' => 'fan',
            'auth_type' => 'wallet',
            'wallet_address' => 'CaRoLFaN33333333333333333333333333333333',
        ]);
        FanProfile::create([
            'user_id' => $fan1->id,
            'wallet_address' => 'CaRoLFaN33333333333333333333333333333333',
            'display_name' => 'Carol',
        ]);

        $fan2 = User::create([
            'name' => 'Dave Fan',
            'email' => null,
            'password' => null,
            'role' => 'fan',
            'auth_type' => 'wallet',
            'wallet_address' => 'DaVeFaN44444444444444444444444444444444',
        ]);
        FanProfile::create([
            'user_id' => $fan2->id,
            'wallet_address' => 'DaVeFaN44444444444444444444444444444444',
            'display_name' => 'Dave',
        ]);

        $collective1 = Collective::create([
            'creator_id' => $creator1->id,
            'name' => 'Alice Music Collective',
            'description' => 'Exclusive content from Alice',
            'sc_address' => 'SoM1CoLLECtiVe1111111111111111111111111111',
        ]);

        CollectiveMember::create([
            'collective_id' => $collective1->id,
            'wallet_address' => 'ALiCeWALLeT11111111111111111111111111111111',
            'split_basis_points' => 5000,
        ]);
        CollectiveMember::create([
            'collective_id' => $collective1->id,
            'wallet_address' => 'BoBWaLLeT22222222222222222222222222222222',
            'split_basis_points' => 5000,
        ]);

        $tier1 = SubscriptionTier::create([
            'collective_id' => $collective1->id,
            'name' => 'Supporter',
            'price_usdc' => 500,
        ]);
        $tier2 = SubscriptionTier::create([
            'collective_id' => $collective1->id,
            'name' => 'Super Fan',
            'price_usdc' => 1500,
        ]);

        Subscription::create([
            'fan_id' => $fan1->id,
            'tier_id' => $tier1->id,
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addMonth(),
        ]);

        Subscription::create([
            'fan_id' => $fan2->id,
            'tier_id' => $tier2->id,
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addMonth(),
        ]);
    }
}
