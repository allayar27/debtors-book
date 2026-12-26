<section class="p-3">
    <h2>Отчёт по должникам</h2>
    <div class="d-flex flex-wrap">
        <label class="mr-3">С <input class="form-control" type="date" wire:model.live="from"></label>
        <label class="mr-3">По <input class="form-control" type="date" wire:model.live="to"></label>
        <label>Должник <input class="form-control" wire:model.live.debounce.300ms="search" placeholder="Имя"></label>
    </div>
    @if(!$totals)
        <p class="text-danger" role="alert">Проверьте даты. Начало периода должно быть не позже конца.</p>
    @else
        <div class="card table-responsive">
            <table class="table mb-0">
                <thead><tr><th>Должник</th><th>На начало, UZS</th><th>Выдано, UZS</th><th>Возвращено, UZS</th><th>На конец, UZS</th></tr></thead>
                <tbody>
                @foreach($debtors as $person)
                    <tr>
                        <td><a href="{{ route('debtor-history', $person->id) }}">{{ $person->name }}</a></td>
                        <td>{{ $person->opening }}</td><td>{{ $person->issued }}</td><td>{{ $person->returned }}</td><td>{{ $person->remaining }}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot><tr class="font-weight-bold">
                    <td>Вся книга</td><td>{{ $totals->opening }}</td><td>{{ $totals->issued }}</td><td>{{ $totals->returned }}</td><td>{{ $totals->remaining }}</td>
                </tr></tfoot>
            </table>
        </div>
        {{ $debtors->links() }}
    @endif
</section>
