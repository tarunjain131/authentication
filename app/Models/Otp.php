<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Otp extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'identifier',
        'otp',
        'generated_at',
        'expires_at',
        'used',
    ];

    protected $casts = [
        'used' => 'boolean',
        'generated_at' => 'datetime',
        'expires_at' => 'datetime',
    ];
}
