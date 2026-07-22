{{ __('mail.submission.heading') }}

{{ __('mail.submission.greeting', ['name' => $recipientName]) }}

{{ __('mail.submission.introduction') }}

{{ __('mail.submission.fields.programme') }}: {{ $programmeTitle }}
{{ __('mail.submission.fields.department') }}: {{ $departmentTitle }}
{{ __('mail.submission.fields.presenter') }}: {{ $presenterName }}
{{ __('mail.submission.fields.submitter') }}: {{ $submitterName }}
{{ __('mail.submission.fields.submitted_at') }}: {{ $submittedAt }}

{{ __('mail.submission.actions.view_session') }}:
{{ $sessionUrl }}

{{ __('mail.submission.closing') }}
