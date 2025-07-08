<?php

namespace App\Models\User;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentAgreement extends Model
{
    use HasFactory;
    protected $fillable = ['gateway_response','bsb','account_number','account_number','created_at','updated_at'];
    protected $casts = [
        'gateway_response'  => 'object',
        'bsb'               => 'string',
        'account_number'    => 'string'
    ];
}
