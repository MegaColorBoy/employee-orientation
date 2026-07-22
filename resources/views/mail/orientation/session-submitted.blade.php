<x-mail::message>
<div dir="{{ $localeCode === 'ar' ? 'rtl' : 'ltr' }}" style="text-align: {{ $localeCode === 'ar' ? 'right' : 'left' }};">
<h1>{{ __('mail.submission.heading') }}</h1>

<p>{{ __('mail.submission.greeting', ['name' => $recipientName]) }}</p>

<p>{{ __('mail.submission.introduction') }}</p>

<p><strong>{{ __('mail.submission.fields.programme') }}:</strong> {{ $programmeTitle }}</p>
<p><strong>{{ __('mail.submission.fields.department') }}:</strong> {{ $departmentTitle }}</p>
<p><strong>{{ __('mail.submission.fields.presenter') }}:</strong> {{ $presenterName }}</p>
<p><strong>{{ __('mail.submission.fields.submitter') }}:</strong> {{ $submitterName }}</p>
<p><strong>{{ __('mail.submission.fields.submitted_at') }}:</strong> {{ $submittedAt }}</p>

<x-mail::button :url="$sessionUrl">
{{ __('mail.submission.actions.view_session') }}
</x-mail::button>

<p>{{ __('mail.submission.closing') }}</p>
</div>
</x-mail::message>
