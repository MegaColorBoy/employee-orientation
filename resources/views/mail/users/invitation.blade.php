<x-mail::message>
<div dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" style="text-align: {{ app()->getLocale() === 'ar' ? 'right' : 'left' }};">
<h1>{!! __('mail.invitation.heading', ['name' => '<bdi dir="auto">'.e($recipientName).'</bdi>']) !!}</h1>

<p>{!! __('mail.invitation.introduction', ['application' => '<bdi dir="auto">'.e(config('app.name')).'</bdi>']) !!}</p>

<p><strong>{{ __('mail.invitation.fields.role') }}:</strong> <bdi dir="auto">{{ $roleLabel }}</bdi></p>

@if ($departmentLabel)
<p><strong>{{ __('mail.invitation.fields.department') }}:</strong> <bdi dir="auto">{{ $departmentLabel }}</bdi></p>
@endif

@if ($programmeTitle)
<p><strong>{{ __('mail.invitation.fields.programme') }}:</strong> <bdi dir="auto">{{ $programmeTitle }}</bdi></p>
@endif

@if ($submissionDeadline)
<p><strong>{{ __('mail.invitation.fields.deadline') }}:</strong> <bdi dir="ltr">{{ $submissionDeadline }}</bdi></p>
@endif

<p>{!! __('mail.invitation.setup_instructions', ['minutes' => '<bdi dir="ltr">'.e($expiresInMinutes).'</bdi>']) !!}</p>

<x-mail::button :url="$setupUrl">
{{ __('mail.invitation.actions.set_password') }}
</x-mail::button>

<p>{!! __('mail.invitation.login_instructions', ['url' => '<bdi dir="ltr"><a href="'.e($loginUrl).'">'.e($loginUrl).'</a></bdi>']) !!}</p>

<p>{!! __('mail.invitation.support', [
    'name' => '<bdi dir="auto">'.e($supportName).'</bdi>',
    'email' => '<bdi dir="ltr"><a href="mailto:'.e($supportEmail).'">'.e($supportEmail).'</a></bdi>',
]) !!}</p>

<p>{{ __('mail.common.thanks') }}<br><bdi dir="auto">{{ config('app.name') }}</bdi></p>
</div>
</x-mail::message>
