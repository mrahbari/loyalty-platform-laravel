<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Voucher;
use App\Models\User;

class VoucherApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_voucher(): void
    {
        $user = User::factory()->create();

        $response = $this->postJson('/api/vouchers', [
            'code' => 'TEST123',
            'user_id' => $user->id,
            'points' => 100,
            'expires_at' => now()->addDays(30)->toISOString(),
        ]);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'id',
                     'code',
                     'user_id',
                     'points',
                     'status',
                     'expires_at',
                     'created_at',
                     'updated_at'
                 ]);

        $this->assertDatabaseHas('vouchers', [
            'code' => 'TEST123',
            'user_id' => $user->id,
            'points' => 100,
        ]);
    }

    public function test_can_redeem_voucher(): void
    {
        $user = User::factory()->create();
        $voucher = Voucher::factory()->create([
            'user_id' => $user->id,
            'status' => 'active',
            'expires_at' => now()->addDays(30),
        ]);

        $response = $this->postJson("/api/vouchers/{$voucher->id}/redeem");

        $response->assertStatus(200)
                 ->assertJson([
                     'message' => 'Voucher redeemed successfully'
                 ]);

        $this->assertDatabaseHas('vouchers', [
            'id' => $voucher->id,
            'status' => 'redeemed',
        ]);
    }

    public function test_cannot_redeem_expired_voucher(): void
    {
        $user = User::factory()->create();
        $voucher = Voucher::factory()->create([
            'user_id' => $user->id,
            'status' => 'active',
            'expires_at' => now()->subDay(), // Already expired
        ]);

        $response = $this->postJson("/api/vouchers/{$voucher->id}/redeem");

        $response->assertStatus(400);
    }

    public function test_cannot_redeem_already_redeemed_voucher(): void
    {
        $user = User::factory()->create();
        $voucher = Voucher::factory()->create([
            'user_id' => $user->id,
            'status' => 'redeemed',
            'expires_at' => now()->addDays(30),
        ]);

        $response = $this->postJson("/api/vouchers/{$voucher->id}/redeem");

        $response->assertStatus(400);
    }

    public function test_can_expire_voucher(): void
    {
        $user = User::factory()->create();
        $voucher = Voucher::factory()->create([
            'user_id' => $user->id,
            'status' => 'active',
            'expires_at' => now()->addDays(30),
        ]);

        $response = $this->postJson("/api/vouchers/{$voucher->id}/expire");

        $response->assertStatus(200)
                 ->assertJson([
                     'message' => 'Voucher expired successfully'
                 ]);

        $this->assertDatabaseHas('vouchers', [
            'id' => $voucher->id,
            'status' => 'expired',
        ]);
    }
}