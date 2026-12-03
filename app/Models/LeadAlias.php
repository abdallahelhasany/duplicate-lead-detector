<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadAlias extends Model
{
    protected $fillable = ['lead_id', 'kind', 'value', 'from_lead_id'];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function fromLead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'from_lead_id');
    }
}
