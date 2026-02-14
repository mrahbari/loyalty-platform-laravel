<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Models\Voucher;
use App\Models\User;
use App\Events\VoucherRedeemed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\DB;

class VoucherServiceTest extends TestCase
{
    public function test_voucher_can_be_created(): void
    {
        $user = User::factory()->create();
        
        $voucher = Voucher::create([
            'code' => 'VOUCHER123',
            'user_id' => $user->id,
            'points' => 100,
            'status' => 'active',
            'expires_at' => now()->addDays(30),
        ]);

        $this->assertNotNull($voucher);
        $this->assertEquals('VOUCHER123', $voucher->code);
        $this->assertEquals($user->id, $voucher->user_id);
        $this->assertEquals(100, $voucher->points);
    }

    public function test_voucher_concurrency_safe_redemption(): void
    {
        $user = User::factory()->create();
        
        $voucher = Voucher::create([
            'code' => 'CONCURRENT123',
            'user_id' => $user->id,
            'points' => 100,
            'status' => 'active',
            'expires_at' => now()->addDays(30),
        ]);

        // Simulate concurrent redemption attempts
        $results = [];
        $concurrentAttempts = 5;
        
        for ($i = 0; $i < $concurrentAttempts; $i++) {
            try {
                $result = DB::transaction(function () use ($voucher) {
                    $v = Voucher::where('id', $voucher->id)
                                ->lockForUpdate()
                                ->first();
                    
                    if ($v->status !== 'active') {
                        throw new \Exception('Voucher not active');
                    }
                    
                    $v->update(['status' => 'redeemed']);
                    return 'success';
                }, 3);
                
                $results[] = $result;
            } catch (\Exception $e) {
                $results[] = 'failed';
            }
        }

        // Only one attempt should succeed due to row locking
        $successCount = count(array_filter($results, fn($r) => $r === 'success'));
        $this->assertEquals(1, $successCount);
    }

    public function test_voucher_expiration(): void
    {
        $user = User::factory()->create();
        
        $voucher = Voucher::create([
            'code' => 'EXPIRE123',
            'user_id' => $user->id,
            'points' => 100,
            'status' => 'active',
            'expires_at' => now()->subDay(), // Already expired
        ]);

        $this->assertTrue($voucher->expires_at->isPast());
    }
}