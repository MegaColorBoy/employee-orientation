<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('landing.page_title') }} | {{ config('app.name') }}</title>
    <style>
        :root { color-scheme: light; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Tahoma, sans-serif; color: #26221c; background: #f5f1e8; }
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; background: radial-gradient(circle at 12% 10%, rgba(245, 158, 11, .18), transparent 30rem), linear-gradient(135deg, #faf8f2 0%, #f2eadb 100%); }
        .page { display: grid; min-height: 100vh; grid-template-columns: minmax(20rem, 1fr) minmax(29rem, 36rem); }
        .intro { display: flex; flex-direction: column; justify-content: space-between; padding: clamp(2rem, 6vw, 6rem); }
        .brand { width: min(32rem, 100%); }
        .brand-logo { display: block; width: 100%; height: auto; }
        .intro-copy { max-width: 44rem; margin: 5rem 0; }
        .eyebrow { margin: 0 0 1rem; color: #a14b08; font-size: .75rem; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; }
        .intro h1 { max-width: 12ch; margin: 0; font-family: Georgia, "Times New Roman", serif; font-size: clamp(3rem, 6vw, 5.75rem); font-weight: 500; letter-spacing: -.045em; line-height: .98; }
        .intro-copy > p:last-child { max-width: 37rem; margin: 1.75rem 0 0; color: #6b6257; font-size: 1.05rem; line-height: 1.75; }
        .intro footer { color: #665d52; font-size: .8rem; }
        .access-panel { display: flex; align-items: center; padding: clamp(1.25rem, 4vw, 3rem); border-inline-start: 1px solid rgba(120, 94, 61, .15); background: rgba(255, 255, 255, .76); backdrop-filter: blur(1rem); }
        .card { width: 100%; padding: clamp(1.75rem, 4vw, 3rem); border: 1px solid #e7dfd2; border-radius: 1.5rem; background: #fff; box-shadow: 0 1.5rem 4rem rgba(76, 59, 39, .12); }
        .card-top { display: flex; align-items: start; justify-content: space-between; gap: 1rem; }
        .card h2 { margin: 0; font-family: Georgia, "Times New Roman", serif; font-size: 2rem; font-weight: 500; letter-spacing: -.025em; }
        .card-subtitle { margin: .6rem 0 2rem; color: #756b5f; line-height: 1.55; }
        .language-button { flex: none; padding: .55rem .75rem; border: 1px solid #d8d0c4; border-radius: .65rem; color: #7c3b0b; background: #fdfcf9; font: inherit; font-size: .82rem; font-weight: 750; cursor: pointer; }
        .language-button:hover { border-color: #c17a3e; background: #fff8ee; }
        .workspace { padding: 1.2rem; border: 1px solid #e5ddd1; border-radius: 1rem; background: #fdfcf9; }
        .workspace + .workspace { margin-top: 1rem; }
        .workspace-label { display: flex; align-items: center; gap: .7rem; margin: 0; color: #332c24; font-weight: 800; }
        .workspace-label::before { width: .65rem; height: .65rem; border-radius: 999px; background: #b45309; content: ""; }
        .workspace.admin .workspace-label::before { background: #1f497d; }
        .workspace p { margin: .6rem 0 1rem; color: #756b5f; font-size: .9rem; line-height: 1.55; }
        .access-link { display: flex; align-items: center; justify-content: space-between; gap: 1rem; min-height: 3rem; padding: .7rem 1rem; border-radius: .75rem; color: #fff; background: #a84b08; font-weight: 750; text-decoration: none; box-shadow: 0 .55rem 1.2rem rgba(146, 64, 14, .17); }
        .workspace.admin .access-link { background: #1f497d; box-shadow: 0 .55rem 1.2rem rgba(31, 73, 125, .17); }
        .access-link::after { font-size: 1.1rem; content: "→"; }
        [dir="rtl"] .access-link::after { content: "←"; }
        .access-link:hover { filter: brightness(.92); transform: translateY(-1px); }
        .access-link:focus-visible, .language-button:focus-visible { outline: .2rem solid #1f497d; outline-offset: .18rem; }
        @media (max-width: 54rem) {
            .page { display: block; }
            .intro { min-height: auto; padding: 2rem 1.25rem 1rem; }
            .intro-copy { margin: 4rem 0 1rem; }
            .intro h1 { font-size: clamp(2.8rem, 13vw, 4.5rem); }
            .intro-copy > p:last-child { margin-top: 1.25rem; font-size: .95rem; }
            .intro footer { margin-top: 1.5rem; }
            .access-panel { padding: 1rem 1.25rem 2rem; border-inline-start: 0; background: transparent; }
        }
        @media (prefers-reduced-motion: reduce) {
            .access-link { transform: none !important; }
        }
    </style>
</head>
<body>
    <main class="page">
        <section class="intro" aria-labelledby="page-title">
            <div class="brand">
                <x-moca-logo class="brand-logo" />
            </div>

            <div class="intro-copy">
                <p class="eyebrow">{{ __('landing.eyebrow') }}</p>
                <h1 id="page-title">{{ __('landing.heading') }}</h1>
                <p>{{ __('landing.introduction') }}</p>
            </div>

            <footer>{{ __('landing.authorized_only') }}</footer>
        </section>

        <section class="access-panel" aria-labelledby="access-heading">
            <div class="card">
                <div class="card-top">
                    <div>
                        <h2 id="access-heading">{{ __('landing.access.heading') }}</h2>
                        <p class="card-subtitle">{{ __('landing.access.introduction') }}</p>
                    </div>
                    <form method="POST" action="{{ route('locale.update', app()->getLocale() === 'ar' ? 'en' : 'ar') }}">
                        @csrf
                        <button class="language-button" type="submit">{{ __('landing.language') }}</button>
                    </form>
                </div>

                <article class="workspace">
                    <h3 class="workspace-label">{{ __('landing.representative.title') }}</h3>
                    <p>{{ __('landing.representative.description') }}</p>
                    <a class="access-link" href="{{ app(\App\Support\Oidc\OidcAvailability::class)->isAvailable() ? route('oidc.redirect') : route('login') }}">{{ __('landing.representative.action') }}</a>
                </article>

                <article class="workspace admin">
                    <h3 class="workspace-label">{{ __('landing.administrator.title') }}</h3>
                    <p>{{ __('landing.administrator.description') }}</p>
                    <a class="access-link" href="{{ app(\App\Support\Oidc\OidcAvailability::class)->isAvailable() ? route('oidc.redirect') : route('filament.admin.auth.login') }}">{{ __('landing.administrator.action') }}</a>
                </article>
            </div>
        </section>
    </main>
</body>
</html>
