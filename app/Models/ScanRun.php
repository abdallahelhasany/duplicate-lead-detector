<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScanRun extends Model
{
    protected $fillable = [
        'user_id', 'source', 'rows_total', 'leads_created', 'rows_skipped', 'pairs_found', 'skipped',
    ];

    protected function casts(): array
    {
        return ['skipped' => 'array'];
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
