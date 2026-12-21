<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AreaVillage extends Model
{
    use HasFactory;

    protected $fillable = [
        'area_id',
        'name',
        'district',
        'regency',
        'postal_code',
        'is_covered',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_covered' => 'boolean',
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function odcs(): HasMany
    {
        return $this->hasMany(Odc::class);
    }

    public function odps(): HasMany
    {
        return $this->hasMany(Odp::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }
}
