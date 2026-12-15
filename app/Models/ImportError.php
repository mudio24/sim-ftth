<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportError extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'import_batch_id',
        'row_number',
        'field_name',
        'error_type',
        'error_message',
        'row_data',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
            'row_data' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class, 'import_batch_id');
    }
}
