<?php

namespace Tests\Feature;

use App\Models\Collective;
use App\Models\Subscription;
use App\Models\SubscriptionTier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubscriptionControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $fan;

    private User $creator;

    private Collective $collective;

    private SubscriptionTier $tier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->creator = User::factory()->create([
            'role' => 'creator',
            'wallet_address' => 'CreatorWallet123',
        ]);

        $this->fan = User::factory()->create([
            'role' => 'fan',
            'wallet_address' => 'FanWallet456',
        ]);

        $this->collective = Collective::create([
            'creator_id' => $this->creator->id,
            'name' => 'Test Collective',
        ]);

        $this->tier = SubscriptionTier::create([
            'collective_id' => $this->collective->id,
            'name' => 'Gold',
            'price_usdc' => 10_000000,
        ]);
    }

    public function test_list_fan_subscriptions_empty(): void
    {
        $response = $this->actingAs($this->fan)
            ->getJson('/api/subscriptions');

        $response->assertStatus(200)
            ->assertJsonCount(0, 'data');
    }

    public function test_list_fan_subscriptions_only_active(): void
    {
        Subscription::create([
            'fan_id' => $this->fan->id,
            'tier_id' => $this->tier->id,
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        Subscription::create([
            'fan_id' => $this->fan->id,
            'tier_id' => $this->tier->id,
            'status' => 'expired',
            'started_at' => now()->subDays(60),
            'expires_at' => now()->subDays(30),
        ]);

        $response = $this->actingAs($this->fan)
            ->getJson('/api/subscriptions');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_record_subscription(): void
    {
        $response = $this->actingAs($this->fan)
            ->postJson('/api/subscriptions', [
                'tier_id' => $this->tier->id,
                'sc_subscription_id' => 'sc_sub_123',
                'nft_mint_address' => 'mint_addr_456',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.fan_id', $this->fan->id)
            ->assertJsonPath('data.tier_id', $this->tier->id);

        $this->assertDatabaseHas('subscriptions', [
            'fan_id' => $this->fan->id,
            'tier_id' => $this->tier->id,
            'status' => 'active',
            'sc_subscription_id' => 'sc_sub_123',
            'nft_mint_address' => 'mint_addr_456',
        ]);
    }

    public function test_subscription_expires_at_is_30_days(): void
    {
        $response = $this->actingAs($this->fan)
            ->postJson('/api/subscriptions', [
                'tier_id' => $this->tier->id,
            ]);

        $expiresAt = $response->json('data.expires_at');

        $this->assertNotNull($expiresAt);

        $diff = abs(now()->parse($expiresAt)->timestamp - now()->addDays(30)->timestamp);
        $this->assertLessThan(5, $diff, 'expires_at should be approximately 30 days from now');
    }

    public function test_cannot_subscribe_twice_to_same_tier(): void
    {
        Subscription::create([
            'fan_id' => $this->fan->id,
            'tier_id' => $this->tier->id,
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        $response = $this->actingAs($this->fan)
            ->postJson('/api/subscriptions', [
                'tier_id' => $this->tier->id,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Already subscribed to this tier');
    }

    public function test_cannot_subscribe_to_two_tiers_in_same_collective(): void
    {
        $tier2 = SubscriptionTier::create([
            'collective_id' => $this->collective->id,
            'name' => 'Platinum',
            'price_usdc' => 20_000000,
        ]);

        Subscription::create([
            'fan_id' => $this->fan->id,
            'tier_id' => $this->tier->id,
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        $response = $this->actingAs($this->fan)
            ->postJson('/api/subscriptions', [
                'tier_id' => $tier2->id,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Already subscribed to a tier in this collective');
    }

    public function test_record_subscription_requires_tier_id(): void
    {
        $response = $this->actingAs($this->fan)
            ->postJson('/api/subscriptions', []);

        $response->assertStatus(422);
    }

    public function test_record_subscription_validates_tier_exists(): void
    {
        $response = $this->actingAs($this->fan)
            ->postJson('/api/subscriptions', [
                'tier_id' => 99999,
            ]);

        $response->assertStatus(422);
    }

    public function test_verify_active_subscription(): void
    {
        $sub = Subscription::create([
            'fan_id' => $this->fan->id,
            'tier_id' => $this->tier->id,
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        $response = $this->actingAs($this->fan)
            ->getJson("/api/subscriptions/{$sub->id}/verify");

        $response->assertStatus(200)
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.subscription.id', $sub->id);
    }

    public function test_verify_expired_subscription(): void
    {
        $sub = Subscription::create([
            'fan_id' => $this->fan->id,
            'tier_id' => $this->tier->id,
            'status' => 'active',
            'started_at' => now()->subDays(60),
            'expires_at' => now()->subDays(30),
        ]);

        $response = $this->actingAs($this->fan)
            ->getJson("/api/subscriptions/{$sub->id}/verify");

        $response->assertStatus(200)
            ->assertJsonPath('data.is_active', false);
    }

    public function test_fan_only_sees_own_subscriptions(): void
    {
        $otherFan = User::factory()->create([
            'role' => 'fan',
            'wallet_address' => 'OtherFanWallet',
        ]);

        Subscription::create([
            'fan_id' => $this->fan->id,
            'tier_id' => $this->tier->id,
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        Subscription::create([
            'fan_id' => $otherFan->id,
            'tier_id' => $this->tier->id,
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        $response = $this->actingAs($this->fan)
            ->getJson('/api/subscriptions');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.fan_id', $this->fan->id);
    }
}
