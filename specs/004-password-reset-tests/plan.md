# Implementation Plan: Automated Tests for Forgot/Reset Password

**Branch**: `004-password-reset-tests` | **Date**: 2026-07-26 | **Spec**: [spec.md](./spec.md)

**Input**: Feature specification from `/specs/004-password-reset-tests/spec.md`

## Summary

Add PHPUnit coverage for `POST /password/forgot` and `POST /password/reset`
(`Infrastructure\Auth\Controllers\PasswordResetController` →
`Infrastructure\Auth\Services\PasswordResetService`, backed by Laravel's
built-in password broker). Fixes two real defects found while grounding the
tests: `forgot()` throws `UserNotFoundException` (404) for an unknown email,
letting an unauthenticated caller enumerate registered accounts by
comparing response codes; and `ResetPasswordRequest`'s validation rules
never actually compare `password` to `password_confirmation` (the
confirmation field is `required|string` but nothing ties it to `password`),
so a mismatched confirmation is silently accepted today.

## Technical Context

**Language/Version**: PHP 8.4, Laravel 12 (unchanged)

**Primary Dependencies**: Laravel's built-in password broker
(`Illuminate\Support\Facades\Password`, table `password_resets` — already
migrated), `Mail::fake()` for intercepting
`Infrastructure\Mails\PasswordResetMail` in tests. No new dependencies.

**Storage**: Same SQLite in-memory test database and `phpunit.xml` env
established by `001-multitenancy-auth-tests`.

**Testing**: PHPUnit, `Infrastructure\Testing\TestCase`, `RefreshDatabase`,
`Mail::fake()`. Same conventions as prior features.

**Target Platform**: Unchanged.

**Project Type**: Single Laravel API project, same layout.

**Performance Goals**: N/A (test-coverage feature).

**Constraints**:
- `POST /password/forgot` and `POST /password/reset` are registered in
  `infrastructure/Auth/routes_public.php`, under the `api-base` middleware
  group — ecosystem resolution is required (per `002`'s unmodified
  contract), no auth token is required.
- `PasswordResetService::forgot()` looks up the user via
  `UserRepository::getByEmail()`, which queries the `User` model — subject
  to the existing `EcosystemScope` global scope — so the "unknown identifier
  → generic response" fix (FR-002) and the "cross-ecosystem email → no
  match" behavior (FR-003) are two faces of the same underlying, already-
  correct scoping mechanism; only the *response* needs to stop
  distinguishing them.
- `PasswordResetService::reset()` resolves the user via `user_id` (not
  email) and passes their email to `Password::broker()->reset()`, which
  internally re-resolves the user by email through the same scoped
  `EloquentUserProvider` — this feature does not change that path, only
  confirms and tests it, and adds the missing `confirmed` validation rule
  upstream of it.
- Queueing: `EmailPasswordResetChannel::send()` calls
  `Mail::to(...)->queue(...)`; `QUEUE_DRIVER=sync` in `phpunit.xml` makes
  this synchronous, but tests use `Mail::fake()` regardless so no queue
  behavior or view rendering is exercised at all (FR-007).

**Scale/Scope**: 1 new test file
(`infrastructure/Auth/Tests/PasswordResetTest.php`), 2 small production
fixes (`PasswordResetService.php`, `ResetPasswordRequest.php`).

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principle | Check | Result |
|---|---|---|
| I. API-First, No Server-Rendered Views | Pure test + two targeted fixes; `Mail::fake()` means the `emails.password-reset` Blade view is never rendered by these tests either | ✅ PASS |
| II. Multitenancy by Default (Ecosystem) | FR-003 explicitly tests that the existing `EcosystemScope` mechanism prevents cross-tenant password resets — reinforces, doesn't change, Principle II | ✅ PASS |
| III. Modular Resource Structure | New test lives in `infrastructure/Auth/Tests/`, matching the module (`infrastructure/Auth/`) that owns this flow | ✅ PASS |
| IV. Consistent Auth & Permissions | Password reset is a Passport-adjacent but broker-based flow already isolated in `Infrastructure\Auth`; no new auth mechanism introduced | ✅ PASS |
| V. Opinionated Minimalism ("Barebone") | No new dependencies; both fixes are small, targeted (one exception-handling change, one validation rule) | ✅ PASS |
| VI. Progressive Testing Discipline | Closes the last named untested auth flow | ✅ PASS |

No violations. Complexity Tracking table intentionally left empty.

*Re-checked after Phase 1 design: still no violations.*

## Project Structure

### Documentation (this feature)

```text
specs/004-password-reset-tests/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── password-reset-endpoints.md
└── tasks.md
```

### Source Code (repository root)

```text
infrastructure/Auth/
├── Services/PasswordResetService.php     # updated: FR-002 enumeration fix
├── Requests/ResetPasswordRequest.php     # updated: FR-005 confirmed rule
└── Tests/
    └── PasswordResetTest.php             # new
```

**Structure Decision**: Same colocation convention as prior features — the
new test lives inside `infrastructure/Auth/`, the module that owns
`PasswordResetController`/`PasswordResetService`.

## Complexity Tracking

*No entries — Constitution Check reported no violations requiring justification.*
