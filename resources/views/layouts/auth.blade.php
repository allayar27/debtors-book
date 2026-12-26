<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f8f6">
    <title>@yield('title') · Долговая книга</title>
    <link rel="stylesheet" href="{{ asset('admin/dist/css/auth.css') }}">
</head>
<body>
<main class="auth-shell">
    <section class="auth-card" aria-labelledby="page-title">
        <a class="brand" href="{{ route('/') }}" aria-label="Долговая книга">
            <span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span>
            <span>Долговая книга</span>
        </a>
        @yield('content')
    </section>
</main>
</body>
</html>
