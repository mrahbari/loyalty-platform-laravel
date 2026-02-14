<?php

namespace App\Events;

use App\Models\Voucher;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class VoucherCreated
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $voucher;

    public function __construct(Voucher $voucher)
    {
        $this->voucher = $voucher;
    }

    public function broadcastOn()
    {
        return [];
    }
}

class VoucherRedeemed
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $voucher;

    public function __construct(Voucher $voucher)
    {
        $this->voucher = $voucher;
    }

    public function broadcastOn()
    {
        return [];
    }
}

class VoucherExpired
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $voucher;

    public function __construct(Voucher $voucher)
    {
        $this->voucher = $voucher;
    }

    public function broadcastOn()
    {
        return [];
    }
}