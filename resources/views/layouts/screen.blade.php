<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="h-svh overflow-hidden bg-black text-white antialiased">
        {{ $slot }}

        @fluxScripts
    </body>
</html>
