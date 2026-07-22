<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $consolidated ? __('admin.orientation_sessions.print.consolidated_title') : __('admin.orientation_sessions.print.individual_title') }} | {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; color: #17243a; background: #e9edf3; font-family: "Segoe UI", "IBM Plex Sans Arabic", Tahoma, sans-serif; }
        .actions { display: flex; flex-wrap: wrap; gap: .75rem; width: min(68rem, calc(100% - 2rem)); margin: 1.25rem auto; }
        .button { display: inline-flex; align-items: center; min-height: 2.7rem; padding: .65rem 1rem; border: 0; border-radius: .5rem; color: #fff; background: #1f497d; font: inherit; font-weight: 700; text-decoration: none; cursor: pointer; }
        .button.secondary { color: #1f497d; border: 1px solid #9bacc0; background: transparent; }
        .report { width: min(68rem, calc(100% - 2rem)); margin: 0 auto 2rem; padding: 2.4rem; border-top: .5rem solid #b7791f; background: #fff; box-shadow: 0 1rem 3rem rgba(23, 36, 58, .12); }
        .brand-logo { display: block; width: min(100%, 32rem); height: auto; margin-bottom: 1.5rem; }
        .report-header { display: flex; justify-content: space-between; gap: 2rem; padding-bottom: 1.4rem; border-bottom: 1px solid #ccd5e1; }
        .eyebrow { margin: 0 0 .4rem; color: #8a5a18; font-size: .75rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; }
        h1 { margin: 0; color: #1f497d; font-size: clamp(1.6rem, 4vw, 2.3rem); }
        .subtitle, .scope { margin: .55rem 0 0; color: #63738a; line-height: 1.5; }
        .programme { align-self: start; max-width: 22rem; text-align: end; font-weight: 700; }
        .session { margin-top: 1.5rem; border: 1px solid #d7dee8; border-radius: .7rem; overflow: hidden; break-inside: avoid; }
        .session-header { display: flex; justify-content: space-between; gap: 1rem; padding: 1rem 1.2rem; color: #fff; background: #1f497d; }
        .session-header h2 { margin: 0; font-size: 1.15rem; }
        .status { font-weight: 700; white-space: nowrap; }
        .details { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .item { min-height: 5.4rem; padding: .9rem 1.1rem; border-bottom: 1px solid #d7dee8; }
        .item:nth-child(odd) { border-inline-end: 1px solid #d7dee8; }
        .item.full { grid-column: 1 / -1; border-inline-end: 0; }
        .label { display: block; margin-bottom: .35rem; color: #58697d; font-size: .72rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
        .value { margin: 0; line-height: 1.55; font-weight: 600; overflow-wrap: anywhere; }
        .topics { margin: 0; padding-inline-start: 1.25rem; line-height: 1.7; }
        .empty { margin-top: 1.5rem; padding: 2rem; border: 1px dashed #aeb9c8; border-radius: .7rem; color: #63738a; text-align: center; }
        @media (max-width: 42rem) {
            .report { width: 100%; margin: 0; padding: 1.2rem; }
            .report-header, .session-header { display: block; }
            .programme { margin-top: 1rem; max-width: none; text-align: start; }
            .status { display: inline-block; margin-top: .5rem; }
            .details { grid-template-columns: 1fr; }
            .item, .item:nth-child(odd) { border-inline-end: 0; }
            .item.full { grid-column: auto; }
            .actions { width: calc(100% - 2rem); }
        }
        @media print {
            @page { margin: 12mm; }
            body { background: #fff; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            .actions { display: none !important; }
            .report { width: 100%; margin: 0; padding: 0; border-top-width: .3rem; box-shadow: none; }
            .session-header { color: #17243a; border-bottom: 2px solid #1f497d; background: #fff; }
            .session, .item, .topics li { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <button class="button" type="button" onclick="window.print()">{{ __('admin.orientation_sessions.print.print') }}</button>
        <a class="button secondary" href="{{ $backUrl }}">{{ __('admin.orientation_sessions.print.back') }}</a>
    </div>

    <main class="report">
        <x-moca-logo class="brand-logo" />
        <header class="report-header">
            <div>
                <p class="eyebrow">{{ __('admin.orientation_sessions.plural') }}</p>
                <h1>{{ $consolidated ? __('admin.orientation_sessions.print.consolidated_title') : __('admin.orientation_sessions.print.individual_title') }}</h1>
                <p class="subtitle">{{ $consolidated ? __('admin.orientation_sessions.print.consolidated_subtitle') : __('admin.orientation_sessions.print.individual_subtitle') }}</p>
                @if ($consolidated)
                    <p class="scope">{{ $includeDrafts ? __('admin.orientation_sessions.print.include_drafts') : __('admin.orientation_sessions.print.submitted_only') }}</p>
                @endif
            </div>
            <div class="programme">
                <span class="label">{{ __('admin.orientation_sessions.fields.programme') }}</span>
                <bdi dir="auto">{{ $programme->localizedTitle() }}</bdi>
            </div>
        </header>

        @forelse ($sessions as $session)
            <article class="session">
                <header class="session-header">
                    <h2><bdi dir="auto">{{ $session->department?->localizedTitle() ?? __('admin.orientation_sessions.not_available') }}</bdi></h2>
                    <span class="status">{{ $session->status->label() }}</span>
                </header>
                <div class="details">
                    <div class="item">
                        <span class="label">{{ __('admin.orientation_sessions.fields.presenter') }}</span>
                        <p class="value"><bdi dir="auto">{{ $session->representative_name ?? __('admin.orientation_sessions.not_available') }}</bdi></p>
                    </div>
                    <div class="item">
                        <span class="label">{{ __('admin.orientation_sessions.fields.status') }}</span>
                        <p class="value">{{ $session->status->label() }}</p>
                    </div>
                    <div class="item full">
                        <span class="label">{{ __('admin.orientation_sessions.fields.topics') }}</span>
                        @if ($session->topics)
                            <ul class="topics">
                                @foreach (preg_split('/\R/u', $session->topics) ?: [] as $topic)
                                    <li><bdi dir="auto">{{ $topic }}</bdi></li>
                                @endforeach
                            </ul>
                        @else
                            <p class="value">{{ __('admin.orientation_sessions.not_available') }}</p>
                        @endif
                    </div>
                    <div class="item">
                        <span class="label">{{ __('admin.orientation_sessions.fields.duration') }}</span>
                        <p class="value">
                            <bdi dir="auto">{{ $session->sessionDuration?->localizedTitle() ?? __('admin.orientation_sessions.not_available') }}</bdi>
                            @if ($session->custom_duration)
                                (<bdi dir="auto">{{ $session->custom_duration }}</bdi>)
                            @endif
                        </p>
                    </div>
                    <div class="item">
                        <span class="label">{{ __('admin.orientation_sessions.fields.delivery_method') }}</span>
                        <p class="value"><bdi dir="auto">{{ $session->deliveryMethod?->localizedTitle() ?? __('admin.orientation_sessions.not_available') }}</bdi></p>
                    </div>
                    <div class="item">
                        <span class="label">{{ __('admin.orientation_sessions.fields.submitted_by') }}</span>
                        <p class="value"><bdi dir="auto">{{ $session->submittedBy?->name ?? __('admin.orientation_sessions.not_available') }}</bdi></p>
                    </div>
                    <div class="item">
                        <span class="label">{{ __('admin.orientation_sessions.fields.submitted_at') }}</span>
                        <p class="value">@if ($session->submitted_at)<bdi dir="ltr">{{ $session->submitted_at->format('Y-m-d H:i') }}</bdi>@else{{ __('admin.orientation_sessions.not_available') }}@endif</p>
                    </div>
                </div>
            </article>
        @empty
            <p class="empty">{{ __('admin.orientation_sessions.print.no_sessions') }}</p>
        @endforelse
    </main>
</body>
</html>
