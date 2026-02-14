<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoyaltyAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'points',
        'level',
        'total_points_earned',
        'total_points_redeemed',
    ];

    protected $casts = [
        'points' => 'integer',
        'level' => 'string',
        'total_points_earned' => 'integer',
        'total_points_redeemed' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }
}