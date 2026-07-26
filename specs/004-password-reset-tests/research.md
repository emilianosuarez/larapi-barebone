# Research: Automated Tests for Forgot/Reset Password

## R1. The `/password/forgot` enumeration leak

- **Decision**: Fix `PasswordResetService::forgot()` to return the same
  generic, successful response whether or not the identifier matches a
  user, instead of throwing `Api\Users\Exceptions\UserNotFoundException`
  (404) for an unknown one.
- **Rationale**: Read `infrastructure/Auth/Services/PasswordResetService.php`:
  ```php
  $user = $this->userRepository->getByEmail($identifier);
  if (!$user) {
      throw new UserNotFoundException();
  }
  ```
  This is the textbook password-reset user-enumeration anti-pattern: an
  unauthenticated caller can distinguish "this email has an account" (200)
  from "it doesn't" (404) with a single request, no rate limiting or
  security-relevant behavior change required to exploit it. The fix: when
  no user matches, skip the token-creation/notification step and return the
  identical response shape (`{'identifier' => ..., 'status' => 'OK'}`, same
  200 status) as the real case.

## R2. `/password/reset`'s missing `confirmed` validation rule

- **Decision**: Add the `confirmed` rule to `password` in
  `Infrastructure\Auth\Requests\ResetPasswordRequest`:
  `'password' => 'required|string|confirmed'`.
- **Rationale**: Read `infrastructure/Auth/Requests/ResetPasswordRequest.php`:
  ```php
  'password' => 'required|string',
  'password_confirmation' => 'required|string',
  ```
  Laravel's `confirmed` rule is exactly what ties a field to its
  `{field}_confirmation` counterpart; without it, `password_confirmation`
  is validated for presence/type only and its *value* is never compared to
  `password` anywhere in the current code — `PasswordResetService::reset()`
  reads `$request->password` and passes it straight to the broker's reset
  callback, never touching `password_confirmation` again. A caller can
  submit any `password_confirmation` value (including one that doesn't
  match) and the reset proceeds. Standard Laravel convention (`confirmed`)
  is the minimal fix — no custom validation logic needed.

## R3. Ecosystem scoping of the reset flow (no fix needed, confirmed by tracing)

- **Decision**: No production code change here — traced the actual code
  path to confirm the existing `EcosystemScope` mechanism already protects
  this flow correctly, and wrote a test to lock that in (FR-003).
- **Rationale**: `PasswordResetService::forgot()` calls
  `UserRepository::getByEmail()` → `User::where('email', ...)->first()` —
  the `User` model's `EcosystemScope` global scope (from `001`'s research)
  automatically filters this to the request's resolved Ecosystem. So a
  `forgot` request scoped to Ecosystem B, given an email that only exists
  under Ecosystem A, finds no user — correctly indistinguishable (after
  R1's fix) from "no such email at all." `PasswordResetService::reset()`
  resolves the user via `user_id` (also scoped, so a `user_id` from a
  different Ecosystem 404s per the existing, unchanged behavior — see
  spec.md Edge Cases) and hands the broker `$user->email`; Laravel's
  `PasswordBroker::getUser()` re-resolves via the app's default
  `EloquentUserProvider`, which queries the same scoped `User` model —
  consistent with the request's Ecosystem throughout. No gap found.

## R4. Test approach for the dispatched notification

- **Decision**: Use `Illuminate\Support\Facades\Mail::fake()` and assert via
  `Mail::assertQueued(PasswordResetMail::class, ...)` /
  `Mail::assertNothingQueued()`, rather than a real mail transport or
  inspecting the queue.
- **Rationale**: `EmailPasswordResetChannel::send()` calls
  `Mail::to($user->email)->locale($locale)->queue(new PasswordResetMail(...))`.
  `Mail::fake()` intercepts at the facade level before any transport or
  Blade view rendering happens, so the test doesn't depend on
  `resources/views/emails/password-reset.blade.php` existing or SMTP
  configuration — consistent with FR-007 and with this skeleton's
  API-first orientation (Constitution Principle I: views aren't a tested
  concern here).

## R5. Reused test infrastructure

- **Decision**: No new shared trait needed. Tests use
  `Api\Ecosystems\Models\Ecosystem::factory()`, `Api\Users\Models\User::factory()`,
  and `Database\Factories\UserFactory::DEFAULT_PASSWORD`, all established by
  `001-multitenancy-auth-tests`, plus the login flow (already-tested
  `POST /api/login`) to verify FR-004's "new password works, old one
  doesn't" outcome — no `SetsUpPassportOAuthClient` needed for the
  forgot/reset endpoints themselves (they don't require a Bearer token),
  but it IS needed for the login-based verification step in User Story 2's
  test, which does need Passport's OAuth client bootstrapped.
