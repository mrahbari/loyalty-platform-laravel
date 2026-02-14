<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\LoyaltyAccount;
use App\Models\User;

class LoyaltyApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_loyalty_account(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/loyalty-accounts', [
            'user_id' => $user->id,
            'points' => 0,
        ]);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'id',
                     'user_id',
                     'points',
                     'level',
                     'total_points_earned',
                     'total_points_redeemed',
                     'created_at',
                     'updated_at'
                 ]);

        $this->assertDatabaseHas('loyalty_accounts', [
            'user_id' => $user->id,
            'points' => 0,
        ]);
    }

    public function test_can_add_points_to_account(): void
    {
        $user = User::factory()->create();
        $account = LoyaltyAccount::create([
            'user_id' => $user->id,
            'points' => 100,
        ]);

        $response = $this->postJson("/api/loyalty-accounts/{$account->id}/add-points", [
            'points' => 50,
        ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'message' => 'Points added successfully'
                 ]);

        $this->assertDatabaseHas('loyalty_accounts', [
            'id' => $account->id,
            'points' => 150,
            'total_points_earned' => 150,
        ]);
    }

    public function test_can_deduct_points_from_account(): void
    {
        $user = User::factory()->create();
        $account = LoyaltyAccount::create([
            'user_id' => $user->id,
            'points' => 100,
        ]);

        $response = $this->postJson("/api/loyalty-accounts/{$account->id}/deduct-points", [
            'points' => 30,
        ]);

        $response->assertStatus(200)
                 ->assertJson([
                     'message' => 'Points deducted successfully'
                 ]);

        $this->assertDatabaseHas('loyalty_accounts', [
            'id' => $account->id,
            'points' => 70,
            'total_points_redeemed' => 30,
        ]);
    }

    public function test_cannot_deduct_more_points_than_available(): void
    {
        $user = User::factory()->create();
        $account = LoyaltyAccount::create([
            'user_id' => $user->id,
            'points' => 50,
        ]);

        $response = $this->postJson("/api/loyalty-accounts/{$account->id}/deduct-points", [
            'points' => 100, // More than available
        ]);

        $response->assertStatus(400);
    }

    public function test_can_track_points(): void
    {
        $user = User::factory()->create();
        $account = LoyaltyAccount::create([
            'user_id' => $user->id,
            'points' => 150,
        ]);

        $response = $this->getJson("/api/loyalty-accounts/{$account->id}/track");

        $response->assertStatus(200)
                 ->assertJson([
                     'user_id' => $user->id,
                     'current_points' => 150,
                     'level' => 'silver', // 150 points should be silver level
                     'total_points_earned' => 150,
                     'total_points_redeemed' => 0,
                 ]);
    }
}