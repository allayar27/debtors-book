@extends('layouts.auth')

@section('title', 'Регистрация')
@section('content')
    <h1 id="page-title">Регистрация</h1>

    <form action="{{ route('register.store') }}" method="post">
        @csrf
        <div class="field">
            <label for="name">Имя</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" maxlength="55" required autofocus
                   @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
            @error('name') <p class="field-error" id="name-error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="email">Электронная почта</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required
                   placeholder="name@example.com" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email') <p class="field-error" id="email-error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="password">Пароль</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required
                   @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password') <p class="field-error" id="password-error">{{ $message }}</p> @enderror
        </div>
        <div class="field">
            <label for="password_confirmation">Повторите пароль</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
        </div>
        <button class="primary-button" type="submit">Создать аккаунт</button>
    </form>
    <p class="form-bottom">Уже есть аккаунт? <a href="{{ route('/') }}">Войти</a></p>
@endsection
