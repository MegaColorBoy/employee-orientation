{{ $isResend ? __('mail.invitation_admin.heading_requeued') : __('mail.invitation_admin.heading_queued') }}

{{ __('mail.invitation_admin.greeting', ['name' => $administratorName]) }}

{{ __('mail.invitation_admin.confirmation', ['name' => $recipientName, 'email' => $recipientEmail]) }}

{{ __('mail.invitation_admin.fields.role') }}: {{ $roleLabel }}
{{ __('mail.invitation_admin.fields.queued_at') }}: {{ $queuedAt }}

{{ __('mail.invitation_admin.security_notice') }}

{{ __('mail.common.thanks') }}
{{ config('app.name') }}
