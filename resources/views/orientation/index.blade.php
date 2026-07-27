<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('orientation.page_title') }} | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/slim-select/4.0.7/slimselect.min.css') }}">
    <x-sweet-alert-assets />
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; color: #1c2b40; background: #f2f4f8; font-family: "Segoe UI", "IBM Plex Sans Arabic", Tahoma, sans-serif; }
        .page { width: min(58rem, calc(100% - 2rem)); margin: 0 auto; padding: 2rem 0 4rem; }
        .orientation-brand { display: flex; justify-content: center; margin-bottom: 1.35rem; padding-inline: 1rem; }
        .orientation-brand img { display: block; width: min(28rem, 100%); height: auto; }
        .hero { position: relative; overflow: hidden; padding: clamp(1.5rem, 4vw, 2.5rem); border-radius: 1rem; color: #fff; background: linear-gradient(135deg, #173a65 0%, #1f497d 68%, #2d5d93 100%); }
        .hero::after { position: absolute; inset: auto -5rem -8rem auto; width: 20rem; height: 20rem; border: 1px solid rgba(255, 255, 255, .08); border-radius: 50%; content: ""; pointer-events: none; }
        .hero-layout { position: relative; z-index: 1; display: grid; grid-template-columns: minmax(0, 1fr) auto; align-items: start; gap: clamp(1.5rem, 4vw, 3rem); }
        .hero-content { max-width: 40rem; padding-block: .35rem; }
        .eyebrow { margin: 0 0 .65rem; color: #c7d5ea; font-size: .75rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
        h1 { max-width: 22ch; margin: 0; font-size: clamp(1.8rem, 4vw, 2.7rem); line-height: 1.12; }
        .hero-copy { max-width: 36rem; margin: 1rem 0 0; color: #dce7f4; line-height: 1.65; }
        .hero-actions { display: grid; gap: .6rem; }
        .hero-actions form { display: flex; }
        .ghost-button { display: inline-flex; align-items: center; justify-content: center; width: 7.5rem; min-height: 2.75rem; padding: .55rem .75rem; border: 1px solid #fff; border-radius: .6rem; color: #1f497d; background: #fff; font: inherit; font-weight: 700; text-align: center; cursor: pointer; }
        .ghost-button:hover { color: #173a65; background: #edf2f8; }
        .ghost-button:focus-visible { border-color: #fff; outline-color: #fff; }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; margin-top: 1rem; }
        .card { padding: 1.5rem; border: 1px solid #dde3ec; border-radius: .9rem; background: #fff; box-shadow: 0 .8rem 2rem rgba(31, 73, 125, .07); }
        .card.full { grid-column: 1 / -1; }
        .label { margin: 0 0 .35rem; color: #58677b; font-size: .76rem; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; }
        .value { margin: 0; font-size: 1.05rem; font-weight: 650; }
        .meta { margin: .55rem 0 0; color: #58677b; font-size: .88rem; line-height: 1.55; }
        .state { border-inline-start: .35rem solid #4f81bd; }
        .state.warning { border-inline-start-color: #d69e2e; }
        .state.danger { border-inline-start-color: #c0504d; }
        .state.success { border-inline-start-color: #5d8b3e; }
        .state h2, .form-card h2 { margin: 0 0 .5rem; color: #1f497d; font-size: 1.2rem; }
        .state p, .form-hint { margin: 0; color: #586980; line-height: 1.65; }
        .form-card { margin-top: 1rem; }
        .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; margin-top: 1.5rem; }
        .field { display: flex; flex-direction: column; gap: .45rem; }
        .field.full { grid-column: 1 / -1; }
        .field label { font-size: .88rem; font-weight: 700; }
        .control { width: 100%; min-height: 2.85rem; padding: .7rem .85rem; border: 1px solid #718097; border-radius: .55rem; color: #1c2b40; background: #fbfcfe; font: inherit; }
        textarea.control { min-height: 7rem; resize: vertical; }
        .control:focus-visible, button:focus-visible, a:focus-visible { border-color: #1f497d; outline: .18rem solid #1f497d; outline-offset: .15rem; }
        .locked { color: #52647a; background: #edf1f6; }
        .form-footer { display: flex; align-items: center; gap: 1rem; margin-top: 1.4rem; }
        .primary-button { min-height: 2.8rem; padding: .7rem 1.25rem; border: 0; border-radius: .55rem; color: #fff; background: #1f497d; font: inherit; font-weight: 700; }
        .submit-button { min-height: 2.8rem; padding: .7rem 1.25rem; border: 0; border-radius: .55rem; color: #fff; background: #47742f; font: inherit; font-weight: 700; }
        .primary-button:disabled { cursor: not-allowed; opacity: .55; }
        .step-note { color: #58677b; font-size: .84rem; }
        .alert { margin-top: 1rem; padding: 1rem 1.2rem; border-radius: .7rem; line-height: 1.5; }
        .alert.success { color: #315d20; border: 1px solid #b8d5a6; background: #edf7e8; }
        .alert.danger { color: #842d2b; border: 1px solid #e4b4b2; background: #fbeeed; }
        .error { color: #a53b38; font-size: .82rem; }
        .custom-duration { display: flex; flex-direction: column; gap: .45rem; }
        .topics-list { margin: .35rem 0 0; padding-inline-start: 1.25rem; line-height: 1.7; }
        [hidden] { display: none !important; }
        @media (max-width: 42rem) {
            .page { width: 100%; padding-top: 0; }
            .orientation-brand { margin: 1.25rem 1rem; }
            .hero { border-radius: 0; }
            .hero-layout { grid-template-columns: 1fr; gap: 1.5rem; }
            .hero-content { padding-block: 0; }
            .hero-actions { display: flex; }
            .hero-actions form { flex: 1; }
            .ghost-button { width: 100%; }
            .grid, .form-grid { grid-template-columns: 1fr; }
            .grid, .form-card { margin-inline: 1rem; }
            .card.full, .field.full { grid-column: auto; }
            .form-footer { align-items: start; flex-direction: column; }
        }
    </style>
</head>
<body>
    <main class="page">
        <div class="orientation-brand">
            <x-moca-logo />
        </div>
        <header class="hero">
            <div class="hero-layout">
                <div class="hero-content">
                    <p class="eyebrow">{{ __('orientation.eyebrow') }}</p>
                    <h1>{{ __('orientation.heading') }}</h1>
                    <p class="hero-copy">{{ __('orientation.intro') }}</p>
                </div>
                <div class="hero-actions">
                    <form method="POST" action="{{ route('locale.update', app()->getLocale() === 'ar' ? 'en' : 'ar') }}">
                        @csrf
                        <button class="ghost-button" type="submit">{{ __('orientation.language') }}</button>
                    </form>
                    <form method="POST" action="{{ session('authentication_method') === 'oidc' ? route('oidc.logout') : route('logout') }}">
                        @csrf
                        <button class="ghost-button" type="submit">{{ __('orientation.sign_out') }}</button>
                    </form>
                </div>
            </div>
        </header>

        <section class="grid" aria-label="{{ __('orientation.page_title') }}">
            <article class="card">
                <p class="label">{{ __('orientation.department') }}</p>
                <p class="value"><bdi dir="auto">{{ $department?->localizedTitle() ?? __('orientation.not_assigned') }}</bdi></p>
            </article>

            <article class="card">
                <p class="label">{{ __('orientation.open_programme') }}</p>
                <p class="value"><bdi dir="auto">{{ $programme?->localizedTitle() ?? __('orientation.none') }}</bdi></p>
                @if ($programme)
                    <p class="meta">
                        {!! __('orientation.date_range', [
                            'opens' => $programme->submission_opens_at
                                ? '<bdi dir="ltr">'.e($programme->submission_opens_at->format('Y-m-d H:i')).'</bdi>'
                                : e(__('orientation.opening_not_set')),
                            'closes' => $programme->submission_closes_at
                                ? '<bdi dir="ltr">'.e($programme->submission_closes_at->format('Y-m-d H:i')).'</bdi>'
                                : e(__('orientation.closing_not_set')),
                        ]) !!}
                    </p>
                @endif
            </article>

            @php
                $stateContent = match ($state) {
                    'missing_department' => ['danger', 'missing_department_title', 'missing_department_body'],
                    'inactive_department' => ['danger', 'inactive_department_title', 'inactive_department_body'],
                    'no_programme' => ['', 'no_programme_title', 'no_programme_body'],
                    'scheduled' => ['warning', 'scheduled_title', 'scheduled_body'],
                    'window_closed' => ['warning', 'closed_title', 'closed_body'],
                    'submitted' => ['success', 'submitted_title', 'submitted_body'],
                    'draft' => ['', 'draft_title', 'draft_body'],
                    default => ['success', 'ready_title', 'ready_body'],
                };
            @endphp

            <article class="card full state {{ $stateContent[0] }}">
                <h2>{{ __("orientation.states.{$stateContent[1]}") }}</h2>
                <p>{!! __("orientation.states.{$stateContent[2]}", [
                    'date' => $programme?->submission_opens_at
                        ? '<bdi dir="ltr">'.e($programme->submission_opens_at->format('Y-m-d H:i')).'</bdi>'
                        : '',
                ]) !!}</p>
            </article>
        </section>

        @if (in_array($state, ['ready', 'draft'], true))
            <section class="card form-card" aria-labelledby="session-form-heading">
                <h2 id="session-form-heading">{{ __('orientation.form.heading') }}</h2>
                <p class="form-hint">{{ __('orientation.form.hint') }}</p>

                <form method="POST" action="{{ route('orientation.draft') }}">
                    @csrf
                    <div class="form-grid">
                    <div class="field">
                        <label for="department">{{ __('orientation.department') }}</label>
                        <input id="department" class="control locked" value="{{ $department->localizedTitle() }}" dir="auto" readonly>
                    </div>
                    <div class="field">
                        @php($selectedPresenterIds = collect(old('presenter_ids', $session?->presenters->modelKeys() ?? []))->map(fn ($id) => (string) $id)->all())
                        <label for="presenter_ids">{{ __('orientation.form.presenters') }}</label>
                        <select id="presenter_ids" name="presenter_ids[]" class="control" multiple @error('presenter_ids') aria-invalid="true" aria-describedby="presenters-error" @enderror>
                            @foreach ($presenters as $presenter)
                                <option value="{{ $presenter->id }}" @selected(in_array((string) $presenter->id, $selectedPresenterIds, true))>
                                    {{ $presenter->localizedName() }} ({{ $presenter->employee_id }}){{ $presenter->is_active && ! $presenter->trashed() ? '' : ' - '.__('orientation.form.presenter_unavailable') }}
                                </option>
                            @endforeach
                        </select>
                        @error('presenter_ids') <span id="presenters-error" class="error">{{ $message }}</span> @enderror
                        @error('presenter_ids.*') <span class="error">{{ $message }}</span> @enderror
                    </div>
                    <div class="field full">
                        <label for="topics">{{ __('orientation.form.topics') }}</label>
                        <textarea id="topics" name="topics" class="control" placeholder="{{ __('orientation.form.topics_placeholder') }}" dir="auto" required @error('topics') aria-invalid="true" aria-describedby="topics-error" @enderror>{{ old('topics', $session?->topics) }}</textarea>
                        @error('topics') <span id="topics-error" class="error">{{ $message }}</span> @enderror
                    </div>
                    <div class="field">
                        <label for="session_duration_id">{{ __('orientation.form.duration') }}</label>
                        <select id="session_duration_id" name="session_duration_id" class="control" required @error('session_duration_id') aria-invalid="true" aria-describedby="session-duration-error" @enderror>
                            <option value="">{{ __('orientation.form.choose') }}</option>
                            @foreach ($durations as $duration)
                                <option
                                    value="{{ $duration->id }}"
                                    data-custom="{{ $duration->is_custom ? '1' : '0' }}"
                                    @selected((string) old('session_duration_id', $session?->session_duration_id) === (string) $duration->id)
                                >{{ $duration->localizedTitle() }}</option>
                            @endforeach
                        </select>
                        @error('session_duration_id') <span id="session-duration-error" class="error">{{ $message }}</span> @enderror
                        <div id="custom-duration-field" class="custom-duration" hidden>
                            <label for="custom_duration">{{ __('orientation.form.custom_duration') }}</label>
                            <input
                                id="custom_duration"
                                name="custom_duration"
                                class="control"
                                value="{{ old('custom_duration', $session?->custom_duration) }}"
                                dir="auto"
                                @error('custom_duration') aria-invalid="true" aria-describedby="custom-duration-error" @enderror
                            >
                            @error('custom_duration') <span id="custom-duration-error" class="error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="field">
                        <label for="delivery_method_id">{{ __('orientation.form.delivery_method') }}</label>
                        <select id="delivery_method_id" name="delivery_method_id" class="control" required @error('delivery_method_id') aria-invalid="true" aria-describedby="delivery-method-error" @enderror>
                            <option value="">{{ __('orientation.form.choose') }}</option>
                            @foreach ($deliveryMethods as $method)
                                <option value="{{ $method->id }}" @selected((string) old('delivery_method_id', $session?->delivery_method_id) === (string) $method->id)>
                                    {{ $method->localizedTitle() }}
                                </option>
                            @endforeach
                        </select>
                        @error('delivery_method_id') <span id="delivery-method-error" class="error">{{ $message }}</span> @enderror
                    </div>
                    </div>

                    <div class="form-footer">
                        <button class="primary-button" type="submit" formnovalidate>{{ __('orientation.form.save_draft') }}</button>
                        <button
                            class="submit-button"
                            type="submit"
                            formaction="{{ route('orientation.submit') }}"
                            data-sweet-confirm="{{ __('orientation.form.submit_confirm') }}"
                        >{{ __('orientation.form.submit') }}</button>
                        <span class="step-note">{{ __('orientation.form.step_notice') }}</span>
                    </div>
                </form>
            </section>
        @endif

        @if ($state === 'submitted' && $session)
            <section class="card form-card" aria-labelledby="submitted-session-heading">
                <h2 id="submitted-session-heading">{{ __('orientation.read_only.heading') }}</h2>
                <div class="form-grid">
                    <div class="field">
                        <span class="label">{{ __('orientation.department') }}</span>
                        <span class="value"><bdi dir="auto">{{ $department->localizedTitle() }}</bdi></span>
                    </div>
                    <div class="field">
                        <span class="label">{{ __('orientation.form.presenters') }}</span>
                        <span class="value"><bdi dir="auto">{{ $session->presenterNames() }}</bdi></span>
                    </div>
                    <div class="field full">
                        <span class="label">{{ __('orientation.form.topics') }}</span>
                        <ul class="topics-list">
                            @foreach (preg_split('/\R/u', $session->topics ?? '') ?: [] as $topic)
                                <li><bdi dir="auto">{{ $topic }}</bdi></li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="field">
                        <span class="label">{{ __('orientation.form.duration') }}</span>
                        <span class="value">
                            <bdi dir="auto">{{ $session->sessionDuration?->localizedTitle() ?? __('orientation.read_only.not_available') }}</bdi>
                            @if ($session->custom_duration)
                                (<bdi dir="auto">{{ $session->custom_duration }}</bdi>)
                            @endif
                        </span>
                    </div>
                    <div class="field">
                        <span class="label">{{ __('orientation.form.delivery_method') }}</span>
                        <span class="value"><bdi dir="auto">{{ $session->deliveryMethod?->localizedTitle() ?? __('orientation.read_only.not_available') }}</bdi></span>
                    </div>
                    <div class="field">
                        <span class="label">{{ __('orientation.read_only.submitted_at') }}</span>
                        <span class="value">@if ($session->submitted_at)<bdi dir="ltr">{{ $session->submitted_at->format('Y-m-d H:i') }}</bdi>@else{{ __('orientation.read_only.not_available') }}@endif</span>
                    </div>
                    <div class="field">
                        <span class="label">{{ __('orientation.read_only.submitted_by') }}</span>
                        <span class="value"><bdi dir="auto">{{ $session->submittedBy?->name ?? __('orientation.read_only.not_available') }}</bdi></span>
                    </div>
                </div>
                <div class="form-footer">
                    <a class="primary-button" href="{{ route('orientation.print') }}" style="text-decoration: none; display: inline-flex; align-items: center;">
                        {{ __('orientation.print.print') }}
                    </a>
                </div>
            </section>
        @endif
    </main>

    <script src="{{ asset('vendor/slim-select/4.0.7/slimselect.min.js') }}" defer></script>
    <script>
        const duration = document.getElementById('session_duration_id');
        const customDuration = document.getElementById('custom_duration');
        const customDurationField = document.getElementById('custom-duration-field');

        function updateCustomDuration() {
            if (!duration || !customDuration || !customDurationField) return;

            const isCustom = duration.selectedOptions[0]?.dataset.custom === '1';

            customDurationField.hidden = !isCustom;
            customDuration.required = isCustom;
            customDuration.setAttribute('aria-required', isCustom ? 'true' : 'false');
        }

        duration?.addEventListener('change', updateCustomDuration);
        updateCustomDuration();

        window.addEventListener('DOMContentLoaded', () => {
            const presenterSelect = document.getElementById('presenter_ids');

            if (presenterSelect && window.SlimSelect) {
                new SlimSelect({
                    select: presenterSelect,
                    settings: {
                        closeOnSelect: false,
                        maxSelected: 10,
                        placeholderText: @js(__('orientation.form.presenter_placeholder')),
                        searchPlaceholder: @js(__('orientation.form.presenter_search')),
                        searchText: @js(__('orientation.form.presenter_no_results')),
                        maxValuesMessage: @js(__('orientation.form.presenter_limit')),
                    },
                });
            }
        });

    </script>
    <x-sweet-alerts :status="session('status')" :messages="$errors->all()" />
</body>
</html>
