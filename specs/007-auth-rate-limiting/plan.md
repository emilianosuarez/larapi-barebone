# Implementation Plan: Rate Limit Authentication Endpoints

**Branch**: `007-auth-rate-limiting` | **Date**: 2026-07-28 | **Spec**: [spec.md](./spec.md)

**Input**: Feature specification from `/specs/007-auth-rate-limiting/spec.md`

## Summary

Add three new named rate limiters (`login`, `password-forgot`,
`password-reset`) alongside the existing `'api'` limiter in
`Infrastructure\Http\RouteServiceProvider`, each returning two stacked
`Limit`s (a strict per-source-and-submitted-identifier limit, plus a
broader per-source limit), and apply them as route-specific
`throttle:<name>` middleware directly on `POST /login`,
`POST /password/forgot`, and `POST /password/reset` in
`infrastructure/Auth/routes_public.php`. These stack on top of (don't
replace) the existing group-level `throttle:api`, so the general 60/min cap
still applies too. No new dependencies — this is Laravel's own
`RateLimiter`/`ThrottleRequests` mechanism, already in use for the general
limiter.

## Technical Context

**Language/Version**: PHP 8.4, Laravel 12 (unchanged)

**Primary Dependencies**: None new. `Illuminate\Support\Facades\RateLimiter`,
`Illuminate\Cache\RateLimiting\Limit`, `Illuminate\Routing\Middleware\ThrottleRequests`
— all already used by the existing `'api'` limiter.

**Storage**: Rate-limit hit counts are tracked via the same cache mechanism
already backing the app (`Cache` facade, default store) — no new
infrastructure. Tests use the `array` cache driver already configured for
`testing` (`001`), deterministic and requiring no external service.

**Testing**: PHPUnit, `Infrastructure\Testing\TestCase`. New test file
exercises each endpoint's limiter by calling it more times than the
threshold allows and asserting the final call is `429`.

**Target Platform**: Unchanged.

**Project Type**: Single Laravel API project, same layout.

**Performance Goals**: N/A (security-hardening feature, not a performance
feature) — the limiters themselves add one cache read/write per request,
negligible.

**Constraints**:
- Numeric thresholds (per spec.md Assumptions, decided here): `login` —
  5/minute per (source IP + submitted email), 20/minute per source IP;
  `password-forgot` — 3/minute per (source IP + submitted identifier),
  10/minute per source IP; `password-reset` — 10/minute per source IP
  (token guessing is the weaker threat here, per spec.md User Story 3, so a
  single broader per-IP cap is sufficient rather than a two-tier scheme).
  These are standard, documented login-throttling ranges (OWASP-aligned:
  low single digits per account, low double digits per source), not
  arbitrary.
- Applied as **route-specific** middleware (`->middleware('throttle:login')`
  etc. on the individual `Route::post(...)` calls), not by changing the
  `api-base` middleware group — so every other route's behavior is
  provably untouched (spec.md FR-008), and the new limiter stacks
  additively with the existing `throttle:api` rather than replacing it.
- `POST /login/refresh` and `POST /logout` are explicitly out of scope
  (spec.md Edge Cases) — left on the general `'api'` limiter only.
- A rate-limited request is rejected by `ThrottleRequests` middleware
  itself, before the route's controller/service ever runs — this is
  Laravel's existing behavior, not something this feature has to build
  (satisfies FR-005 for free). The resulting `TooManyRequestsHttpException`
  is an `HttpException` subtype, so `Optimus\Heimdal`'s existing formatter
  (confirmed in `002`'s research) already renders it consistently — no new
  error-formatting code needed (satisfies FR-006 for free).

**Scale/Scope**: 1 file updated (`RouteServiceProvider.php` — 3 new named
limiters), 1 file updated (`infrastructure/Auth/routes_public.php` — 3
routes gain route-specific middleware), 1 new test file.

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principle | Check | Result |
|---|---|---|
| I. API-First, No Server-Rendered Views | Not touched | ✅ PASS (N/A) |
| II. Multitenancy by Default (Ecosystem) | Not touched — rate limiting here is keyed by IP/email, orthogonal to Ecosystem scoping | ✅ PASS (N/A) |
| III. Modular Resource Structure | Limiter registration stays in the existing `infrastructure/Http/RouteServiceProvider.php` (already the home of the general limiter); route middleware changes stay in `infrastructure/Auth/routes_public.php` (already the home of these routes) — no new files/layers | ✅ PASS |
| IV. Consistent Auth & Permissions | Not touched — this is request-gating, not authentication/authorization logic | ✅ PASS (N/A) |
| V. Opinionated Minimalism ("Barebone") | No new dependencies; explicitly excludes CAPTCHA/lockout/IP-reputation (spec.md Assumptions); reuses Laravel's existing rate-limiting mechanism rather than introducing a new one | ✅ PASS |
| VI. Progressive Testing Discipline | New limiting behavior gets automated tests; existing coverage re-verified unmodified | ✅ PASS |

No violations. Complexity Tracking table intentionally left empty.

*Re-checked after Phase 1 design: still no violations.*

## Project Structure

### Documentation (this feature)

```text
specs/007-auth-rate-limiting/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── auth-rate-limits.md
└── tasks.md
```

### Source Code (repository root)

```text
infrastructure/
├── Http/
│   └── RouteServiceProvider.php     # updated: 3 new named limiters
└── Auth/
    ├── routes_public.php            # updated: throttle:<name> on 3 routes
    └── Tests/
        └── AuthRateLimitingTest.php # new
```

**Structure Decision**: Same colocation convention as prior features — the
new test lives in `infrastructure/Auth/Tests/`, alongside `LoginTest.php`/
`PasswordResetTest.php`, the module that owns the endpoints being
rate-limited. No new production classes/directories — this feature is
entirely configuration of existing Laravel mechanisms already present in
`RouteServiceProvider.php`.

## Complexity Tracking

*No entries — Constitution Check reported no violations requiring justification.*
