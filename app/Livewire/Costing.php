<?php

namespace App\Livewire;

use App\Models\CostScenario;
use App\Services\CostingService;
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

        $this->validate(CostingService::scenarioRules(), attributes: CostingService::scenarioAttributes());
        $costing->saveScenario($this->inputs, $this->stress, $this->name, auth()->user());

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
