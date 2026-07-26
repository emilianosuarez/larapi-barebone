# Contract: Forgot/Reset Password Endpoints

These endpoints already exist. This documents the contract this feature's
tests verify, including the two corrections (FR-002, FR-005).

## `POST /password/forgot`
Middleware: `api-base` (ecosystem resolution required, no auth)

**Request**: `{"identifier": "<email>", "channel": "email"}` (`channel`
optional, defaults to `email`)

**Response — always, regardless of whether `identifier` matches a user**:
`200` — `{"identifier": "<echoed identifier>", "status": "OK"}`

- If `identifier` matches a user in the request's resolved Ecosystem: a
  `PasswordResetMail` is dispatched (via `Mail::to()->queue()`) carrying a
  fresh token tied to that user's email.
- If it matches no user in this Ecosystem (including "exists, but under a
  different Ecosystem"): nothing is dispatched, but the response is
  identical to the success case (FR-002 fix).

## `POST /password/reset`
Middleware: `api-base`

**Request**: `{"user_id": <int>, "token": "<token>", "password": "<new>", "password_confirmation": "<new>"}`

**Success — `200`**: `{"status": "password_reset"}`. The user's password is
updated; subsequent logins must use the new password.

**Failure — `422`** when:
- `password` and `password_confirmation` don't match (FR-005 fix — a
  standard Laravel validation error response, before the broker is ever
  consulted).
- The token is invalid, unknown, expired, or already used (existing
  behavior: `{"message": "Invalid or expired token"}`).

**Failure — `404`** (existing, unchanged — out of scope, see spec.md Edge
Cases) when `user_id` matches no user in the request's resolved Ecosystem.

## What User Story 1's tests must prove

1. Existing email → 200, generic body, notification dispatched with a
   token.
2. Nonexistent email → 200, **same** generic body, no notification.
3. Email that exists only under a different Ecosystem → same as (2).

## What User Story 2's tests must prove

1. Valid token + matching password/confirmation → 200; new password works
   on login, old one doesn't.
2. Mismatched password/confirmation → 422; password unchanged (verify via a
   login attempt with the original password still succeeding).
3. Invalid/unknown token → rejected; password unchanged.
4. Reusing an already-consumed token → rejected on the second attempt; the
   password from the first, successful reset remains in effect.
