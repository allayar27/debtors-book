<?php

namespace App\Http\Livewire;

use App\Models\Debtor;

class DebtorHistory extends TransactionHistory
{
    public function mount(?int $id = null): void
    {
        $this->cardId = Debtor::forOwner(auth()->id())->findOrFail($id)->id;
        parent::mount();
    }
}
