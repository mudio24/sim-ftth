<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OdpNote extends Model
{
    protected $fillable = [
        'odp_id',
        'user_id',
        'body',
    ];

    public function odp(): BelongsTo
    {
        return $this->belongsTo(Odp::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
