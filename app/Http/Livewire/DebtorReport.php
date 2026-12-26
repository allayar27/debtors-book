<?php

namespace App\Http\Livewire;

use App\Models\Debtor;
use Livewire\Component;
use Livewire\WithPagination;

class DebtorReport extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';
    public string $search = '';
    public string $from = '';
    public string $to = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $dates = validator(['from' => $this->from, 'to' => $this->to], [
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($this->from ? '|after_or_equal:from' : ''),
        ]);
        if ($dates->fails()) {
            return view('livewire.reports.debtor-report', ['totals' => null]);
        }

        $cards = Debtor::ledger(auth()->id(), $this->from, $this->to);
        return view('livewire.reports.debtor-report', [
            'totals' => Debtor::totals($cards),
            'debtors' => $cards->when(trim($this->search), fn ($q, $name) => $q->where('name', 'like', '%'.$name.'%'))
                ->orderBy('name')->orderBy('id')->paginate(10),
        ]);
    }
}
