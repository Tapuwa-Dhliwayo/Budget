<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
</head>
<body class="min-h-dvh bg-zinc-950 text-zinc-100">
    {{ $slot }}

    @fluxScripts
</body>
</html>
