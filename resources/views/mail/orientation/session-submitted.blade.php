<x-mail::message>
<div dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" style="text-align: {{ app()->getLocale() === 'ar' ? 'right' : 'left' }};">
<h1>{{ __('mail.submission.heading') }}</h1>

<p>{!! __('mail.submission.greeting', ['name' => '<bdi dir="auto">'.e($recipientName).'</bdi>']) !!}</p>

<p>{{ __('mail.submission.introduction') }}</p>

<p><strong>{{ __('mail.submission.fields.programme') }}:</strong> <bdi dir="auto">{{ $programmeTitle }}</bdi></p>
<p><strong>{{ __('mail.submission.fields.department') }}:</strong> <bdi dir="auto">{{ $departmentTitle }}</bdi></p>
<p><strong>{{ __('mail.submission.fields.presenter') }}:</strong> <bdi dir="auto">{{ $presenterName }}</bdi></p>
<p><strong>{{ __('mail.submission.fields.submitter') }}:</strong> <bdi dir="auto">{{ $submitterName }}</bdi></p>
<p><strong>{{ __('mail.submission.fields.submitted_at') }}:</strong> <bdi dir="ltr">{{ $submittedAt }}</bdi></p>

<x-mail::button :url="$sessionUrl">
{{ __('mail.submission.actions.view_session') }}
</x-mail::button>

<p>{{ __('mail.submission.closing') }}</p>
</div>
</x-mail::message>
