<?php

namespace App\Http\Livewire;

use App\Actions\SaveDebtOperation;
use App\Models\Debtor;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class TransactionHistory extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Locked]
    public ?int $cardId = null;
    #[Url]
    public string $type = '';
    public string $from = '';
    public string $to = '';
    public string $search = '';
    public ?int $debtorId = null;
    public string $amount = '';
    public string $remark = '';
    #[Locked]
    public ?string $direction = null;
    #[Locked]
    public ?int $operationId = null;
    #[Locked]
    public ?int $revision = null;
    #[Locked]
    public bool $cancel = false;
    #[Locked]
    public string $key = '';
    #[Locked]
    public array $expected = [];

    public function mount(): void
    {
        $this->type = in_array($this->type, ['credit', 'debit'], true) ? $this->type : '';
    }

    public function updated(string $field): void
    {
        if (in_array($field, ['type', 'from', 'to', 'search'], true)) {
            $this->resetPage();
        }
        $this->resetErrorBag();
    }

    public function start(string $direction): void
    {
        abort_unless(in_array($direction, ['credit', 'debit'], true), 422);
        $this->closeForm();
        $this->direction = $direction;
        $this->debtorId = $this->cardId;
        $this->key = (string) Str::uuid();
    }

    public function edit(int $id, bool $cancel = false): void
    {
        $row = Transaction::forOwner(auth()->id())->when($this->cardId, fn ($q) => $q->where('debtor_id', $this->cardId))
            ->whereNull('cancelled_at')->findOrFail($id);
        $this->start($row->transaction_type);
        $this->operationId = $id;
        $this->revision = $row->revision;
        $this->debtorId = $row->debtor_id;
        $this->amount = $row->amount();
        $this->remark = $row->transaction_remark;
        $this->cancel = $cancel;
    }

    public function closeForm(): void
    {
        $this->reset('direction', 'debtorId', 'amount', 'remark', 'operationId', 'revision', 'cancel', 'expected', 'key');
        $this->resetErrorBag();
    }

    public function returnAll(): void
    {
        abort_unless($this->direction === 'debit' && !$this->operationId, 422);
        $this->amount = $this->expected[$this->debtorId]['before'] ?? '';
        $this->resetErrorBag();
    }

    private function operation(): ?SaveDebtOperation
    {
        $amount = SaveDebtOperation::parseAmount($this->amount);
        if (!$this->direction || !$amount || !$this->debtorId) {
            return null;
        }
        abort_if($this->cardId && !$this->operationId && $this->debtorId !== $this->cardId, 404);
        return new SaveDebtOperation(auth()->id(), $this->debtorId, $this->direction, $amount,
            $this->remark, $this->operationId, $this->revision, $this->cancel);
    }

    public function save(): void
    {
        $this->validate(['debtorId' => 'required|integer|min:1', 'remark' => 'string|max:2000'], [
            'debtorId.required' => 'Выберите должника.', 'remark.max' => 'До 2 000 символов.',
        ]);
        $operation = $this->operation();
        if (!$operation) {
            $this->addError('amount', 'Введите сумму от 0,01 до 99 999 999,99 UZS с точностью до двух знаков.');
            return;
        }
        $row = $operation->save($this->key, $this->expected);
        $this->closeForm();
        $this->resetPage();
        $this->reset('from', 'to', 'search', 'type');
        session()->flash('saved', 'Операция сохранена.');
        if ($this->cardId && $this->cardId !== $row->debtor_id) {
            $this->redirectRoute('debtor-history', $row->debtor_id);
        }
    }

    public function getBetweenTwoDate(): void
    {
        $this->resetPage();
    }

    public function getTodayTransactions(): void
    {
        $this->from = $this->to = today()->toDateString();
        $this->resetPage();
    }

    public function getYesterdayTransactions(): void
    {
        $this->from = $this->to = today()->subDay()->toDateString();
        $this->resetPage();
    }

    public function getCurrentMonthTransactions(): void
    {
        $this->from = today()->startOfMonth()->toDateString();
        $this->to = today()->endOfMonth()->toDateString();
        $this->resetPage();
    }

    public function getPreviousMonthTransactions(): void
    {
        $this->from = today()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $this->to = today()->subMonthNoOverflow()->endOfMonth()->toDateString();
        $this->resetPage();
    }

    public function render()
    {
        $owner = auth()->id();
        $card = $this->cardId ? Debtor::ledger($owner)->findOrFail($this->cardId) : null;
        $cards = $this->direction ? Debtor::ledger($owner)->orderBy('name')->get() : collect();
        $selected = $cards->firstWhere('id', $this->debtorId);
        $preview = $selected ? $this->operation()?->preview() : null;
        $this->expected = $preview['cards'] ?? [];
        if ($selected && !$preview) {
            $this->expected[$selected->id] = ['before' => $selected->remaining];
        }
        $query = Transaction::history($owner, $this->cardId)
            ->when($this->type, fn ($q) => $q->where('transaction_type', $this->type))
            ->when(trim($this->search), function ($q, $search) {
                $term = '%'.str_replace(',', '.', $search).'%';
                $q->where(fn ($rows) => $rows->where('transaction_remark', 'like', '%'.$search.'%')
                    ->orWhere('pay_amount', 'like', $term)->orWhere('received_amount', 'like', $term)
                    ->orWhereHas('debtor', fn ($d) => $d->where('name', 'like', '%'.$search.'%')));
            });
        $dates = validator(['from' => $this->from, 'to' => $this->to], [
            'from' => 'nullable|date_format:Y-m-d',
            'to' => 'nullable|date_format:Y-m-d'.($this->from ? '|after_or_equal:from' : ''),
        ]);
        $invalidDates = $dates->fails();
        if (!$invalidDates) {
            $query->when($this->from, fn ($q) => $q->where('created_at', '>=', $this->from))
                ->when($this->to, fn ($q) => $q->where('created_at', '<', Carbon::parse($this->to)->addDay()->startOfDay()));
        }
        return view('livewire.transactions.transaction-history', [
            'debtor' => $card, 'cards' => $cards, 'selected' => $selected, 'preview' => $preview,
            'invalidDates' => $invalidDates, 'transactions' => $query->paginate(10),
        ]);
    }
}
