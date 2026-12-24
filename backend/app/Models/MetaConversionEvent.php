<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MetaConversionEvent extends Model
{
    protected $fillable = [
        'event_id',
        'event_name',
        'transaction_id',
        'payload',
        'status',
        'attempts',
        'last_error',
        'sent_at',
    ];

    protected $casts = [
        'payload' => 'encrypted:array',
        'sent_at' => 'datetime',
    ];
}
