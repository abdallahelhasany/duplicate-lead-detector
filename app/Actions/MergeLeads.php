<?php

namespace App\Actions;

use App\Exceptions\PairStateException;
use App\Models\DuplicatePair;
use App\Models\Lead;
use App\Models\MergeLog;
use App\Models\User;
use App\Services\DuplicateDetector;
use App\Services\LeadRegistrar;
use Illuminate\Support\Facades\DB;

/**
 * Confirms a duplicate pair: one lead survives, the other is folded into it
 * and stays visible as merged. Runs in a transaction and is idempotent, so a
 * double click or a retried request returns the same audit entry.
 */
class MergeLeads
{
    private const FIELDS = ['name', 'company', 'email', 'phone'];

    public function __construct(
        private readonly LeadRegistrar $registrar,
        private readonly DuplicateDetector $detector,
    ) {}

    public function handle(DuplicatePair $pair, int $survivorId, ?User $user): MergeLog
    {
        if (! in_array($survivorId, [$pair->lead_a_id, $pair->lead_b_id], true)) {
            throw new PairStateException('The survivor must be one of the two leads in the pair.');
        }
        $loserId = $survivorId === $pair->lead_a_id ? $pair->lead_b_id : $pair->lead_a_id;

        return DB::transaction(function () use ($pair, $survivorId, $loserId, $user) {
            $pair = DuplicatePair::query()->lockForUpdate()->findOrFail($pair->id);
            /** @var Lead $survivor */
            $survivor = Lead::query()->lockForUpdate()->findOrFail($survivorId);
            /** @var Lead $loser */
            $loser = Lead::query()->lockForUpdate()->findOrFail($loserId);

            if ($loser->isMerged() && $loser->merged_into_id === $survivor->id) {
                $existing = MergeLog::query()->where('loser_id', $loser->id)->first();
                if ($existing !== null) {
                    return $existing;
                }
            }

            if ($pair->status === DuplicatePair::REJECTED) {
                throw new PairStateException('This pair was rejected and cannot be merged.');
            }
            if ($survivor->isMerged() || $loser->isMerged()) {
                throw new PairStateException('One of these leads has already been merged into another lead.');
            }

            $snapshot = $loser->only([
                'id', 'source', 'name', 'company', 'email', 'phone',
                'phone_key', 'email_key', 'email_domain', 'company_key',
            ]);
            $snapshot['aliases'] = $loser->aliases()->get(['kind', 'value'])->toArray();

            $folded = $this->fold($survivor, $loser);

            $loser->update([
                'status' => Lead::MERGED,
                'merged_into_id' => $survivor->id,
                'merged_at' => now(),
            ]);

            $log = MergeLog::create([
                'pair_id' => $pair->id,
                'survivor_id' => $survivor->id,
                'loser_id' => $loser->id,
                'user_id' => $user?->id,
                'score' => $pair->score,
                'signals' => $pair->reasons,
                'loser_snapshot' => $snapshot,
                'folded' => $folded,
            ]);

            $pair->update([
                'status' => DuplicatePair::CONFIRMED,
                'decided_by' => $user?->id,
                'decided_at' => now(),
            ]);

            $this->rewirePairs($pair, $survivor, $loser);
            $this->detector->detect([$survivor->id]);

            return $log;
        });
    }

    /** @return array{filled: array<string, string>, aliases: list<array{kind: string, value: string}>} */
    private function fold(Lead $survivor, Lead $loser): array
    {
        $filled = [];
        $aliases = [];

        foreach (self::FIELDS as $field) {
            $incoming = $loser->{$field};
            if ($incoming === null || $incoming === '') {
                continue;
            }

            if ($survivor->{$field} === null || $survivor->{$field} === '') {
                $survivor->{$field} = $incoming;
                $filled[$field] = $incoming;
            } elseif (! $this->sameValue($field, $survivor, $loser) && $this->addAlias($survivor, $field, $incoming, $loser)) {
                $aliases[] = ['kind' => $field, 'value' => $incoming];
            }
        }

        foreach ($loser->aliases()->get() as $alias) {
            if ($this->addAlias($survivor, $alias->kind, $alias->value, $loser)) {
                $aliases[] = ['kind' => $alias->kind, 'value' => $alias->value];
            }
        }

        $survivor->save();
        $this->registrar->refreshKeys($survivor);

        return ['filled' => $filled, 'aliases' => $aliases];
    }

    private function sameValue(string $field, Lead $survivor, Lead $loser): bool
    {
        return match ($field) {
            'phone' => $survivor->phone_key !== null && $survivor->phone_key === $loser->phone_key,
            'email' => $survivor->email_key !== null && $survivor->email_key === $loser->email_key,
            'company' => $survivor->company_key !== null && $survivor->company_key === $loser->company_key,
            default => mb_strtolower(trim((string) $survivor->name)) === mb_strtolower(trim((string) $loser->name)),
        };
    }

    private function addAlias(Lead $survivor, string $kind, string $value, Lead $from): bool
    {
        if ($survivor->{$kind} === $value) {
            return false;
        }

        $alias = $survivor->aliases()->firstOrCreate(
            ['kind' => $kind, 'value' => $value],
            ['from_lead_id' => $from->id],
        );

        return $alias->wasRecentlyCreated;
    }

    /**
     * Open proposals that involved the loser are dropped (the survivor is
     * re-scanned afterwards), and a rejection of the loser against another
     * lead carries over to the survivor so it is not proposed again.
     */
    private function rewirePairs(DuplicatePair $merged, Lead $survivor, Lead $loser): void
    {
        $others = DuplicatePair::query()
            ->where('id', '!=', $merged->id)
            ->where(fn ($q) => $q->where('lead_a_id', $loser->id)->orWhere('lead_b_id', $loser->id))
            ->get();

        foreach ($others as $pair) {
            $otherId = $pair->lead_a_id === $loser->id ? $pair->lead_b_id : $pair->lead_a_id;

            if ($pair->status === DuplicatePair::REJECTED && $otherId !== $survivor->id) {
                [$a, $b] = DuplicatePair::ordered($survivor->id, $otherId);
                DuplicatePair::query()->firstOrCreate(
                    ['lead_a_id' => $a, 'lead_b_id' => $b],
                    [
                        'score' => $pair->score,
                        'reasons' => $pair->reasons,
                        'status' => DuplicatePair::REJECTED,
                        'decided_by' => $pair->decided_by,
                        'decided_at' => $pair->decided_at,
                        'note' => 'Carried over from a rejection of lead #'.$loser->id.' before it was merged.',
                    ],
                );
            }

            if ($pair->status === DuplicatePair::PENDING) {
                $pair->delete();
            }
        }
    }
}
