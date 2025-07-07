<?php

namespace App\Models\User;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentAgreement extends Model
{
    use HasFactory;

    protected $casts = [
        'gateway_response'  => 'object',
        'bsb'               => 'string',
        'account_number'    => 'string'
    ];
}
