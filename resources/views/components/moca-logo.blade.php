@props(['alt' => null])

<img
    src="{{ asset('images/moca-logo.png') }}"
    alt="{{ $alt ?? config('app.name') }}"
    {{ $attributes }}
>
