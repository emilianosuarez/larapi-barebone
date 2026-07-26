# Contract: Authentication Endpoints

These endpoints already exist (`infrastructure/Auth/Controllers/LoginController.php`,
`infrastructure/Auth/routes_public.php` / `routes_protected.php`). This document
fixes the contract the new tests (User Story 2) must verify — it is a
specification of expected behavior, not new API surface.

## `POST /api/login`
Middleware: `api-base` (ecosystem resolution required, no auth required)

**Request**
```json
{ "email": "user@example.com", "password": "plaintext" }
```
Headers: `x-<app>-ecosystem-id` or `x-<app>-ecosystem-name` (required — see
`ecosystem-scoping.md`)

**Success — 200**
```json
{
  "token_type": "Bearer",
  "access_token": "<jwt>",
  "refresh_token": "<opaque>",
  "expires_in": <seconds>,
  "ecosystem_id": <int>
}
```
- `ecosystem_id` MUST equal the ecosystem resolved from the request header.
- A `refreshToken` cookie MUST be set (`HttpOnly`, 10-day lifetime).

**Failure — 401** when:
- Email does not exist for the resolved ecosystem, or exists only in a *different*
  ecosystem than the one resolved from the header (cross-tenant credential guessing
  MUST NOT succeed).
- Password is incorrect.
- No token is issued in either case; response body MUST NOT distinguish "unknown
  email" from "wrong password" (existing `InvalidCredentialsException` behavior).

**Failure — reject before controller** when:
- Ecosystem cannot be resolved (missing/invalid header) — see FR-012 /
  `ecosystem-scoping.md`. Login MUST NOT proceed with an ambiguous or absent
  tenant.

## `POST /api/login/refresh`
Middleware: `api-base`

**Request**: no body; relies on the `refreshToken` cookie set by `/login`.

**Success — 200**: same shape as `/login`'s success response, with a **new**
`access_token` (and, per existing `LoginProxy::proxy()` behavior, a re-issued
`refresh_token`/cookie).

**Failure — 401** when:
- No `refreshToken` cookie present.
- Refresh token is invalid, expired, or already revoked/used.
- No new access token is issued.

## `POST /api/logout`
Middleware: `api-protected` (requires a valid `Authorization: Bearer <token>`)

**Success — 204**, no body.
- The access token used MUST be revoked (`oauth_access_tokens.revoked = true` /
  token deleted per Passport's `revoke()`).
- Its associated refresh token MUST be revoked
  (`oauth_refresh_tokens.revoked = true`, set directly by `LoginProxy::logout()`).
- The `refreshToken` cookie MUST be cleared.

**Post-condition (cross-cutting, tested via a follow-up request)**:
- Re-using the now-revoked access token on any `api-protected` endpoint MUST fail
  authentication (401), not succeed.
- Attempting `/login/refresh` with the now-revoked refresh token MUST fail (401),
  not issue a new access token.

## Out of scope for this contract
- `POST /password/forgot`, `POST /password/reset` (separate, pre-existing feature;
  not part of spec.md's scope).
