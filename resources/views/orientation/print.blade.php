<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('orientation.print.page_title') }} | {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; color: #18273b; background: #e9edf3; font-family: "Segoe UI", "IBM Plex Sans Arabic", Tahoma, sans-serif; }
        .sheet { width: min(52rem, calc(100% - 2rem)); margin: 2rem auto; padding: 2.5rem; border-top: .5rem solid #1f497d; background: #fff; box-shadow: 0 1rem 3rem rgba(24, 39, 59, .12); }
        .brand-logo { display: block; width: min(100%, 32rem); height: auto; margin-bottom: 1.5rem; }
        .header { display: flex; justify-content: space-between; gap: 2rem; padding-bottom: 1.5rem; border-bottom: 1px solid #cfd7e3; }
        .eyebrow { margin: 0 0 .45rem; color: #55708f; font-size: .76rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; }
        h1 { margin: 0; color: #1f497d; font-size: clamp(1.7rem, 4vw, 2.35rem); }
        .subtitle { margin: .55rem 0 0; color: #64748a; }
        .status { align-self: start; padding: .55rem .8rem; border-radius: 999px; color: #315d20; background: #e7f3df; font-weight: 700; white-space: nowrap; }
        .details { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); margin-top: 1.75rem; border: 1px solid #d9e0e9; border-radius: .65rem; overflow: hidden; }
        .item { min-height: 6rem; padding: 1rem 1.15rem; border-bottom: 1px solid #d9e0e9; }
        .item:nth-child(odd) { border-inline-end: 1px solid #d9e0e9; }
        .item.full { grid-column: 1 / -1; border-inline-end: 0; }
        .item:last-child { border-bottom: 0; }
        .label { display: block; margin-bottom: .45rem; color: #58697d; font-size: .75rem; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; }
        .value { margin: 0; font-size: 1rem; font-weight: 650; line-height: 1.6; }
        .topics { margin: 0; padding-inline-start: 1.3rem; line-height: 1.8; }
        .actions { display: flex; flex-wrap: wrap; gap: .75rem; margin: 1.25rem auto 2rem; width: min(52rem, calc(100% - 2rem)); }
        .button { display: inline-flex; align-items: center; min-height: 2.7rem; padding: .65rem 1rem; border: 0; border-radius: .5rem; color: #fff; background: #1f497d; font: inherit; font-weight: 700; text-decoration: none; cursor: pointer; }
        .button.secondary { color: #1f497d; border: 1px solid #9bacc0; background: transparent; }
        @media (max-width: 38rem) {
            .sheet { width: 100%; margin: 0; padding: 1.4rem; }
            .header { display: block; }
            .status { display: inline-block; margin-top: 1rem; }
            .details { grid-template-columns: 1fr; }
            .item, .item:nth-child(odd) { border-inline-end: 0; }
            .item.full { grid-column: auto; }
            .actions { width: calc(100% - 2rem); }
        }
        @media print {
            @page { margin: 14mm; }
            body { background: #fff; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .sheet { width: 100%; margin: 0; padding: 0; border-top-width: .3rem; box-shadow: none; }
            .actions { display: none !important; }
            .item { break-inside: avoid; }
            .topics li { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="actions" aria-label="{{ __('orientation.print.page_title') }}">
        <button class="button" type="button" onclick="window.print()">{{ __('orientation.print.print') }}</button>
        <a class="button secondary" href="{{ route('orientation') }}">{{ __('orientation.print.back') }}</a>
    </div>

    <main class="sheet">
        <x-moca-logo class="brand-logo" />
        <header class="header">
            <div>
                <p class="eyebrow">{{ __('orientation.eyebrow') }}</p>
                <h1>{{ __('orientation.print.heading') }}</h1>
                <p class="subtitle">{{ __('orientation.print.subtitle') }}</p>
            </div>
            <span class="status">{{ $session->status->label() }}</span>
        </header>

        <section class="details" aria-label="{{ __('orientation.print.heading') }}">
            <div class="item">
                <span class="label">{{ __('orientation.print.programme') }}</span>
                <p class="value"><bdi dir="auto">{{ $session->programme->localizedTitle() }}</bdi></p>
            </div>
            <div class="item">
                <span class="label">{{ __('orientation.department') }}</span>
                <p class="value"><bdi dir="auto">{{ $session->department->localizedTitle() }}</bdi></p>
            </div>
            <div class="item">
                <span class="label">{{ __('orientation.form.representative_name') }}</span>
                <p class="value"><bdi dir="auto">{{ $session->representative_name }}</bdi></p>
            </div>
            <div class="item">
                <span class="label">{{ __('orientation.print.status') }}</span>
                <p class="value">{{ $session->status->label() }}</p>
            </div>
            <div class="item full">
                <span class="label">{{ __('orientation.form.topics') }}</span>
                <ul class="topics">
                    @foreach (preg_split('/\R/u', $session->topics ?? '') ?: [] as $topic)
                        <li><bdi dir="auto">{{ $topic }}</bdi></li>
                    @endforeach
                </ul>
            </div>
            <div class="item">
                <span class="label">{{ __('orientation.form.duration') }}</span>
                <p class="value">
                    <bdi dir="auto">{{ $session->sessionDuration?->localizedTitle() ?? __('orientation.read_only.not_available') }}</bdi>
                    @if ($session->custom_duration)
                        (<bdi dir="auto">{{ $session->custom_duration }}</bdi>)
                    @endif
                </p>
            </div>
            <div class="item">
                <span class="label">{{ __('orientation.form.delivery_method') }}</span>
                <p class="value"><bdi dir="auto">{{ $session->deliveryMethod?->localizedTitle() ?? __('orientation.read_only.not_available') }}</bdi></p>
            </div>
            <div class="item">
                <span class="label">{{ __('orientation.read_only.submitted_at') }}</span>
                <p class="value">@if ($session->submitted_at)<bdi dir="ltr">{{ $session->submitted_at->format('Y-m-d H:i') }}</bdi>@else{{ __('orientation.read_only.not_available') }}@endif</p>
            </div>
            <div class="item">
                <span class="label">{{ __('orientation.read_only.submitted_by') }}</span>
                <p class="value"><bdi dir="auto">{{ $session->submittedBy?->name ?? __('orientation.read_only.not_available') }}</bdi></p>
            </div>
        </section>
    </main>
</body>
</html>
