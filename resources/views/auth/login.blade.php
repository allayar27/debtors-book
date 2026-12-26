@extends('layouts.auth')

@section('title', 'Вход')
@section('content')
    <h1 id="page-title">Вход</h1>

    @if (session('success'))
        <div class="form-notice" role="status">{{ session('success') }}</div>
    @endif

    <form action="{{ route('login') }}" method="post">
        @csrf
        <div class="field">
            <label for="email">Электронная почта</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus
                   placeholder="name@example.com" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email') <p class="field-error" id="email-error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <div class="field-heading"><label for="password">Пароль</label><a href="{{ route('forgot') }}">Забыли пароль?</a></div>
            <input id="password" name="password" type="password" autocomplete="current-password" required
                   @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password') <p class="field-error" id="password-error">{{ $message }}</p> @enderror
        </div>
        <button class="primary-button" type="submit">Войти</button>
    </form>
    <p class="form-bottom">Нет аккаунта? <a href="{{ route('register') }}">Зарегистрироваться</a></p>
@endsection
