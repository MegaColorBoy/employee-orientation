<x-auth-card
    title="Reset your password"
    subtitle="Enter your email address and we will send reset instructions if the account is eligible."
>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="field">
            <label for="email">Email address</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                autocomplete="email"
                required
                autofocus
            >
        </div>

        <button type="submit">Send reset link</button>
    </form>

    <p class="back"><a href="{{ route('login') }}">Return to sign in</a></p>
</x-auth-card>
