<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WifiSession extends Model
{
    protected $fillable = [
        'username',
        'phone',
        'mac_address',
        'ip_address',
        'ap_name',
        'campaign',
        'started_at',
        'expired_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'expired_at' => 'datetime',
    ];
}
