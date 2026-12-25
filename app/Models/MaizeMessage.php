<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MaizeMessage extends Model
{
    protected $fillable = [
        'conversation_id',
        'role',
        'message',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(
            MaizeConversation::class,
            'conversation_id'
        );
    }
}
