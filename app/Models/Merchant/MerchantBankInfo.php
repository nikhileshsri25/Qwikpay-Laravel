<?php

namespace App\Models\Merchant;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MerchantBankInfo extends Model
{
    use HasFactory;

    protected $guarded = ['id'];
    protected $appends = ['editData'];
    protected $casts = [
        'bank_name'         => 'string',
        'account_name'      => 'string',
        'bsb_number'        => 'string',
        'account_number'    => 'string',
        'payid'             => 'string'

    ];

    public function getEditDataAttribute() {
        $data = [
            'bank_name'      => $this->bank_name,
            'account_name'   => $this->account_name,
            'bsb_number'     => $this->bsb_number,
            'account_number' => $this->account_number,
            'payid'          => $this->payid,
        ];

        return json_encode($data);
    }

    public function scopeAuth($query) {
        $query->where("merchant_id",auth()->user()->id);
    }
}
