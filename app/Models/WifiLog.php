<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WifiLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'mac_address',
        'action',
        'description',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];
}
