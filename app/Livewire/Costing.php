<?php

namespace App\Livewire;

use App\Models\CostScenario;
use App\Services\CostingService;
use App\Support\Audit;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\View\View;
use Livewire\Component;

class Costing extends Component
{
    use AuthorizesRequests;

    public array $inputs = CostingService::DEFAULTS;

    public bool $stress = false;

    public string $name = '';

    public function resetDefaults(): void
    {
        $this->inputs = CostingService::DEFAULTS;
        $this->stress = false;
        $this->resetValidation();
    }

    public function load(int $id): void
    {
        $scenario = CostScenario::findOrFail($id);
        $this->inputs = $scenario->inputValues();
        $this->stress = $scenario->stress;
        $this->resetValidation();
    }

    public function save(CostingService $costing): void
    {
        $this->authorize('scenarios.save');

        $keys = array_keys(CostingService::DEFAULTS);
        $this->validate([
            'name' => ['required', 'string', 'max:100'],
            ...array_combine(array_map(fn ($k) => "inputs.{$k}", $keys), array_fill(0, count($keys), ['required', 'numeric', 'between:0,999999999'])),
            'inputs.loss_pct' => ['required', 'numeric', 'between:0,80'],
        ], attributes: collect(CostingService::LABELS)->mapWithKeys(fn ($label, $k) => ["inputs.{$k}" => $label])->all());

        $scenario = CostScenario::create([
            ...array_intersect_key($this->inputs, CostingService::DEFAULTS),
            'origin' => 'app', 'name' => $this->name, 'stress' => $this->stress,
            'office_id' => auth()->user()->office_id, 'created_by' => auth()->id(),
        ]);

        $result = $costing->calculate($scenario->inputValues(), $this->stress);
        Audit::log('scenario', sprintf('Saved costing scenario "%s" (break-even ₱%s/kg, net ₱%s)', $this->name, number_format($result['break_even'], 2), number_format($result['net_income'])), $scenario);

        $this->name = '';
        session()->flash('scenario', 'Scenario saved.');
    }

    public function render(CostingService $costing): View
    {
        return view('livewire.costing', [
            'result' => $costing->calculate($this->inputs, $this->stress),
            'scenarios' => CostScenario::with('office')->orderBy('origin', 'desc')->latest('id')->limit(30)->get(),
        ]);
    }
}
