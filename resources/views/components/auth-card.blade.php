@props(['title', 'subtitle'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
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
            width: min(30rem, 100%);
            padding: clamp(1.75rem, 6vw, 3rem);
            border: 1px solid #e7dfd2;
            border-radius: 1.5rem;
            background: #fff;
            box-shadow: 0 1.5rem 4rem rgba(76, 59, 39, .12);
        }
        .mark {
            display: grid;
            width: 2.75rem;
            height: 2.75rem;
            margin-bottom: 2rem;
            place-items: center;
            border-radius: .8rem;
            color: #fff;
            background: #b45309;
            font-size: .75rem;
            font-weight: 800;
        }
        h1 { margin: 0; font-family: Georgia, serif; font-size: 2rem; font-weight: 500; }
        .subtitle { margin: .65rem 0 2rem; color: #756b5f; line-height: 1.55; }
        .status, .alert { margin-bottom: 1.25rem; padding: .9rem 1rem; border-radius: .75rem; font-size: .875rem; }
        .status { border: 1px solid #bbf7d0; color: #166534; background: #f0fdf4; }
        .alert { border: 1px solid #fecaca; color: #991b1b; background: #fef2f2; }
        .field { margin-bottom: 1.25rem; }
        label { display: block; margin-bottom: .5rem; font-size: .875rem; font-weight: 700; }
        input {
            width: 100%; min-height: 3.1rem; padding: .75rem .9rem; border: 1px solid #d8d0c4;
            border-radius: .75rem; color: #29241e; background: #fdfcf9; font: inherit;
        }
        input:focus { border-color: #d97706; outline: 0; box-shadow: 0 0 0 .22rem rgba(245, 158, 11, .16); }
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
        <div class="mark" aria-hidden="true">EO</div>
        <h1>{{ $title }}</h1>
        <p class="subtitle">{{ $subtitle }}</p>

        @if (session('status'))
            <div class="status" role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert" role="alert">{{ $errors->first() }}</div>
        @endif

        {{ $slot }}
    </main>
</body>
</html>
