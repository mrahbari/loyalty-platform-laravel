<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Models\User;
use App\Events\UserCreated;
use App\Listeners\CreateUserLoyaltyAccount;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

class UserServiceTest extends TestCase
{
    public function test_user_can_be_created(): void
    {
        $userData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
        ];

        $user = User::create([
            'name' => $userData['name'],
            'email' => $userData['email'],
            'password' => bcrypt($userData['password']),
        ]);

        $this->assertNotNull($user);
        $this->assertEquals($userData['name'], $user->name);
        $this->assertEquals($userData['email'], $user->email);
    }

    public function test_user_creation_fires_event(): void
    {
        Event::fake();

        $user = User::factory()->create();

        Event::assertDispatched(UserCreated::class, function ($event) use ($user) {
            return $event->user->id === $user->id;
        });
    }

    public function test_user_status_can_be_retrieved(): void
    {
        $user = User::factory()->create(['status' => 'active']);

        $this->assertEquals('active', $user->status);
    }
}