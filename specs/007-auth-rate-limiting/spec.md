# Feature Specification: Rate Limit Authentication Endpoints

**Feature Branch**: `007-auth-rate-limiting`

**Created**: 2026-07-28

**Status**: Draft

**Input**: User description: "Add dedicated, stricter rate limiting to POST /api/login, POST /api/password/forgot, and POST /api/password/reset. Today every route — including these — shares one flat 60-requests-per-minute limiter (Infrastructure\Http\RouteServiceProvider's 'api' named limiter, applied via the api-base middleware group), with no extra protection on the endpoints that are actually brute-forceable: password guessing on login, email enumeration/spam on forgot-password, and reset-token guessing on reset-password. This is exploitable today, with no precondition, against any project built on this skeleton."

## User Scenarios & Testing *(mandatory)*

<!--
  The "user" is, as with prior features, a maintainer of this skeleton.
  The value: close a real, currently-exploitable gap — an attacker can
  hammer /login, /password/forgot, or /password/reset up to 60 times a
  minute today, same as any other endpoint, with no extra friction.
-->

### User Story 1 - Stop unrestricted password guessing against login (Priority: P1)

An attacker who knows (or guesses) a user's email tries many passwords in
quick succession against `POST /api/login`. Today this is limited only by
the generic 60-requests-per-minute API-wide cap — the same allowance any
normal client gets for browsing the whole API. A maintainer wants repeated
failed login attempts against the same account, from the same source, cut
off well before that.

**Why this priority**: This is the single most consequential, most directly
exploitable gap — credential guessing is the textbook attack this class of
protection exists for, and login is the highest-value target.

**Independent Test**: Can be fully tested by submitting more login attempts
than the new limit allows, from the same source, against the same email,
and confirming the excess attempts are rejected before ever reaching
credential-checking logic — independent of whether the credentials are
valid.

**Acceptance Scenarios**:

1. **Given** repeated `POST /api/login` attempts for the same email from
   the same source, **When** the count exceeds the new, stricter limit
   within the tracking window, **Then** further attempts are rejected with
   a rate-limit response (not processed as a login attempt at all).
2. **Given** a rejected, rate-limited attempt, **When** its response is
   inspected, **Then** it indicates the rate limit clearly (standard
   "too many requests" semantics), distinguishable from an invalid-credentials
   rejection.
3. **Given** requests for *different* emails from the same source, **When**
   they arrive in quick succession, **Then** a per-source cap (broader than
   the per-account one) still eventually applies, so one source can't evade
   the per-account limit by spraying many different emails.
4. **Given** the tracking window has elapsed since the limit was hit,
   **When** a new attempt is made, **Then** it is allowed again (the limit
   is a rolling/expiring window, not a permanent lockout).

---

### User Story 2 - Stop forgot-password from being hammered (Priority: P2)

An attacker (or a misbehaving client) submits many `POST /api/password/forgot`
requests in quick succession — either to spam a victim's inbox with reset
emails, or to probe which identifiers exist despite the response itself
being enumeration-safe (per `004`). This should be throttled more strictly
than the general API allowance, the same way login is.

**Why this priority**: Real, but lower-consequence than User Story 1 — the
worst outcome here is notification spam and probing friction, not account
takeover.

**Independent Test**: Can be fully tested the same way as User Story 1, but
against `/password/forgot`.

**Acceptance Scenarios**:

1. **Given** repeated `POST /api/password/forgot` requests for the same
   identifier from the same source, **When** the count exceeds the new
   limit, **Then** further attempts are rejected with a rate-limit response.
2. **Given** requests for different identifiers from the same source,
   **When** they arrive in quick succession, **Then** a broader per-source
   cap still eventually applies.

---

### User Story 3 - Stop reset-token guessing (Priority: P3)

An attacker who has somehow obtained a `user_id` (not itself secret) tries
many reset tokens against `POST /api/password/reset` hoping to guess a
valid one. The token itself is high-entropy (so this is a defense-in-depth
measure, not the primary protection), but the endpoint should still be
throttled more strictly than the general allowance.

**Why this priority**: Lowest consequence of the three — the token space is
large enough that brute-forcing it isn't practical even without this limit
— but it's the same class of endpoint and cheap to include.

**Independent Test**: Can be fully tested the same way, against
`/password/reset`.

**Acceptance Scenarios**:

1. **Given** repeated `POST /api/password/reset` requests from the same
   source, **When** the count exceeds the new limit, **Then** further
   attempts are rejected with a rate-limit response.

---

### Edge Cases

- What happens to every other endpoint in the API (not login/forgot/reset)?
  Unchanged — they continue to share the existing, general 60-requests-per-
  minute `'api'` limiter; this feature adds dedicated limiters only for the
  three identified endpoints, it does not change the general one.
- What happens to `POST /api/login/refresh` and `POST /api/logout`? Out of
  scope — a refresh token is a high-entropy secret already possessed by the
  caller (not a guessable credential the way a password or email is), and
  logout requires an already-valid access token; neither is the kind of
  guessing target this feature protects against. They continue to use the
  general limiter.
- What happens when the per-account/per-identifier limit and the broader
  per-source limit are both close to their threshold at once? Whichever is
  hit first rejects the request — both are enforced together, not one
  instead of the other (per Laravel's standard support for multiple
  simultaneous named-limiter rules).

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: `POST /api/login` MUST be rejected with a rate-limit response
  once a request count exceeds a strict, per-(source, submitted email)
  threshold within a rolling window — well below the general API allowance.
- **FR-002**: `POST /api/login` MUST also enforce a broader per-source
  threshold (independent of which email is submitted), so spraying many
  different emails from one source doesn't evade FR-001.
- **FR-003**: `POST /api/password/forgot` MUST enforce the same two-tier
  (per-identifier-and-source, and per-source) limiting as FR-001/FR-002.
- **FR-004**: `POST /api/password/reset` MUST enforce a per-source rate
  limit stricter than the general API allowance.
- **FR-005**: A rate-limited request MUST be rejected before any
  credential-checking, token-verification, or notification-dispatch logic
  runs — the limit is enforced at the request-gating layer, not inside
  business logic.
- **FR-006**: A rate-limited response MUST be distinguishable from a normal
  failure response (standard "too many requests" semantics), so a
  legitimate client can tell "I'm being throttled" from "my credentials/token
  were wrong."
- **FR-007**: The limiting window MUST expire and reset (a temporary
  slowdown, not a permanent lockout) — a source that stops long enough MUST
  be able to try again.
- **FR-008**: Every other existing endpoint's behavior under the general
  `'api'` rate limiter MUST remain unchanged.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 100% of the acceptance scenarios listed under User Stories
  1-3 are covered by an automated, passing test.
- **SC-002**: An automated test proves that exceeding the new limits on
  each of the three endpoints is rejected before the endpoint's normal
  logic (credential check / notification dispatch / token check) runs.
- **SC-003**: Existing automated coverage from features 001-006 continues
  to pass unmodified, confirming no regression to the general rate limiter
  or to any other endpoint's behavior.
- **SC-004**: The full test suite completes in under 2 minutes on a typical
  development machine, and remains deterministic across repeated runs.

## Assumptions

- Rate-limit state is tracked via Laravel's standard `RateLimiter`/`Cache`
  mechanism (the same one already backing the existing `'api'` limiter) —
  no new infrastructure or service is introduced. Tests exercise this using
  the array cache driver already configured for the `testing` environment
  (`001`), fully deterministic and requiring no external service, consistent
  with `005`'s no-service-container CI constraint.
- Specific numeric thresholds (attempts per window) are an implementation
  detail decided during planning against reasonable, documented industry
  defaults for login-throttling — not fixed here, since the exact number
  matters less than the fact that a *dedicated, stricter* limit exists at
  all versus the shared general one.
- This feature does not add CAPTCHA, account lockout, IP reputation, or any
  mechanism beyond rate limiting — those would be separate, larger features
  with their own tradeoffs (Constitution Principle V: only what's needed to
  close the identified gap).
