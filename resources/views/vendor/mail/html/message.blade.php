<x-mail::layout>
{{-- Header --}}
<x-slot:header>
<x-mail::header :url="config('app.url')">
{{ config('app.name') }}
</x-mail::header>
</x-slot:header>

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
{!! __('mail.common.footer', [
    'year' => '<bdi dir="ltr">'.date('Y').'</bdi>',
    'application' => '<bdi dir="auto">'.e(config('app.name')).'</bdi>',
]) !!}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
