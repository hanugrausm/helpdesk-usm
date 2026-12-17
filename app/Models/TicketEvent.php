<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketEvent extends Model
{
    protected $fillable = ['user_id', 'label', 'message'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
