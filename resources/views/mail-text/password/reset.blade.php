{{ __('mail.reset.heading') }}

{{ __('mail.reset.introduction') }}

{{ __('mail.reset.actions.reset_password') }}:
{{ $resetUrl }}

{{ __('mail.reset.expiration', ['minutes' => $expiresInMinutes]) }}

{{ __('mail.reset.unrequested') }}

{{ __('mail.common.thanks') }}
{{ config('app.name') }}
