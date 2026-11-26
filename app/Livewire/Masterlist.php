<?php

namespace App\Livewire;

use App\Models\Actor;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Masterlist extends Component
{
    use WithPagination;

    #[Url]
    public string $type = '';

    #[Url]
    public string $province = '';

    #[Url]
    public string $stage = '';

    #[Url]
    public string $search = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $filters = ['type' => $this->type, 'province' => $this->province, 'evidence_stage' => $this->stage, 'search' => $this->search];

        return view('livewire.masterlist', [
            'actors' => Actor::filtered($filters)->with('activeVerification')
                ->orderByRaw('field(type, ?, ?, ?)', Actor::TYPES)->orderBy('record_id')->paginate(15),
            'total' => Actor::count(),
            'exportUrl' => route('masterlist.export', array_filter($filters)),
        ]);
    }
}
