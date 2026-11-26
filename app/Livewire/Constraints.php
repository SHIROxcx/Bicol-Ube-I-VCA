<?php

namespace App\Livewire;

use App\Models\ConstraintScore;
use App\Models\ScoringSession;
use App\Models\VcaConstraint;
use App\Services\RankingService;
use App\Support\Audit;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class Constraints extends Component
{
    use AuthorizesRequests;

    #[Url]
    public string $sort = 'sheet';

    /** Null shows the official scores from the sheet. */
    #[Url]
    public ?int $sessionId = null;

    public string $sessionName = '';

    public function createSession(): void
    {
        $this->authorize('constraints.score');
        $this->validate(['sessionName' => ['required', 'string', 'max:100']], attributes: ['sessionName' => 'session name']);

        $session = ScoringSession::create(['name' => $this->sessionName, 'office_id' => auth()->user()->office_id, 'created_by' => auth()->id()]);
        Audit::log('scoring', "Opened scoring session \"{$session->name}\"", $session);

        $this->sessionId = $session->id;
        $this->sessionName = '';
    }

    public function score(int $constraintId, string $criterion, mixed $value): void
    {
        $this->authorize('constraints.score');
        $session = ScoringSession::findOrFail($this->sessionId);
        abort_unless($this->mayScore($session), 403);

        Validator::make(['criterion' => $criterion, 'score' => $value], [
            'criterion' => ['required', 'in:'.implode(',', VcaConstraint::CRITERIA)],
            'score' => ['required', 'integer', 'between:1,5'],
        ])->validate();

        $constraint = VcaConstraint::findOrFail($constraintId);
        // A first score starts from the sheet values, so the other criteria are not blank.
        $score = ConstraintScore::firstOrNew(
            ['scoring_session_id' => $session->id, 'constraint_id' => $constraint->id],
            $constraint->only(VcaConstraint::CRITERIA),
        );
        $score->fill([$criterion => (int) $value, 'scored_by' => auth()->id()])->save();
        Audit::log('scoring', "Scored {$constraint->code} {$criterion} = {$value} in \"{$session->name}\"", $session);
    }

    public function render(RankingService $ranking): View
    {
        $session = $this->sessionId ? ScoringSession::with('scores', 'office')->find($this->sessionId) : null;
        $scores = $session?->scores->keyBy('constraint_id');

        $items = VcaConstraint::orderBy('source_row')->get()->map(function (VcaConstraint $c) use ($scores) {
            $mine = $scores?->get($c->id);

            return [
                'constraint' => $c,
                'scored' => (bool) $mine,
                ...($mine ?? $c)->only(VcaConstraint::CRITERIA),
            ];
        });

        $rows = $ranking->rank($items);

        return view('livewire.constraints', [
            'rows' => $this->sort === 'rank' ? $rows->sortBy('rank')->values() : $rows,
            'sessions' => ScoringSession::with('office')->latest('id')->get(),
            'session' => $session,
            'editable' => $session && auth()->user()->can('constraints.score') && $this->mayScore($session),
        ]);
    }

    /** The office that opened a session scores it; an admin may always. */
    private function mayScore(ScoringSession $session): bool
    {
        return $session->office_id === auth()->user()->office_id || auth()->user()->can('users.manage');
    }
}
