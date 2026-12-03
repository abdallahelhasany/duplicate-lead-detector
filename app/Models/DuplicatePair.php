<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DuplicatePair extends Model
{
    public const PENDING = 'pending';

    public const CONFIRMED = 'confirmed';

    public const REJECTED = 'rejected';

    protected $fillable = [
        'lead_a_id', 'lead_b_id', 'score', 'reasons', 'status',
        'decided_by', 'decided_at', 'note',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'float',
            'reasons' => 'array',
            'decided_at' => 'datetime',
        ];
    }

    public function leadA(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_a_id');
    }

    public function leadB(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_b_id');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function mergeLog(): HasOne
    {
        return $this->hasOne(MergeLog::class, 'pair_id');
    }

    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    public function scorePercent(): int
    {
        return (int) round($this->score * 100);
    }

    /** Orders two lead ids the way the pair table stores them. */
    public static function ordered(int $x, int $y): array
    {
        return $x < $y ? [$x, $y] : [$y, $x];
    }
}
