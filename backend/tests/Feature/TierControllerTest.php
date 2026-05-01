<?php

namespace Tests\Feature;

use App\Models\Collective;
use App\Models\SubscriptionTier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TierControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $creator;

    private Collective $collective;

    protected function setUp(): void
    {
        parent::setUp();

        $this->creator = User::factory()->create([
            'role' => 'creator',
            'wallet_address' => 'CreatorWallet123',
        ]);

        $this->collective = Collective::create([
            'creator_id' => $this->creator->id,
            'name' => 'Test Collective',
            'description' => 'A test collective',
        ]);
    }

    public function test_list_tiers_for_collective(): void
    {
        SubscriptionTier::create([
            'collective_id' => $this->collective->id,
            'name' => 'Basic',
            'price_usdc' => 500_000000,
        ]);

        $response = $this->actingAs($this->creator)
            ->getJson("/api/collectives/{$this->collective->id}/tiers");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Basic');
    }

    public function test_create_tier(): void
    {
        $response = $this->actingAs($this->creator)
            ->postJson("/api/collectives/{$this->collective->id}/tiers", [
                'name' => 'Gold',
                'price_usdc' => 10_000000,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Gold')
            ->assertJsonPath('data.price_usdc', 10_000000);

        $this->assertDatabaseHas('subscription_tiers', [
            'collective_id' => $this->collective->id,
            'name' => 'Gold',
        ]);
    }

    public function test_create_tier_requires_name(): void
    {
        $response = $this->actingAs($this->creator)
            ->postJson("/api/collectives/{$this->collective->id}/tiers", [
                'price_usdc' => 10_000000,
            ]);

        $response->assertStatus(422);
    }

    public function test_create_tier_requires_price(): void
    {
        $response = $this->actingAs($this->creator)
            ->postJson("/api/collectives/{$this->collective->id}/tiers", [
                'name' => 'Basic',
            ]);

        $response->assertStatus(422);
    }

    public function test_create_tier_fails_if_not_collective_owner(): void
    {
        $otherUser = User::factory()->create(['role' => 'creator']);

        $response = $this->actingAs($otherUser)
            ->postJson("/api/collectives/{$this->collective->id}/tiers", [
                'name' => 'Gold',
                'price_usdc' => 10_000000,
            ]);

        $response->assertStatus(403);
    }

    public function test_max_3_tiers_per_collective(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            SubscriptionTier::create([
                'collective_id' => $this->collective->id,
                'name' => "Tier $i",
                'price_usdc' => $i * 1_000000,
            ]);
        }

        $response = $this->actingAs($this->creator)
            ->postJson("/api/collectives/{$this->collective->id}/tiers", [
                'name' => 'Tier 4',
                'price_usdc' => 4_000000,
            ]);

        $response->assertStatus(422)
            ->assertJsonPath('message', 'Maximum of 3 tiers per collective reached');
    }

    public function test_update_tier(): void
    {
        $tier = SubscriptionTier::create([
            'collective_id' => $this->collective->id,
            'name' => 'Basic',
            'price_usdc' => 5_000000,
        ]);

        $response = $this->actingAs($this->creator)
            ->putJson("/api/collectives/{$this->collective->id}/tiers/{$tier->id}", [
                'name' => 'Premium',
                'price_usdc' => 15_000000,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Premium')
            ->assertJsonPath('data.price_usdc', 15_000000);
    }

    public function test_update_tier_partial(): void
    {
        $tier = SubscriptionTier::create([
            'collective_id' => $this->collective->id,
            'name' => 'Basic',
            'price_usdc' => 5_000000,
        ]);

        $response = $this->actingAs($this->creator)
            ->putJson("/api/collectives/{$this->collective->id}/tiers/{$tier->id}", [
                'name' => 'Updated Basic',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Updated Basic')
            ->assertJsonPath('data.price_usdc', 5_000000);
    }

    public function test_update_tier_fails_if_not_owner(): void
    {
        $tier = SubscriptionTier::create([
            'collective_id' => $this->collective->id,
            'name' => 'Basic',
            'price_usdc' => 5_000000,
        ]);

        $otherUser = User::factory()->create(['role' => 'creator']);

        $response = $this->actingAs($otherUser)
            ->putJson("/api/collectives/{$this->collective->id}/tiers/{$tier->id}", [
                'name' => 'Hacked',
            ]);

        $response->assertStatus(403);
    }

    public function test_delete_tier(): void
    {
        $tier = SubscriptionTier::create([
            'collective_id' => $this->collective->id,
            'name' => 'Basic',
            'price_usdc' => 5_000000,
        ]);

        $response = $this->actingAs($this->creator)
            ->deleteJson("/api/collectives/{$this->collective->id}/tiers/{$tier->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('subscription_tiers', ['id' => $tier->id]);
    }

    public function test_delete_tier_with_subscriptions_fails(): void
    {
        $tier = SubscriptionTier::create([
            'collective_id' => $this->collective->id,
            'name' => 'Basic',
            'price_usdc' => 5_000000,
        ]);

        $fan = User::factory()->create([
            'role' => 'fan',
            'wallet_address' => 'FanWallet1',
        ]);

        $tier->subscriptions()->create([
            'fan_id' => $fan->id,
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        $response = $this->actingAs($this->creator)
            ->deleteJson("/api/collectives/{$this->collective->id}/tiers/{$tier->id}");

        $response->assertStatus(422);
    }

    public function test_delete_tier_fails_if_not_owner(): void
    {
        $tier = SubscriptionTier::create([
            'collective_id' => $this->collective->id,
            'name' => 'Basic',
            'price_usdc' => 5_000000,
        ]);

        $otherUser = User::factory()->create(['role' => 'creator']);

        $response = $this->actingAs($otherUser)
            ->deleteJson("/api/collectives/{$this->collective->id}/tiers/{$tier->id}");

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_rejected(): void
    {
        $response = $this->getJson("/api/collectives/{$this->collective->id}/tiers");
        $response->assertStatus(401);
    }
}
