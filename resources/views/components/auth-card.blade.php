@props(['title', 'subtitle'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            display: grid;
            min-height: 100vh;
            margin: 0;
            padding: 1.25rem;
            place-items: center;
            color: #29241e;
            background: radial-gradient(circle at 15% 10%, rgba(245, 158, 11, .18), transparent 28rem), #f5f1e8;
            font-family: Inter, ui-sans-serif, system-ui, sans-serif;
        }
        main {
            position: relative;
            width: min(30rem, 100%);
            padding: clamp(1.75rem, 6vw, 3rem);
            border: 1px solid #e7dfd2;
            border-radius: 1.5rem;
            background: #fff;
            box-shadow: 0 1.5rem 4rem rgba(76, 59, 39, .12);
        }
        .brand-logo {
            display: block;
            width: 100%;
            height: auto;
            margin-bottom: 2rem;
        }
        .language-switch { margin-bottom: 1.5rem; text-align: end; }
        .language-switch button {
            width: auto; min-height: 2.5rem; padding: .45rem .9rem; border: 1px solid #81776a;
            color: #29241e; background: transparent; font-size: .85rem; box-shadow: none;
        }
        .language-switch button:hover { color: #fff; background: #8f3f07; }
        h1 { margin: 0; font-family: Georgia, serif; font-size: 2rem; font-weight: 500; }
        .subtitle { margin: .65rem 0 2rem; color: #756b5f; line-height: 1.55; }
        .status, .alert { margin-bottom: 1.25rem; padding: .9rem 1rem; border-radius: .75rem; font-size: .875rem; }
        .status { border: 1px solid #bbf7d0; color: #166534; background: #f0fdf4; }
        .alert { border: 1px solid #fecaca; color: #991b1b; background: #fef2f2; }
        .alert ul { margin: 0; padding-inline-start: 1.2rem; }
        .error { display: block; margin-top: .45rem; color: #991b1b; font-size: .82rem; }
        .field { margin-bottom: 1.25rem; }
        label { display: block; margin-bottom: .5rem; font-size: .875rem; font-weight: 700; }
        input {
            width: 100%; min-height: 3.1rem; padding: .75rem .9rem; border: 1px solid #81776a;
            border-radius: .75rem; color: #29241e; background: #fdfcf9; font: inherit;
        }
        input:focus-visible, button:focus-visible, a:focus-visible { outline: .2rem solid #1f497d; outline-offset: .18rem; }
        button {
            width: 100%; min-height: 3.2rem; border: 0; border-radius: .8rem; color: #fff;
            background: #a84b08; font: inherit; font-weight: 750; cursor: pointer;
        }
        button:hover { background: #8f3f07; }
        .back { margin: 1.5rem 0 0; color: #756b5f; font-size: .85rem; text-align: center; }
        a { color: #92400e; font-weight: 700; text-underline-offset: .2rem; }
    </style>
</head>
<body>
    <main>
        <form class="language-switch" method="POST" action="{{ route('locale.update', app()->getLocale() === 'ar' ? 'en' : 'ar') }}">
            @csrf
            <button type="submit">{{ __('auth.language') }}</button>
        </form>
        <x-moca-logo class="brand-logo" />
        <h1>{{ $title }}</h1>
        <p class="subtitle">{{ $subtitle }}</p>

        @if (session('status'))
            <div class="status" role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div id="validation-errors" class="alert" role="alert" tabindex="-1">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{ $slot }}
    </main>
    @if ($errors->any())
        <script>document.getElementById('validation-errors')?.focus();</script>
    @endif
</body>
</html>
