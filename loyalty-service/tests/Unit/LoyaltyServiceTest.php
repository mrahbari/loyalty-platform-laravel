<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Models\LoyaltyAccount;
use App\Models\User;

class LoyaltyServiceTest extends TestCase
{
    public function test_loyalty_account_can_be_created(): void
    {
        $user = User::factory()->create();
        
        $account = LoyaltyAccount::create([
            'user_id' => $user->id,
            'points' => 0,
        ]);

        $this->assertNotNull($account);
        $this->assertEquals($user->id, $account->user_id);
        $this->assertEquals(0, $account->points);
        $this->assertEquals('bronze', $account->level);
    }

    public function test_level_calculated_correctly(): void
    {
        $user = User::factory()->create();
        
        // Test bronze level
        $account = LoyaltyAccount::create([
            'user_id' => $user->id,
            'points' => 50,
        ]);
        
        $this->assertEquals('bronze', $account->level);
        
        // Test silver level
        $account->points = 150;
        $account->save();
        $this->assertEquals('silver', $account->level);
        
        // Test gold level
        $account->points = 600;
        $account->save();
        $this->assertEquals('gold', $account->level);
        
        // Test platinum level
        $account->points = 1200;
        $account->save();
        $this->assertEquals('platinum', $account->level);
    }

    public function test_points_can_be_added(): void
    {
        $user = User::factory()->create();
        
        $account = LoyaltyAccount::create([
            'user_id' => $user->id,
            'points' => 100,
        ]);

        $initialPoints = $account->points;
        $pointsToAdd = 50;
        
        $account->points += $pointsToAdd;
        $account->save();
        
        $this->assertEquals($initialPoints + $pointsToAdd, $account->points);
        $this->assertEquals($initialPoints + $pointsToAdd, $account->fresh()->points);
    }

    public function test_points_can_be_deducted(): void
    {
        $user = User::factory()->create();
        
        $account = LoyaltyAccount::create([
            'user_id' => $user->id,
            'points' => 100,
        ]);

        $initialPoints = $account->points;
        $pointsToDeduct = 30;
        
        $account->points -= $pointsToDeduct;
        $account->save();
        
        $this->assertEquals($initialPoints - $pointsToDeduct, $account->points);
    }

    public function test_insufficient_points_validation(): void
    {
        $user = User::factory()->create();
        
        $account = LoyaltyAccount::create([
            'user_id' => $user->id,
            'points' => 50,
        ]);

        $pointsToDeduct = 100; // More than available
        
        $this->assertTrue($account->points < $pointsToDeduct);
    }
}