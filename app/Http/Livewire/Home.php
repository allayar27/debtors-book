<?php

namespace App\Http\Livewire;

use App\Models\Debtor;
use App\Models\User;
use Livewire\Component;

class Home extends Component
{
    public function render()
    {
        $totals = Debtor::totals(Debtor::ledger(auth()->id()));
        return view('livewire.dashboard.home', [
            'totals' => $totals,
            'userCount' => auth()->user()->isAdmin() ? User::count() : null,
        ]);
    }
}
