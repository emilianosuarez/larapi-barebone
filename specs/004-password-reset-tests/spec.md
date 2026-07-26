# Feature Specification: Automated Tests for Forgot/Reset Password

**Feature Branch**: `004-password-reset-tests`

**Created**: 2026-07-26

**Status**: Draft

**Input**: User description: "Add automated test coverage for the forgot-password / reset-password flow (POST /password/forgot, POST /password/reset) — the last untested auth flow in the skeleton, added in the 'forgot and reset password' commit with zero tests today."

## User Scenarios & Testing *(mandatory)*

<!--
  The "user" is, as with the prior three features, a maintainer of this
  skeleton. The value delivered is confidence that a user who forgets their
  password can recover their account, that the recovery mechanism can't be
  abused to enumerate valid accounts or bypass password confirmation, and
  that it respects the same per-Ecosystem tenant boundary as everything
  else in this skeleton.
-->

### User Story 1 - Trust that requesting a reset works, without leaking who has an account (Priority: P1)

A user who forgets their password submits their email to request a reset.
The system must dispatch a reset notification when the email belongs to a
real account, and — this is the part with no coverage or enforcement today —
must respond identically whether or not the email belongs to an account, so
the endpoint cannot be used to discover which emails are registered.

**Why this priority**: The functional part (does a reset request work at
all) is the core of the feature; the non-enumeration part is a real,
currently-unenforced security property of a public, unauthenticated
endpoint — the highest-risk gap in this flow.

**Independent Test**: Can be fully tested by calling `POST /password/forgot`
twice — once with a real user's email, once with a fictitious one — and
confirming both produce the same response shape and status code, while only
the real one dispatches a notification.

**Acceptance Scenarios**:

1. **Given** an existing user's email, **When** a reset is requested,
   **Then** the response is a successful, generic acknowledgement, and a
   password-reset notification is dispatched to that user carrying a token.
2. **Given** an email that matches no user, **When** a reset is requested,
   **Then** the response has the same status code and shape as Scenario 1,
   and no notification is dispatched.
3. **Given** an existing user's email but a request scoped to a different
   Ecosystem than that user belongs to, **When** a reset is requested,
   **Then** it is treated the same as Scenario 2 (no match in *this*
   Ecosystem) — no cross-tenant reset is possible even if the same email
   exists in another Ecosystem.

---

### User Story 2 - Trust that completing a reset actually changes the password, safely (Priority: P2)

A user who received a reset token submits it, along with a new password, to
`POST /password/reset`. The system must apply the new password only for a
valid, matching, unexpired token, must reject a mismatched password
confirmation (unenforced today — the field is required but never compared
to the password), and must reject invalid or already-used tokens.

**Why this priority**: This is the completion half of User Story 1's flow;
slightly lower priority because a bug here is a functional failure, not a
silent enumeration/bypass risk the way User Story 1's gaps are.

**Independent Test**: Can be fully tested by requesting a token, then
completing the reset with it, and confirming the account's password
actually changed (old password stops working, new one works) — independent
of the request-side behavior in User Story 1.

**Acceptance Scenarios**:

1. **Given** a valid, unexpired reset token for a user, **When** a matching
   new password and confirmation are submitted, **Then** the response is
   successful, and the user can subsequently log in with the new password
   but not the old one.
2. **Given** a reset request whose `password` and `password_confirmation`
   do not match, **When** submitted, **Then** the request is rejected as a
   validation error and the password is not changed.
3. **Given** an invalid or unknown token, **When** a reset is attempted,
   **Then** the request is rejected and the password is not changed.
4. **Given** a token that has already been successfully used once, **When**
   it is used again, **Then** the second attempt is rejected and the
   password from the first, successful reset remains in effect.

---

### Edge Cases

- What happens when `/password/forgot` is called with no ecosystem header at
  all? Rejected the same way every other ecosystem-scoped endpoint is
  (per `002-ecosystem-resolution-validation`'s existing, unmodified
  contract) — this feature does not change ecosystem resolution itself.
- What happens when a reset is requested for an inactive user (`active =
  false`)? Out of scope for this feature's fixes — tested and documented as
  existing behavior (a token is still issued today; changing that would be
  a separate, deliberate feature, not a test-coverage fix).
- What happens to `POST /password/reset` when the given `user_id` matches no
  user at all (as opposed to a bad token)? Existing behavior (`404`) is
  tested and left as-is — a non-existent numeric id is a much weaker
  enumeration signal than a rejected email (Scenario User Story 1), and
  completing a reset already requires possessing a valid token regardless,
  so fixing this specific asymmetry is out of scope for this feature.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The test suite MUST verify that requesting a reset for an
  existing user's email dispatches a password-reset notification carrying a
  token, and returns a successful, generic response.
- **FR-002**: Requesting a reset for an email that matches no user MUST
  return the same status code and response shape as FR-001's success case,
  and MUST NOT dispatch any notification. The current behavior (a `404`
  distinguishing "no such user") MUST be fixed as part of this feature —
  consistent with how prior features (001-003) each closed the concrete
  defect their tests exposed.
- **FR-003**: Requesting a reset for an email that belongs to a user in a
  different Ecosystem than the one resolved for the request MUST be treated
  as "no match" (per FR-002), not as a cross-tenant reset.
- **FR-004**: The test suite MUST verify that completing a reset with a
  valid token and matching password/confirmation changes the user's
  password, invalidating the old password and validating the new one on a
  subsequent login.
- **FR-005**: Completing a reset with a `password` and `password_confirmation`
  that do not match MUST be rejected as a validation error before any
  password change occurs. The current gap (the confirmation field is
  required but never compared to the password) MUST be fixed as part of
  this feature.
- **FR-006**: Completing a reset with an invalid, unknown, or already-used
  token MUST be rejected, and MUST NOT change the password.
- **FR-007**: None of the above tests may depend on a real mail
  transport/queue worker — the test suite intercepts dispatched
  notifications directly.

### Key Entities

- **Password reset token**: An opaque, single-use, time-limited token tied
  to a user's email (Laravel's built-in password broker, table
  `password_resets`), unchanged by this feature.
- **User**: Already covered by prior features; this feature adds coverage
  for the password-recovery path specifically.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 100% of the acceptance scenarios listed under User Stories 1-2
  are covered by an automated, passing test.
- **SC-002**: `POST /password/forgot` responses are indistinguishable
  (status code and shape) between an existing and a nonexistent email,
  verified by an automated test — the endpoint can no longer be used to
  enumerate accounts.
- **SC-003**: Existing automated coverage from the prior three features
  continues to pass unmodified, confirming no regression.
- **SC-004**: The full test suite (existing plus this feature's additions)
  completes in under 2 minutes on a typical development machine.

## Assumptions

- Tests use the same PHPUnit/factory/in-memory-SQLite infrastructure
  established by `001-multitenancy-auth-tests`, plus `Mail::fake()` to
  intercept the dispatched `Infrastructure\Mails\PasswordResetMail`
  notification without a real mail transport.
- FR-002's fix is scoped to exactly the "unknown identifier" path of
  `/password/forgot`; the analogous `/password/reset` "unknown user_id"
  asymmetry (see Edge Cases) is explicitly not changed by this feature.
- FR-005's fix is scoped to adding the missing `confirmed` validation rule
  to `password` in `Infrastructure\Auth\Requests\ResetPasswordRequest`; no
  broader password-policy rules (length, complexity) are introduced — that
  would be a separate feature.
