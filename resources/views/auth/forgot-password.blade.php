<x-auth-card
    :title="__('auth.forgot.title')"
    :subtitle="__('auth.forgot.subtitle')"
>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="field">
            <label for="email">{{ __('auth.fields.email') }}</label>
            <input
                id="email"
                name="email"
                type="email"
                dir="ltr"
                value="{{ old('email') }}"
                autocomplete="email"
                required
                autofocus
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            >
            @error('email') <span id="email-error" class="error">{{ $message }}</span> @enderror
        </div>

        <button type="submit">{{ __('auth.forgot.submit') }}</button>
    </form>

    <p class="back"><a href="{{ route('login') }}">{{ __('auth.return_to_login') }}</a></p>
</x-auth-card>
