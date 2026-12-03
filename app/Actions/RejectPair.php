<?php

namespace App\Actions;

use App\Exceptions\PairStateException;
use App\Models\DuplicatePair;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Marks a proposal as "not the same lead". Rejected pairs are never proposed again. */
class RejectPair
{
    public function handle(DuplicatePair $pair, ?User $user, ?string $note = null): DuplicatePair
    {
        return DB::transaction(function () use ($pair, $user, $note) {
            $pair = DuplicatePair::query()->lockForUpdate()->findOrFail($pair->id);

            if ($pair->status === DuplicatePair::REJECTED) {
                return $pair;
            }
            if ($pair->status === DuplicatePair::CONFIRMED) {
                throw new PairStateException('This pair was already merged and cannot be rejected.');
            }

            $pair->update([
                'status' => DuplicatePair::REJECTED,
                'decided_by' => $user?->id,
                'decided_at' => now(),
                'note' => $note !== null && trim($note) !== '' ? trim($note) : null,
            ]);

            return $pair;
        });
    }
}
