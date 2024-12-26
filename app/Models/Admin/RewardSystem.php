<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RewardSystem extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'reward_rate'       => 'double',
        'min_limit'         => 'double',
        'redeem_link'       => 'string'
    ];

}
