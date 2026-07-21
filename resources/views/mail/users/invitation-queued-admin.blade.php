<x-mail::message>
# Invitation {{ $isResend ? 'requeued' : 'queued' }}

Hello {{ $administratorName }},

The invitation for **{{ $recipientName }}** ({{ $recipientEmail }}) has been queued successfully.

**Role:** {{ $roleLabel }}  
**Queued at:** {{ $queuedAt }}

This confirmation intentionally does not contain the user's password-setup link.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
