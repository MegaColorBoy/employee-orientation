@props(['alt' => null])

<img
    src="{{ asset('images/moca-logo.png') }}"
    alt="{{ $alt ?? __('landing.organization_name') }}"
    {{ $attributes }}
>
