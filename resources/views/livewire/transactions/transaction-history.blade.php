<section class="p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
        <div>
            @if($debtor)
                <a href="{{ route('debtors') }}">← Должники</a>
                <h2>{{ $debtor->name }}</h2>
                <div>{{ $debtor->phone }} · {{ $debtor->status() }}</div>
                <strong class="h4">Осталось вернуть {{ $debtor->remaining }} UZS</strong>
            @else
                <h2>История операций</h2>
            @endif
        </div>
        <div class="my-2">
            <button class="btn btn-primary" wire:click="start('credit')">Выдать в долг</button>
            <button class="btn btn-outline-success" wire:click="start('debit')" @disabled($debtor && $debtor->remaining <= 0)>Принять возврат</button>
        </div>
    </div>
    @if(session('saved')) <div class="alert alert-success" role="status">{{ session('saved') }}</div> @endif
    @if($direction)
        @include('livewire.transactions.debt-operation')
    @endif
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-end">
            <label class="mr-3">Операции
                <select class="form-control" wire:model.live="type">
                    <option value="">Все</option><option value="credit">Выдачи</option><option value="debit">Возвраты</option>
                </select>
            </label>
            <label class="mr-3">С <input class="form-control" type="date" wire:model.live="from"></label>
            <label class="mr-3">По <input class="form-control" type="date" wire:model.live="to"></label>
            <label>Поиск <input class="form-control" wire:model.live.debounce.350ms="search" placeholder="Имя, сумма, заметка"></label>
        </div>
        @if($invalidDates)
            <p class="text-danger p-3" role="alert">Проверьте даты. Начало периода должно быть не позже конца.</p>
        @else
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Дата</th><th>Должник</th><th>Операция</th><th>Сумма, UZS</th><th>Остаток, UZS</th><th>Заметка</th><th>Действия</th></tr></thead>
                    <tbody>
                    @forelse($transactions as $row)
                        <tr wire:key="entry-{{ $row->id }}">
                            <td>{{ $row->created_at }}</td>
                            <td><a href="{{ route('debtor-history', $row->debtor_id) }}">{{ $row->debtor->name }}</a></td>
                            <td>{{ $row->transaction_type === 'credit' ? 'Выдача' : 'Возврат' }}</td>
                            <td>{{ $row->transaction_type === 'credit' ? '+' : '−' }}{{ $row->amount() }}</td>
                            <td>{{ $row->remaining }}</td>
                            <td>{{ $row->transaction_remark }}</td>
                            <td>
                                @if($row->cancelled_at)
                                    <span class="badge badge-secondary">Отменено</span>
                                @else
                                    <button class="btn btn-sm btn-outline-primary" wire:click="edit({{ $row->id }})">Изменить</button>
                                    <button class="btn btn-sm btn-outline-danger" wire:click="edit({{ $row->id }}, true)">Отменить</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center">Нет операций</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-3">{{ $transactions->links() }}</div>
        @endif
    </div>
</section>
