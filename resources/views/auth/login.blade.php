<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in | {{ config('app.name') }}</title>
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
            display: inline-flex;
            align-items: center;
            gap: .75rem;
            font-size: .875rem;
            font-weight: 750;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        .brand-mark {
            display: grid;
            width: 2.5rem;
            height: 2.5rem;
            place-items: center;
            border-radius: .75rem;
            color: #fff;
            background: #b45309;
            box-shadow: 0 .6rem 1.5rem rgba(146, 64, 14, .22);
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
            color: #81776a;
            font-size: .8rem;
        }

        .sign-in-panel {
            display: flex;
            align-items: center;
            padding: clamp(1.25rem, 4vw, 3rem);
            border-left: 1px solid rgba(120, 94, 61, .15);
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
            border: 1px solid #d8d0c4;
            border-radius: .75rem;
            color: #29241e;
            background: #fdfcf9;
            font: inherit;
            transition: border-color .15s, box-shadow .15s, background .15s;
        }

        .field input:focus {
            border-color: #d97706;
            outline: none;
            background: #fff;
            box-shadow: 0 0 0 .22rem rgba(245, 158, 11, .16);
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
            outline: .2rem solid rgba(245, 158, 11, .35);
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
            text-align: right;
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

            .intro-copy > p:last-child,
            .intro footer {
                display: none;
            }

            .sign-in-panel {
                padding: 1rem 1.25rem 2rem;
                border-left: 0;
                background: transparent;
            }
        }
    </style>
</head>
<body>
    <main class="page">
        <section class="intro" aria-labelledby="page-title">
            <div class="brand">
                <span class="brand-mark" aria-hidden="true">EO</span>
                <span>{{ config('app.name') }}</span>
            </div>

            <div class="intro-copy">
                <p class="eyebrow">Employee orientation</p>
                <h1 id="page-title">A confident start begins here.</h1>
                <p>Access your orientation workspace, coordinate programme details, and help every new colleague feel prepared.</p>
            </div>

            <footer>Authorized personnel only</footer>
        </section>

        <section class="sign-in-panel" aria-label="Sign in form">
            <div class="card">
                <h2>Welcome back</h2>
                <p class="card-subtitle">Enter your account details to continue.</p>

                @if ($errors->any())
                    <div class="alert" role="alert">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.store') }}">
                    @csrf

                    <div class="field">
                        <label for="login">Username or email address</label>
                        <input
                            id="login"
                            name="login"
                            type="text"
                            value="{{ old('login') }}"
                            autocomplete="username"
                            required
                            autofocus
                        >
                    </div>

                    <div class="field">
                        <label for="password">Password</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                        >
                    </div>

                    <a class="password-link" href="{{ route('password.request') }}">Forgot your password?</a>

                    <label class="remember">
                        <input name="remember" type="checkbox" value="1">
                        <span>Keep me signed in</span>
                    </label>

                    <button type="submit">Sign in</button>
                </form>

                <p class="admin-link">Programme administrator? <a href="{{ url('/admin/login') }}">Use the admin sign-in</a></p>
            </div>
        </section>
    </main>
</body>
</html>
