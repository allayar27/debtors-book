<section class="p-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <h1>Моя книга</h1>
        <a class="btn btn-primary" href="{{ route('debtors', ['add' => 1]) }}">Добавить должника</a>
    </div>
    <div class="row">
        @foreach([
            ['Мне должны', $totals->remaining.' UZS', route('debtor-report'), 'primary'],
            ['С долгом', $totals->active, route('debtors', ['status' => 'active']), 'warning'],
            ['Выдано за всё время', $totals->issued.' UZS', route('transaction-history', ['type' => 'credit']), 'info'],
            ['Возвращено за всё время', $totals->returned.' UZS', route('transaction-history', ['type' => 'debit']), 'success'],
        ] as [$title, $value, $url, $color])
            <div class="col-sm-6 col-xl-3">
                <a href="{{ $url }}" class="card card-body border-top border-{{ $color }} text-dark">
                    <span>{{ $title }}</span><strong class="h4 mt-2">{{ $value }}</strong>
                </a>
            </div>
        @endforeach
    </div>
    <a href="{{ route('debtors') }}">Должники ({{ $totals->people }})</a>
    <a class="ml-3" href="{{ route('transaction-history') }}">История операций ({{ $totals->entries }})</a>
    @if($userCount !== null)
        <a class="ml-3" href="{{ route('users') }}">Пользователи ({{ $userCount }})</a>
    @endif
</section>
