<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Olt extends Model
{
    use HasFactory;

    protected $fillable = [
        'area_id',
        'pop_id',
        'name',
        'code',
        'brand',
        'model',
        'ip_address',
        'address',
        'latitude',
        'longitude',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_active' => 'boolean',
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function pop(): BelongsTo
    {
        return $this->belongsTo(Pop::class);
    }

    public function pons(): HasMany
    {
        return $this->hasMany(Pon::class);
    }

    public function odps(): HasManyThrough
    {
        return $this->hasManyThrough(Odp::class, Pon::class);
    }
}
