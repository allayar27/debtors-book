<?php

namespace App\Http\Livewire;

use App\Models\Debtor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component; 
use Livewire\WithPagination;

class Debtors extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';
    protected $listeners = ['deleteConfirmed' => 'delete'];
    public $search;
    #[Url]
    public string $status = '';

    public function updated($field): void
    {
        if (in_array($field, ['status', 'search', 'perPage', 'orderBy'], true)) {
            $this->resetPage();
            $this->reset(['selectPageRows', 'selectedRows']);
        }
    }
    public $debtor;
    public $debtor_id, $name, $phone, $reserve_phone;
    public $selectedRows = [];
    public $selectPageRows = false;
    public $orderBy = 'ASC';
    public $perPage = 5;


    public function resetInput()
    {
        $this->name = '';
        $this->phone = '';
        $this->reserve_phone = '';
    }


    public function addNew()
    {
        $this->resetInput();
    }


    public function create()
    {
        $validate = $this->validate([
            'name' => 'required',
            'phone' => ['required', 'integer', 'min:9', Rule::unique('debtors')->where('user_id', auth()->id())]
        ]);

        auth()->user()->debtors()->create($validate);
        $this->resetInput();
        $this->dispatch('close-create-modal', message: 'должник создан успешно!');
    }


    public function close()
    {
        $this->resetInput();
    }

    public function showDebtorInfo(int $id)
    {
        $debtor = Debtor::forOwner(auth()->id())->findOrFail($id);
        $this->debtor_id = $debtor->id;
        $this->name = $debtor->name;
        $this->phone = $debtor->phone;
        $this->reserve_phone = $debtor->reserve_phone;
        
    }


    public function edit(int $id)
    {
        $this->resetInput();
        $debtor = Debtor::forOwner(auth()->id())->findOrFail($id);
        $this->debtor = $debtor;
        $this->name = $debtor->name;
        $this->phone = $debtor->phone;
        $this->reserve_phone = $debtor->reserve_phone;
    }



    public function update()
    {
        $debtor = Debtor::forOwner(auth()->id())->findOrFail($this->debtor->id);
        $validate = $this->validate([
            'name' => 'required',
            'phone' => ['required', 'integer', 'min:9', Rule::unique('debtors')->where('user_id', auth()->id())->ignore($debtor->id)],
        ]);

        if($this->reserve_phone){
            $validate['reserve_phone'] = $this->reserve_phone;
        }
        
        $debtor->update($validate);

        $this->dispatch('hide-edit-modal', message: 'должник обновлено успешно!');
        $this->resetInput();
    }


    public function deleteConfirm(int $id)
    {
        $this->debtor = Debtor::forOwner(auth()->id())->findOrFail($id)->id;
        $this->dispatch('delete-confirm');
    }


    public function delete()
    {
        if (!$this->removeCards([$this->debtor])) {
            return;
        }
        $this->dispatch('deleted', message: 'должник удалено успешно!');
    }


    public function updatedSelectPageRows($value)
    {
        if($value) {
            $this->selectedRows = $this->debtors->pluck('id')->map(function ($id) {
                return (string) $id;
            });
        }
        else {
            $this->reset(['selectedRows', 'selectPageRows']);
        }
       
    }


    public function getDebtorsProperty()
    {
       return Debtor::ledger(auth()->id())
            ->when($this->status === 'active', fn ($q) => $q->where('remaining', '>', 0))
            ->when($this->status === 'closed', fn ($q) => $q->where('entries', '>', 0)->where('remaining', 0))
            ->when($this->status === 'empty', fn ($q) => $q->where('entries', 0))
            ->when($this->search, function($query, $search) {
            $query->where('name', 'like', '%'. $search.'%');
        })->orderBy('id', $this->orderBy)->paginate($this->perPage);
    }

 
    public function deleteSelectedRows()
    {
        if (!$this->removeCards($this->selectedRows)) {
            return;
        }
        $this->dispatch('deleted', message: 'все выбранные должники удалены.');
        $this->reset(['selectPageRows', 'selectedRows']);
    }
    

    private function removeCards($ids): bool
    {
        $this->resetErrorBag('delete');
        return DB::transaction(function () use ($ids) {
            $cards = Debtor::forOwner(auth()->id())->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            if ($cards->count() !== count(array_unique($ids))) {
                $this->addError('delete', 'Выберите должников из своей книги.');
                return false;
            }
            if ($cards->contains(fn ($card) => $card->transactions()->exists())) {
                $this->addError('delete', 'У этого должника есть история операций. Удаление недоступно.');
                return false;
            }
            $cards->each->delete();
            return true;
        });
    }

    public function render()
    {
        $debtors = $this->debtors;
        return view('livewire.debtors.debtors', [
            'debtors' => $debtors
        ]);
    }

   
}
