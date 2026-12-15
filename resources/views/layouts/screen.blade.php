<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="wall-board h-svh overflow-hidden font-jakarta text-paper antialiased">
        {{ $slot }}

        @fluxScripts
    </body>
</html>
