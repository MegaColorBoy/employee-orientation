<x-mail::message>
# Welcome, {{ $recipientName }}

You have been invited to {{ config('app.name') }}.

**Role:** {{ $roleLabel }}

@if ($departmentLabel)
**Department:** {{ $departmentLabel }}
@endif

@if ($programmeTitle)
**Current programme:** {{ $programmeTitle }}
@endif

@if ($submissionDeadline)
**Submission deadline:** {{ $submissionDeadline }}
@endif

Use the button below to choose your local password. This link expires in {{ $expiresInMinutes }} minutes.

<x-mail::button :url="$setupUrl">
Set your password
</x-mail::button>

After setting your password, sign in at [{{ $loginUrl }}]({{ $loginUrl }}).

If you need help, contact {{ $supportName }} at [{{ $supportEmail }}](mailto:{{ $supportEmail }}).

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
