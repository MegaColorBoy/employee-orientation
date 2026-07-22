<x-mail::message>
<div lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" style="text-align: {{ app()->getLocale() === 'ar' ? 'right' : 'left' }};">
<h1>{{ __('mail.reset.heading') }}</h1>

<p>{{ __('mail.reset.introduction') }}</p>

<x-mail::button :url="$resetUrl">
{{ __('mail.reset.actions.reset_password') }}
</x-mail::button>

<p>{!! __('mail.reset.expiration', ['minutes' => '<bdi dir="ltr">'.e($expiresInMinutes).'</bdi>']) !!}</p>

<p>{{ __('mail.reset.unrequested') }}</p>

<p>{{ __('mail.common.thanks') }}<br><bdi dir="auto">{{ config('app.name') }}</bdi></p>

<x-slot:subcopy>
<div dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" style="text-align: {{ app()->getLocale() === 'ar' ? 'right' : 'left' }};">
{{ __('mail.reset.copy_url') }}
<span class="break-all" dir="ltr">{{ $resetUrl }}</span>
</div>
</x-slot:subcopy>
</div>
</x-mail::message>
