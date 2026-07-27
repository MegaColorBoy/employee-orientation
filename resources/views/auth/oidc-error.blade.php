<x-auth-card :title="__('auth.oidc.error_title')" :subtitle="__('auth.oidc.error_subtitle')">
    @if ($errors->has('oidc'))
        <p role="alert">{{ $errors->first('oidc') }}</p>
    @endif

    <p class="back"><a href="{{ url('/') }}">{{ __('auth.oidc.return_home') }}</a></p>
</x-auth-card>
