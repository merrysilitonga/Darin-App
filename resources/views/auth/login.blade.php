<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk — DARIN | Kementerian ESDM</title>
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/login.tsx'])
</head>
<body class="antialiased bg-[#0B0F17]">
    @php
        $loginProps = [
            'action' => route('login'),
            'csrfToken' => csrf_token(),
            'errors' => $errors->all(),
            'oldEmail' => old('email'),
            'status' => session('status'),
            'forgotPasswordUrl' => Route::has('password.request') ? route('password.request') : null,
            'registerUrl' => Route::has('register') ? route('register') : null,
            'soalCaptcha' => $soalCaptcha ?? null,
        ];
    @endphp
    <div id="login-root" data-props="{{ json_encode($loginProps) }}"></div>
</body>
</html>
