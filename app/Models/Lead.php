<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lead extends Model
{
    public const ACTIVE = 'active';

    public const MERGED = 'merged';

    protected $fillable = [
        'source', 'name', 'company', 'email', 'phone',
        'phone_key', 'email_key', 'email_domain', 'company_key',
        'status', 'merged_into_id', 'merged_at', 'scan_run_id',
    ];

    protected function casts(): array
    {
        return ['merged_at' => 'datetime'];
    }

    public function aliases(): HasMany
    {
        return $this->hasMany(LeadAlias::class);
    }

    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(self::class, 'merged_into_id');
    }

    public function absorbed(): HasMany
    {
        return $this->hasMany(self::class, 'merged_into_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::ACTIVE);
    }

    public function isMerged(): bool
    {
        return $this->status === self::MERGED;
    }

    public function label(): string
    {
        return $this->name ?: ($this->company ?: ($this->email ?: ($this->phone ?: 'Lead #'.$this->id)));
    }

    /** Number of filled-in contact fields, used to suggest a survivor. */
    public function completeness(): int
    {
        return count(array_filter([$this->name, $this->company, $this->email, $this->phone]));
    }
}
