<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0b1530">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ __('moonshine-pos::pos.title') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if ($touchIcon = config('moonshine.favicons.apple-touch'))
        <link rel="apple-touch-icon" href="{{ asset($touchIcon) }}">
    @endif
    @if ($favicon = config('moonshine.favicons.32'))
        <link rel="icon" type="image/png" sizes="32x32" href="{{ asset($favicon) }}">
    @endif
    <title>@yield('title', __('moonshine-pos::pos.title')) · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ route('moonshine-pos.asset', ['file' => 'pos.css', 'v' => $assetVersion]) }}">
</head>
<body class="@yield('body_class')">
<header class="topbar">
    <div class="brand">
        @if ($logo = config('moonshine-pos.logo'))
            <img class="brand-logo" src="{{ asset($logo) }}" alt="{{ config('app.name') }}">
        @else
            <span class="brand-name">{{ config('app.name') }}</span>
        @endif
        <h1>@yield('title', __('moonshine-pos::pos.title'))</h1>
    </div>
    <a class="topbar-link" href="{{ url((string) config('moonshine.prefix', 'admin')) }}">
        @include('moonshine-pos::pos.icon', ['name' => 'arrow-left'])
        {{ __('moonshine-pos::pos.to_admin') }}
    </a>
</header>
<main>
    @yield('content')
</main>
@stack('scripts')
</body>
</html>
