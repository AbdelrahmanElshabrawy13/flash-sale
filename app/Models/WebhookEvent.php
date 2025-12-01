<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebhookEvent extends Model
{
    // 1. Allow mass assignment (fixes the "Add [idempotency_key] to fillable" error)
    protected $guarded = [];

    // 2. Automatically convert the "payload" column from Array <-> JSON
    protected $casts = [
        'payload' => 'array',
    ];
}