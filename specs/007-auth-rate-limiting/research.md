# Research: Rate Limit Authentication Endpoints

## R1. Exact current state — confirmed by reading, not assumed

- `infrastructure/Http/RouteServiceProvider.php` registers exactly one
  named limiter, `'api'`: `Limit::perMinute(60)->by($request->user()?->id ?: $request->ip())`.
- `infrastructure/Http/Kernel.php`'s `api-base` middleware group applies
  `throttle:api` — and `api-base` is included by both `api-protected` and
  `api-owner`, so `throttle:api` applies to every route in the application
  (confirmed in `001`'s research).
- No route anywhere has any middleware beyond what its group provides — no
  existing route-specific throttling of any kind exists in this codebase.
- `POST /login`, `POST /login/refresh`, `POST /password/forgot`,
  `POST /password/reset` are all registered in
  `infrastructure/Auth/routes_public.php` under the `api-base` group only
  (no auth required, matching their public nature).

## R2. Threshold values chosen

- **Decision**: `login` — 5/minute per (IP, submitted `email`), 20/minute
  per IP. `password-forgot` — 3/minute per (IP, submitted `identifier`),
  10/minute per IP. `password-reset` — 10/minute per IP only (no
  identifier-keyed tier).
- **Rationale**: These sit within commonly cited, reasonable ranges for
  login-throttling (low single digits per account per minute; low double
  digits per source per minute) without being so tight that a legitimate
  user who mistypes their password a few times gets blocked. `password-reset`
  gets only a per-IP tier, not a per-identifier one, because — per spec.md
  User Story 3 — the thing being guarded against is guessing a
  high-entropy token, not a low-entropy credential; the realistic risk is a
  single source hammering many token guesses, not many sources targeting
  one specific reset request.
- **Alternatives considered**: A single flat number for all three — rejected;
  `spec.md` explicitly requires each endpoint's own dedicated limit (FR-001/
  FR-003/FR-004 are separate requirements), and the three endpoints have
  different risk profiles (password guessing vs. enumeration/spam vs.
  token guessing) that don't map to one number.

## R3. Stacking, not replacing, the general limiter

- **Decision**: Apply `throttle:login`/`throttle:password-forgot`/
  `throttle:password-reset` as **additional**, route-specific middleware on
  top of the existing group-level `throttle:api` — not instead of it, and
  not by modifying `Kernel.php`'s `api-base` group.
- **Rationale**: Laravel's `ThrottleRequests` middleware supports being
  listed multiple times with different limiter names on the same route;
  each is independently enforced, and whichever is hit first rejects the
  request. Keeping the general 60/min cap in place as an outer bound, and
  adding the stricter limiter as an *additional* gate, is the smallest
  possible change — it touches only the three routes that need it
  (`infrastructure/Auth/routes_public.php`), leaving `Kernel.php` and every
  other route completely untouched (directly satisfies spec.md FR-008).
- **Alternatives considered**: Replace the general limiter's logic with a
  smarter, route-aware closure that applies different limits based on the
  current route — rejected; far more complex than necessary, and would
  make the "every other route is unchanged" guarantee (FR-008) harder to
  verify by inspection rather than easier.

## R4. Rejection happens before business logic — free, not built

- **Decision**: No code needed to satisfy spec.md FR-005 (rejected before
  credential-checking/notification/token logic runs) — this is
  `ThrottleRequests`' own, existing behavior as HTTP middleware, which by
  definition runs before the route's controller.
- **Rationale**: Confirmed by reading `Illuminate\Routing\Middleware\ThrottleRequests`
  — it either calls `$next($request)` (request proceeds) or throws
  `Illuminate\Http\Exceptions\ThrottleRequestsException` (`extends
  TooManyRequestsHttpException extends HttpException`) immediately, before
  the pipeline ever reaches route dispatch. Combined with `002`'s
  confirmation that `Optimus\Heimdal`'s formatter already handles any
  `HttpException` subtype uniformly, FR-006 (a distinguishable, standard
  "too many requests" response) is also satisfied with zero new
  error-handling code — this feature is pure configuration of mechanisms
  already proven to work elsewhere in this codebase.

## R5. Test strategy: array cache driver, fresh per test method

- **Decision**: Tests call the target endpoint one more time than the
  configured threshold allows, within a single test method, and assert the
  final call is `429` while the prior ones were not (or were legitimately
  rejected for an unrelated reason, e.g. 401 for bad credentials, distinct
  from `429`).
- **Rationale**: `phpunit.xml`'s `CACHE_DRIVER=array` (since `001`) backs
  `RateLimiter`'s hit tracking during tests; because Laravel boots a fresh
  application (and thus a fresh, empty array cache store) for every test
  *method*, rate-limit counters never leak between tests — each test starts
  at zero hits, fully deterministic, no manual reset code needed.
