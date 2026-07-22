<x-auth-card :title="__('auth.invitation.title')" :subtitle="__('auth.invitation.subtitle')">
    <form method="POST" action="{{ route('invitation.password.store', ['token' => $token]) }}">
        @csrf

        <div class="field">
            <label for="email">{{ __('auth.fields.email') }}</label>
            <input id="email" name="email" type="email" dir="ltr" value="{{ old('email', $email) }}" autocomplete="email" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            @error('email') <span id="email-error" class="error">{{ $message }}</span> @enderror
        </div>

        <div class="field">
            <label for="password">{{ __('auth.fields.password') }}</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required autofocus @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password') <span id="password-error" class="error">{{ $message }}</span> @enderror
        </div>

        <div class="field">
            <label for="password_confirmation">{{ __('auth.fields.password_confirmation') }}</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required @error('password_confirmation') aria-invalid="true" aria-describedby="password-confirmation-error" @enderror>
            @error('password_confirmation') <span id="password-confirmation-error" class="error">{{ $message }}</span> @enderror
        </div>

        <button type="submit">{{ __('auth.invitation.submit') }}</button>
    </form>
</x-auth-card>
