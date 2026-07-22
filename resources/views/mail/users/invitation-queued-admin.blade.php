<x-mail::message>
<div dir="{{ $localeCode === 'ar' ? 'rtl' : 'ltr' }}" style="text-align: {{ $localeCode === 'ar' ? 'right' : 'left' }};">
<h1>{{ $isResend ? __('mail.invitation_admin.heading_requeued') : __('mail.invitation_admin.heading_queued') }}</h1>

<p>{{ __('mail.invitation_admin.greeting', ['name' => $administratorName]) }}</p>

<p>{{ __('mail.invitation_admin.confirmation', ['name' => $recipientName, 'email' => $recipientEmail]) }}</p>

<p><strong>{{ __('mail.invitation_admin.fields.role') }}:</strong> {{ $roleLabel }}</p>
<p><strong>{{ __('mail.invitation_admin.fields.queued_at') }}:</strong> {{ $queuedAt }}</p>

<p>{{ __('mail.invitation_admin.security_notice') }}</p>

<p>{{ __('mail.common.thanks') }}<br>{{ config('app.name') }}</p>
</div>
</x-mail::message>
