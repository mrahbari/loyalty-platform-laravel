<?php

namespace App\Events;

use App\Models\LoyaltyAccount;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PointsAdded
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $account;
    public $points;

    public function __construct(LoyaltyAccount $account, int $points)
    {
        $this->account = $account;
        $this->points = $points;
    }

    public function broadcastOn()
    {
        return [];
    }
}

class PointsDeducted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $account;
    public $points;

    public function __construct(LoyaltyAccount $account, int $points)
    {
        $this->account = $account;
        $this->points = $points;
    }

    public function broadcastOn()
    {
        return [];
    }
}