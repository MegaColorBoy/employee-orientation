<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('auth.login.page_title') }} | {{ config('app.name') }}</title>
    <style>
        :root {
            color-scheme: light;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: #26221c;
            background: #f5f1e8;
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            margin: 0;
            background:
                radial-gradient(circle at 12% 10%, rgba(245, 158, 11, .18), transparent 30rem),
                linear-gradient(135deg, #faf8f2 0%, #f2eadb 100%);
        }

        .page {
            display: grid;
            min-height: 100vh;
            grid-template-columns: minmax(20rem, 1fr) minmax(28rem, 34rem);
        }

        .intro {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: clamp(2rem, 6vw, 6rem);
        }

        .brand {
            width: min(32rem, 100%);
        }

        .language-switch { margin-bottom: 1.5rem; }
        .language-switch button {
            width: auto;
            min-height: 2.5rem;
            padding: .45rem .9rem;
            border: 1px solid #81776a;
            color: #29241e;
            background: transparent;
            box-shadow: none;
            font-size: .85rem;
        }
        .language-switch button:hover { color: #fff; background: #8f3f07; transform: none; }

        .brand-logo {
            display: block;
            width: 100%;
            height: auto;
        }

        .intro-copy {
            max-width: 42rem;
            margin: 5rem 0;
        }

        .eyebrow {
            margin: 0 0 1rem;
            color: #a14b08;
            font-size: .75rem;
            font-weight: 800;
            letter-spacing: .16em;
            text-transform: uppercase;
        }

        .intro h1 {
            max-width: 12ch;
            margin: 0;
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(3rem, 6vw, 5.75rem);
            font-weight: 500;
            letter-spacing: -.045em;
            line-height: .98;
        }

        .intro-copy > p:last-child {
            max-width: 35rem;
            margin: 1.75rem 0 0;
            color: #6b6257;
            font-size: 1.05rem;
            line-height: 1.75;
        }

        .intro footer {
            color: #665d52;
            font-size: .8rem;
        }

        .sign-in-panel {
            display: flex;
            align-items: center;
            padding: clamp(1.25rem, 4vw, 3rem);
            border-inline-start: 1px solid rgba(120, 94, 61, .15);
            background: rgba(255, 255, 255, .76);
            backdrop-filter: blur(1rem);
        }

        .card {
            width: 100%;
            padding: clamp(1.75rem, 4vw, 3rem);
            border: 1px solid #e7dfd2;
            border-radius: 1.5rem;
            background: #fff;
            box-shadow: 0 1.5rem 4rem rgba(76, 59, 39, .12);
        }

        .card h2 {
            margin: 0;
            font-family: Georgia, "Times New Roman", serif;
            font-size: 2rem;
            font-weight: 500;
            letter-spacing: -.025em;
        }

        .card-subtitle {
            margin: .6rem 0 2rem;
            color: #756b5f;
            line-height: 1.5;
        }

        .alert {
            margin-bottom: 1.25rem;
            padding: .9rem 1rem;
            border: 1px solid #fecaca;
            border-radius: .75rem;
            color: #991b1b;
            background: #fef2f2;
            font-size: .875rem;
        }

        .status {
            margin-bottom: 1.25rem;
            padding: .9rem 1rem;
            border: 1px solid #bbf7d0;
            border-radius: .75rem;
            color: #166534;
            background: #f0fdf4;
            font-size: .875rem;
        }

        .alert ul { margin: 0; padding-inline-start: 1.2rem; }
        .error { display: block; margin-top: .45rem; color: #991b1b; font-size: .82rem; }

        .field {
            margin-bottom: 1.25rem;
        }

        .field label {
            display: block;
            margin-bottom: .5rem;
            font-size: .875rem;
            font-weight: 700;
        }

        .field input {
            width: 100%;
            min-height: 3.1rem;
            padding: .75rem .9rem;
            border: 1px solid #81776a;
            border-radius: .75rem;
            color: #29241e;
            background: #fdfcf9;
            font: inherit;
            transition: border-color .15s, box-shadow .15s, background .15s;
        }

        .field input:focus-visible {
            border-color: #d97706;
            outline: .2rem solid #1f497d;
            outline-offset: .18rem;
            background: #fff;
        }

        .remember {
            display: flex;
            align-items: center;
            gap: .6rem;
            width: fit-content;
            margin: .15rem 0 1.5rem;
            color: #5f574d;
            font-size: .875rem;
        }

        .remember input {
            width: 1rem;
            height: 1rem;
            accent-color: #b45309;
        }

        button {
            width: 100%;
            min-height: 3.2rem;
            border: 0;
            border-radius: .8rem;
            color: #fff;
            background: #a84b08;
            font: inherit;
            font-weight: 750;
            cursor: pointer;
            box-shadow: 0 .65rem 1.4rem rgba(146, 64, 14, .2);
            transition: background .15s, transform .15s, box-shadow .15s;
        }

        button:hover {
            background: #8f3f07;
            box-shadow: 0 .75rem 1.7rem rgba(146, 64, 14, .26);
            transform: translateY(-1px);
        }

        button:focus-visible {
            outline: .2rem solid #1f497d;
            outline-offset: .18rem;
        }

        a:focus-visible, .remember input:focus-visible {
            outline: .2rem solid #1f497d;
            outline-offset: .18rem;
        }

        .admin-link {
            margin: 1.5rem 0 0;
            color: #756b5f;
            font-size: .8rem;
            text-align: center;
        }

        .admin-link a {
            color: #92400e;
            font-weight: 700;
            text-underline-offset: .2rem;
        }

        .password-link {
            display: block;
            margin: -.5rem 0 1.4rem;
            color: #92400e;
            font-size: .85rem;
            font-weight: 700;
            text-align: end;
            text-underline-offset: .2rem;
        }

        @media (max-width: 52rem) {
            .page {
                display: block;
            }

            .intro {
                min-height: auto;
                padding: 2rem 1.25rem 1rem;
            }

            .intro-copy {
                margin: 4rem 0 1rem;
            }

            .intro h1 {
                font-size: clamp(2.8rem, 13vw, 4.5rem);
            }

            .intro-copy > p:last-child { margin-top: 1.25rem; font-size: .95rem; }
            .intro footer { margin-top: 1.5rem; }

            .sign-in-panel {
                padding: 1rem 1.25rem 2rem;
                border-inline-start: 0;
                background: transparent;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .field input, button { transition: none; }
            button:hover { transform: none; }
        }
    </style>
</head>
<body>
    <main class="page">
        <section class="intro" aria-labelledby="page-title">
            <div class="brand">
                <form class="language-switch" method="POST" action="{{ route('locale.update', app()->getLocale() === 'ar' ? 'en' : 'ar') }}">
                    @csrf
                    <button type="submit">{{ __('auth.language') }}</button>
                </form>
                <x-moca-logo class="brand-logo" />
            </div>

            <div class="intro-copy">
                <p class="eyebrow">{{ __('auth.login.eyebrow') }}</p>
                <h1 id="page-title">{{ __('auth.login.heading') }}</h1>
                <p>{{ __('auth.login.introduction') }}</p>
            </div>

            <footer>{{ __('auth.login.authorized_only') }}</footer>
        </section>

        <section class="sign-in-panel" aria-label="{{ __('auth.login.form_label') }}">
            <div class="card">
                <h2>{{ __('auth.login.welcome') }}</h2>
                <p class="card-subtitle">{{ __('auth.login.subtitle') }}</p>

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

                <form method="POST" action="{{ route('login.store') }}">
                    @csrf

                    <div class="field">
                        <label for="login">{{ __('auth.fields.login') }}</label>
                        <input
                            id="login"
                            name="login"
                            type="text"
                            value="{{ old('login') }}"
                            dir="auto"
                            autocomplete="username"
                            required
                            autofocus
                            @error('login') aria-invalid="true" aria-describedby="login-error" @enderror
                        >
                        @error('login') <span id="login-error" class="error">{{ $message }}</span> @enderror
                    </div>

                    <div class="field">
                        <label for="password">{{ __('auth.fields.password') }}</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                        >
                        @error('password') <span id="password-error" class="error">{{ $message }}</span> @enderror
                    </div>

                    <a class="password-link" href="{{ route('password.request') }}">{{ __('auth.login.forgot_password') }}</a>

                    <label class="remember">
                        <input name="remember" type="checkbox" value="1">
                        <span>{{ __('auth.login.remember') }}</span>
                    </label>

                    <button type="submit">{{ __('auth.login.submit') }}</button>
                </form>

                <p class="admin-link">{{ __('auth.login.administrator_prompt') }} <a href="{{ url('/admin/login') }}">{{ __('auth.login.administrator_link') }}</a></p>
            </div>
        </section>
    </main>
    @if ($errors->any())
        <script>document.getElementById('validation-errors')?.focus();</script>
    @endif
</body>
</html>
