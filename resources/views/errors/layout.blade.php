<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $status }} | {{ $title }}</title>
    <style>
        :root { color-scheme: light; font-family: Inter, ui-sans-serif, system-ui, sans-serif; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f5f7fb; color: #172033; padding: 1.5rem; }
        main { width: min(100%, 38rem); background: #fff; border: 1px solid #dfe5ef; border-radius: 1rem; padding: clamp(1.5rem, 5vw, 3rem); box-shadow: 0 1rem 3rem rgba(25, 42, 70, .08); }
        .code { color: #2563eb; font-size: .875rem; font-weight: 700; letter-spacing: .14em; }
        h1 { margin: .6rem 0 1rem; font-size: clamp(1.75rem, 5vw, 2.5rem); line-height: 1.15; }
        p { color: #526078; line-height: 1.7; }
        a { display: inline-flex; margin-top: 1rem; border-radius: .6rem; background: #1d4ed8; color: #fff; padding: .75rem 1rem; font-weight: 700; text-decoration: none; }
        .reference { margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid #e7ebf2; font-family: ui-monospace, monospace; font-size: .8rem; overflow-wrap: anywhere; }
    </style>
</head>
<body>
<main>
    <div class="code"><bdi dir="ltr">{{ $status }}</bdi></div>
    <h1>{{ $title }}</h1>
    <p>{{ $message }}</p>
    <a href="{{ url('/') }}">{{ __('errors.back_home') }}</a>
    @if ($requestId = request()->attributes->get('request_id'))
        <p class="reference">{{ __('errors.reference') }}: <bdi dir="ltr">{{ $requestId }}</bdi></p>
    @endif
</main>
</body>
</html>
