<x-mail::message>
<div dir="{{ $localeCode === 'ar' ? 'rtl' : 'ltr' }}" style="text-align: {{ $localeCode === 'ar' ? 'right' : 'left' }};">
<h1>{{ __('mail.invitation.heading', ['name' => $recipientName]) }}</h1>

<p>{{ __('mail.invitation.introduction', ['application' => config('app.name')]) }}</p>

<p><strong>{{ __('mail.invitation.fields.role') }}:</strong> {{ $roleLabel }}</p>

@if ($departmentLabel)
<p><strong>{{ __('mail.invitation.fields.department') }}:</strong> {{ $departmentLabel }}</p>
@endif

@if ($programmeTitle)
<p><strong>{{ __('mail.invitation.fields.programme') }}:</strong> {{ $programmeTitle }}</p>
@endif

@if ($submissionDeadline)
<p><strong>{{ __('mail.invitation.fields.deadline') }}:</strong> {{ $submissionDeadline }}</p>
@endif

<p>{{ __('mail.invitation.setup_instructions', ['minutes' => $expiresInMinutes]) }}</p>

<x-mail::button :url="$setupUrl">
{{ __('mail.invitation.actions.set_password') }}
</x-mail::button>

<p>{!! __('mail.invitation.login_instructions', ['url' => '<a href="'.e($loginUrl).'">'.e($loginUrl).'</a>']) !!}</p>

<p>{!! __('mail.invitation.support', [
    'name' => e($supportName),
    'email' => '<a href="mailto:'.e($supportEmail).'">'.e($supportEmail).'</a>',
]) !!}</p>

<p>{{ __('mail.common.thanks') }}<br>{{ config('app.name') }}</p>
</div>
</x-mail::message>
