{{ __('mail.invitation.heading', ['name' => $recipientName]) }}

{{ __('mail.invitation.introduction', ['application' => config('app.name')]) }}

{{ __('mail.invitation.fields.role') }}: {{ $roleLabel }}
@if ($departmentLabel)
{{ __('mail.invitation.fields.department') }}: {{ $departmentLabel }}
@endif
@if ($programmeTitle)
{{ __('mail.invitation.fields.programme') }}: {{ $programmeTitle }}
@endif
@if ($submissionDeadline)
{{ __('mail.invitation.fields.deadline') }}: {{ $submissionDeadline }}
@endif

{{ __('mail.invitation.setup_instructions', ['minutes' => $expiresInMinutes]) }}

{{ __('mail.invitation.actions.set_password') }}:
{{ $setupUrl }}

{{ __('mail.invitation.login_instructions', ['url' => $loginUrl]) }}

{{ __('mail.invitation.support', ['name' => $supportName, 'email' => $supportEmail]) }}

{{ __('mail.common.thanks') }}
{{ config('app.name') }}
