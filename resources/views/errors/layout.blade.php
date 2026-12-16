<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') - @yield('title')</title>
    <style>
        body { font-family: system-ui, sans-serif; display: flex; min-height: 100vh; align-items: center; justify-content: center; background: #f3f4f6; margin: 0; }
        .box { text-align: center; padding: 2rem; }
        .code { font-size: 4rem; font-weight: 700; color: #4f46e5; }
        a { color: #4f46e5; }
    </style>
</head>
<body>
<div class="box">
    <div class="code">@yield('code')</div>
    <h1>@yield('title')</h1>
    <p>@yield('message')</p>
    <p><a href="{{ url('/') }}">Kembali ke beranda</a></p>
</div>
</body>
</html>
