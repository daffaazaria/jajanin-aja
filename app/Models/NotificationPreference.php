<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    protected $fillable = [
        'user_id',
        'email_enabled',
        'browser_enabled',
        'chat_email',
        'status_email',
        'payment_email',
    ];

    protected function casts(): array
    {
        return [
            'email_enabled' => 'boolean',
            'browser_enabled' => 'boolean',
            'chat_email' => 'boolean',
            'status_email' => 'boolean',
            'payment_email' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
