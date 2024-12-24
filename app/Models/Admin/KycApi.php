<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KycApi extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    const PROVIDER_DIGITAL_ID     = "DIGITAL-ID";

    const STATUS_ACTIVE         = 1;
    const ENV_SANDBOX           = "SANDBOX";
    const ENV_PRODUCTION        = "PRODUCTION";

    protected $casts = [
        'credentials'   => 'object',
    ];

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopedDigitalId($query)
    {
        return $query->where('provider', self::PROVIDER_DIGITAL_ID);
    }
}
