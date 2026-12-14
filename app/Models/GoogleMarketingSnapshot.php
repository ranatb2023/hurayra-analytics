<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoogleMarketingSnapshot extends Model
{
    public $timestamps = false;

    protected $fillable = ['source', 'account_key', 'start_date', 'end_date', 'synced_at', 'failed', 'details'];

    protected $casts = [
        'synced_at' => 'immutable_datetime',
        'failed' => 'boolean',
        'details' => 'array',
    ];
}
