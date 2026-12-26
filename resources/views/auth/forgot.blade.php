@extends('layouts.auth')

@section('title', 'Восстановление пароля')
@section('content')
    <h1 id="page-title">Восстановление пароля</h1>

    @if (session('success'))
        <div class="form-notice" role="status">{{ session('success') }}</div>
    @endif

    <form action="{{ route('forgot_process') }}" method="post">
        @csrf
        <div class="field">
            <label for="email">Электронная почта</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus
                   placeholder="name@example.com" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email') <p class="field-error" id="email-error">{{ $message }}</p> @enderror
        </div>
        <button class="primary-button" type="submit">Отправить пароль</button>
    </form>
    <p class="form-bottom"><a href="{{ route('/') }}">Вернуться ко входу</a></p>
@endsection
