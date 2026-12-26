<form class="card card-body" wire:submit="save" wire:key="form-{{ $key }}">
    <h4>{{ $cancel ? 'Отменить операцию' : ($operationId ? 'Изменить операцию' : ($direction === 'credit' ? 'Выдать в долг' : 'Принять возврат')) }}</h4>
    @if(!$cancel && (!$debtor || $operationId))
        <label>Должник
            <select class="form-control" wire:model.live="debtorId" required>
                <option value="">Выберите должника</option>
                @foreach($cards as $person)
                    <option value="{{ $person->id }}">{{ $person->name }} · {{ $person->phone }}</option>
                @endforeach
            </select>
        </label>
    @endif
    @error('debtorId') <p class="text-danger">{{ $message }}</p> @enderror
    @if($selected)
        <p>Осталось вернуть {{ $selected->remaining }} UZS</p>
    @endif
    @if($cancel)
        <p>{{ $selected?->name }} · {{ $direction === 'credit' ? 'Выдача' : 'Возврат' }} {{ $amount }} UZS</p>
    @else
        <label>Сумма, UZS
            <input class="form-control" type="text" inputmode="decimal" wire:model.live.debounce.250ms="amount" required>
        </label>
        @if($direction === 'debit' && !$operationId && $selected)
            @if($selected->remaining > 99999999.99)
                <p>Введите частичный возврат до 99 999 999,99 UZS.</p>
            @elseif($selected->remaining > 0)
                <button type="button" class="btn btn-link align-self-start px-0" wire:click="returnAll">Вернуть всё</button>
            @else
                <p>У этого человека нет долга.</p>
            @endif
        @endif
        <label>Заметка <input class="form-control" wire:model="remark" maxlength="2000"></label>
        @error('remark') <p class="text-danger">{{ $message }}</p> @enderror
    @endif
    <div aria-live="polite">
        @if($preview && !$preview['error'])
            @foreach($preview['cards'] as $result)
                <p>{{ $result['name'] }} · Остаток {{ $result['before'] }} → <strong>{{ $result['after'] }} UZS</strong></p>
            @endforeach
        @elseif($preview)
            <p class="text-danger">{{ $preview['error'] }}</p>
        @elseif($amount !== '' && !$errors->has('amount'))
            <p>Проверьте сумму и выберите должника.</p>
        @endif
        @error('amount') <p class="text-danger" role="alert">{{ $message }}</p> @enderror
    </div>
    <div>
        <button type="submit" class="btn {{ $cancel ? 'btn-danger' : 'btn-primary' }}" wire:loading.attr="disabled"
            @disabled(!$preview || $preview['error'])>{{ $cancel ? 'Подтвердить отмену' : ($operationId ? 'Подтвердить изменения' : 'Сохранить') }}</button>
        <button type="button" class="btn btn-light" wire:click="closeForm">Закрыть</button>
    </div>
</form>
