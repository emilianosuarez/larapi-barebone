# Data Model: Automated Tests for Forgot/Reset Password

No schema changes. Documents the existing entities exercised and the two
corrected behaviors (FR-002, FR-005).

## Existing Entities (unchanged)

### Password reset token (`password_resets` table)
Columns: `email`, `token`, `created_at` (standard Laravel password-broker
schema, `expire => 60` minutes per `config('auth.passwords.users.expire')`).
Not a model — managed entirely by `Illuminate\Support\Facades\Password`.

### User
Unchanged. `PasswordResetService::forgot()` resolves by email (scoped by
`EcosystemScope`); `reset()` resolves by `user_id` (also scoped).

## Corrected Behavior (FR-002 — response no longer distinguishes user existence)

| Input | Current behavior | Required behavior |
|---|---|---|
| `identifier` matches an existing user (in the request's Ecosystem) | 200, `{"identifier":..., "status":"OK"}`, notification dispatched | Unchanged |
| `identifier` matches no user (wrong Ecosystem or truly nonexistent) | 404 `UserNotFoundException` — leaks non-existence | 200, identical shape to the success case, no notification dispatched |

## Corrected Behavior (FR-005 — password confirmation now enforced)

| Input | Current behavior | Required behavior |
|---|---|---|
| `password` and `password_confirmation` match | Reset proceeds | Unchanged |
| `password` and `password_confirmation` differ | Reset proceeds anyway (bug — `password_confirmation`'s value is never checked) | `422` validation error; password unchanged |

## Flow (what User Story 2's happy-path test asserts end to end)

```
POST /password/forgot {identifier: email}
    → token created (Password::broker()->createToken)
    → PasswordResetMail dispatched (intercepted via Mail::fake())
    → test extracts the token from the faked mailable

POST /password/reset {user_id, token, password, password_confirmation}
    → Password::broker()->reset() validates token + email match
    → password updated (Hash::make)

POST /api/login {email, password: <new password>}
    → succeeds (proves the change took effect)
POST /api/login {email, password: <old password>}
    → 401 (proves the old password no longer works)
```
