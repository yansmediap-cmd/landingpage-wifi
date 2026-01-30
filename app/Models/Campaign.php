<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Campaign extends Model
{
    protected $fillable = [
        'name',
        'video_path',
        'duration_seconds',
        'status',
    ];

    protected $casts = [
        'duration_seconds' => 'integer',
    ];
}
