# Contract: Ecosystem (Tenant) Resolution and Scoping

This documents the cross-cutting contract every `api-base`/`api-protected`/
`api-owner` route already inherits (`infrastructure/Http/Middleware/SetEcosystemContext.php`
→ `Infrastructure\Context\RequestContext::setEcosystemFromRequest()`), which User
Story 1's tests must verify — including the FR-012 hardening this feature adds.

## Resolution inputs (existing, unchanged)

Given `APP_NAME_REQUEST_HEADER=<app>` (config `app.app_name_request_header`), a
request may identify its ecosystem via, in this priority order:

1. Header `x-<app>-ecosystem-id: <int>`
2. Header `x-<app>-ecosystem-name: <string>` (or, as a fallback, the same key as a
   request body/query input — existing behavior, unchanged)

Only one is required.

## Contract

| Given | Then |
|---|---|
| Valid `x-<app>-ecosystem-id` matching an existing `Ecosystem` | Request context's ecosystem = that Ecosystem. All ecosystem-scoped queries (`EcosystemScope`) filter to it. |
| Valid `x-<app>-ecosystem-name` matching an existing `Ecosystem` | Same as above, resolved by name. |
| Both headers absent | **Request MUST be rejected** before reaching route-handler logic (FR-012 — new behavior added by this feature; previously silently proceeded with no tenant filtering). |
| Header present but does not match any `Ecosystem` | **Request MUST be rejected** before reaching route-handler logic (already correct pre-existing behavior via `Helper::getEcosystem()` — verified during implementation, covered by a regression test). |
| Ecosystem A's header on a request carrying Ecosystem A's valid access token | Request proceeds normally, scoped to Ecosystem A. |
| Ecosystem B's header on a request carrying Ecosystem A's valid access token | MUST NOT return or mutate Ecosystem B's data using Ecosystem A's identity — either rejected outright, or scoped strictly to the single ecosystem the header names (never a union, never silently falling back to the token's ecosystem to authorize access to a different one). |

## Isolation guarantee (existing mechanism, verified — not changed)

`Infrastructure\Database\Traits\HasEcosystem` (used by `Infrastructure\Auth\User`,
and any future model in `api/<Resource>/Models/` that opts in) registers
`Infrastructure\Database\Scopes\EcosystemScope` as a global Eloquent scope:

- Every query against a model with an `ecosystem_id` column is automatically
  filtered to `ecosystem_id = RequestContext::ecosystemId()`, **provided**
  `RequestContext::hasEcosystem()` is true.
- This is why FR-012 matters: the isolation guarantee is only as strong as the
  guarantee that `RequestContext` always has *some* resolved, real ecosystem before
  any scoped query runs — a request that reaches a scoped query with no ecosystem
  resolved bypasses filtering entirely rather than filtering to "nothing."

## What tests must prove (maps to spec.md Acceptance Scenarios, User Story 1)

1. Two `Ecosystem`s (A, B) each with their own `User` fixture; a request scoped to
   A never returns/lists/updates B's `User`.
2. A valid access token from Ecosystem A combined with Ecosystem B's header does
   not grant access to Ecosystem B's data.
3. A request with no ecosystem header on a tenant-scoped endpoint is rejected
   (not silently unscoped).
4. A request with an ecosystem header naming a non-existent ecosystem is rejected
   (not silently unscoped).
