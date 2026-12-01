<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pon extends Model
{
    use HasFactory;

    protected $fillable = [
        'olt_id',
        'pon_number',
        'label',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'pon_number' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function olt(): BelongsTo
    {
        return $this->belongsTo(Olt::class);
    }

    public function odps(): HasMany
    {
        return $this->hasMany(Odp::class);
    }
}
