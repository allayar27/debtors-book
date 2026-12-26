<?php

namespace App\Observers;

use App\Models\Debtor;
use App\Notifications\debtor\DebtorNotification;
use App\Notifications\debtor\DeleteDebtorNotification;

class DebtorObserver
{

    public function created(Debtor $debtor)
    {

        $debtor->user->notify(new DebtorNotification($debtor));
    }



    public function deleting(Debtor $debtor)
    {
        abort_if($debtor->transactions()->exists(), 409);
    }


    public function deleted(Debtor $debtor)
    {
        $debtor->user->notify(new DeleteDebtorNotification($debtor));
    }


}
