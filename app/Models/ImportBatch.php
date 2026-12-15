<?php

namespace App\Models;

use App\Enums\ImportBatchStatus;
use App\Enums\ImportEntityType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    protected $fillable = [
        'user_id',
        'entity_type',
        'status',
        'original_filename',
        'stored_path',
        'selected_sheet',
        'column_mapping',
        'duplicate_strategy',
        'total_rows',
        'valid_rows',
        'imported_rows',
        'skipped_rows',
        'failed_rows',
        'summary',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'entity_type' => ImportEntityType::class,
            'status' => ImportBatchStatus::class,
            'column_mapping' => 'array',
            'summary' => 'array',
            'total_rows' => 'integer',
            'valid_rows' => 'integer',
            'imported_rows' => 'integer',
            'skipped_rows' => 'integer',
            'failed_rows' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function errors(): HasMany
    {
        return $this->hasMany(ImportError::class)->orderBy('row_number')->orderBy('id');
    }
}
