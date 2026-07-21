<x-auth-card title="Choose a new password" subtitle="Use a strong password that you do not reuse elsewhere.">
    <form method="POST" action="{{ route('password.update') }}">
        @csrf

        <input name="token" type="hidden" value="{{ $request->route('token') }}">

        <div class="field">
            <label for="email">Email address</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $request->email) }}"
                autocomplete="email"
                required
            >
        </div>

        <div class="field">
            <label for="password">New password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required autofocus>
        </div>

        <div class="field">
            <label for="password_confirmation">Confirm new password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        </div>

        <button type="submit">Reset password</button>
    </form>
</x-auth-card>
