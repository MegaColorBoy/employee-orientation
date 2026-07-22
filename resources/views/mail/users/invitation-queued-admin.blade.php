<x-mail::message>
<div dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" style="text-align: {{ app()->getLocale() === 'ar' ? 'right' : 'left' }};">
<h1>{{ $isResend ? __('mail.invitation_admin.heading_requeued') : __('mail.invitation_admin.heading_queued') }}</h1>

<p>{!! __('mail.invitation_admin.greeting', ['name' => '<bdi dir="auto">'.e($administratorName).'</bdi>']) !!}</p>

<p>{!! __('mail.invitation_admin.confirmation', [
    'name' => '<bdi dir="auto">'.e($recipientName).'</bdi>',
    'email' => '<bdi dir="ltr">'.e($recipientEmail).'</bdi>',
]) !!}</p>

<p><strong>{{ __('mail.invitation_admin.fields.role') }}:</strong> <bdi dir="auto">{{ $roleLabel }}</bdi></p>
<p><strong>{{ __('mail.invitation_admin.fields.queued_at') }}:</strong> <bdi dir="ltr">{{ $queuedAt }}</bdi></p>

<p>{{ __('mail.invitation_admin.security_notice') }}</p>

<p>{{ __('mail.common.thanks') }}<br><bdi dir="auto">{{ config('app.name') }}</bdi></p>
</div>
</x-mail::message>
