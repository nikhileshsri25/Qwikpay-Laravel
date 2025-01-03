<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReferralSettings extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $casts = [
        'load_amount' => 'double',
        'require_transactions' => 'double',
        'per_trx_min_amount' => 'double',
        'refer_bonus' => 'double',
    ];
}
