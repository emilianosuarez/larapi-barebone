<!DOCTYPE html>
<html>
<body>
    <p>{{ __('password_reset.intro') }}</p>

    <p>{{ __('password_reset.code') }}</p>

    <h2>{{ $token }}</h2>

    <a href="{{ config('app.frontend_url') }}/password/reset/{{ $token }}/{{ $userId }}">
    {{ __('password_reset.reset_password') }}
    </a>
    <p>
        {{ __('password_reset.expires', ['minutes' => $expiresMinutes]) }}
    </p>

    <p>{{ __('password_reset.ignore') }}</p>
</body>
</html>