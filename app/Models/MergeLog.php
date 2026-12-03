<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MergeLog extends Model
{
    protected $fillable = [
        'pair_id', 'survivor_id', 'loser_id', 'user_id', 'score',
        'signals', 'loser_snapshot', 'folded',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'float',
            'signals' => 'array',
            'loser_snapshot' => 'array',
            'folded' => 'array',
        ];
    }

    public function survivor(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'survivor_id');
    }

    public function loser(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'loser_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
