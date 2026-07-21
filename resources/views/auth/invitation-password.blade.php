<x-auth-card title="Set your password" subtitle="Complete your account setup by choosing a secure password.">
    <form method="POST" action="{{ route('invitation.password.store', ['token' => $token]) }}">
        @csrf

        <div class="field">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required>
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="new-password" required autofocus>
        </div>

        <div class="field">
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        </div>

        <button type="submit">Set password</button>
    </form>
</x-auth-card>
