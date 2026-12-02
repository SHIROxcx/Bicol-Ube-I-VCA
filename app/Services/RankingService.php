<?php

namespace App\Services;

use App\Models\ConstraintScore;
use App\Models\ScoringSession;
use App\Models\User;
use App\Models\VcaConstraint;
use App\Support\Audit;
use Illuminate\Support\Collection;

class RankingService
{
    /** Name of the session that holds the scores an office enters on the main screen. */
    public const MAIN_SCREEN = 'Main screen';

    /** The office's main-screen scores by constraint ID; empty until it scores something. */
    public function mainScreenScores(User $user): Collection
    {
        $session = ScoringSession::where(['office_id' => $user->office_id, 'name' => self::MAIN_SCREEN])->first();

        return $session ? $session->scores->keyBy('constraint_id') : collect();
    }

    public function mainScreenSession(User $user): ScoringSession
    {
        return ScoringSession::firstOrCreate(['office_id' => $user->office_id, 'name' => self::MAIN_SCREEN], ['created_by' => $user->id]);
    }

    /** Saves one criterion; a first score starts from the sheet values, so the other criteria are not blank. */
    public function saveScore(ScoringSession $session, VcaConstraint $constraint, string $criterion, int $value, User $by): void
    {
        $score = ConstraintScore::firstOrNew(
            ['scoring_session_id' => $session->id, 'constraint_id' => $constraint->id],
            $constraint->only(VcaConstraint::CRITERIA),
        );
        $score->fill([$criterion => $value, 'scored_by' => $by->id])->save();
        Audit::log('scoring', "Scored {$constraint->code} {$criterion} = {$value} in \"{$session->name}\"", $session, causer: $by);
    }

    /**
     * Totals the four criteria and ranks them. Tied totals share a rank (1, 1, 1, 4).
     * Keeps the input order; each row is ['item' => ..., 'total' => int, 'rank' => int].
     */
    public function rank(iterable $items): Collection
    {
        $rows = collect($items)->values()->map(fn ($item) => [
            'item' => $item,
            'total' => array_sum(array_map(fn (string $criterion) => (int) data_get($item, $criterion), VcaConstraint::CRITERIA)),
        ]);

        return $rows->map(fn (array $row) => [...$row, 'rank' => $rows->where('total', '>', $row['total'])->count() + 1]);
    }
}
