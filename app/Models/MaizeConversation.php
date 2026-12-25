<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaizeConversation extends Model
{
    protected $fillable = [
        'uuid',
        'title',
    ];

    public function messages(): HasMany
    {
        return $this->hasMany(MaizeMessage::class, 'conversation_id');
    }
}
