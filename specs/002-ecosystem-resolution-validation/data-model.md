# Data Model: Improve Ecosystem Resolution and Validation

This feature adds no new persisted entities or schema changes. It introduces
one exception type hierarchy and documents the corrected decision table for
an existing runtime concept (ecosystem resolution failure).

## Existing Entities (unchanged)

### Ecosystem
Unchanged from `001-multitenancy-auth-tests`'s data-model.md — `id` (PK),
`name` (unique), plus branding/config fields not relevant here. This feature
does not add fields or resolution mechanisms (the existing `hostname` field
remains unused for resolution, per spec.md's non-goals).

## New Type: EcosystemResolutionException family

Not a persisted entity — a PHP exception type hierarchy under
`Infrastructure\Context\Exceptions`.

| Type | Kind | Extends | HTTP Status | Thrown when |
|---|---|---|---|---|
| `EcosystemResolutionException` | interface | — | — | Marker only; never thrown directly |
| `MissingEcosystemIdentifierException` | class | `BadRequestHttpException` | 400 | Neither `ecosystem-id` nor `ecosystem-name` present (or both present but empty) |
| `InvalidEcosystemIdentifierException` | class | `BadRequestHttpException` | 400 | `ecosystem-id` present and non-empty, but not composed only of digits |
| `UnknownEcosystemException` | class | `NotFoundHttpException` | 404 | A well-formed `ecosystem-id`, or any `ecosystem-name`, does not match an existing `Ecosystem` row |

All three concrete classes `implements EcosystemResolutionException`.
`Api\Ecosystems\Exceptions\EcosystemNotFoundException` (CRUD-facing, used by
`EcosystemService` for `GET/PATCH/DELETE /ecosystems/{id}`) is explicitly
**not** part of this family (FR-006) and is unmodified by this feature.

## Resolution Decision Table (supersedes the prior feature's simplified version)

| `ecosystem-id` header | `ecosystem-name` header | Outcome |
|---|---|---|
| absent/empty | absent/empty | `MissingEcosystemIdentifierException` → 400 |
| non-digits (e.g. `"abc"`, `"-1"`, `"1.5"`) | (irrelevant — id checked first) | `InvalidEcosystemIdentifierException` → 400 |
| digits only, no matching `Ecosystem` row (e.g. `"999999"`, `"0"`) | (irrelevant) | `UnknownEcosystemException` → 404 |
| digits only, matches an `Ecosystem` row | (irrelevant) | Resolved normally (unchanged) |
| absent/empty | present, non-empty, no matching `Ecosystem` row | `UnknownEcosystemException` → 404 |
| absent/empty | present, non-empty, matches an `Ecosystem` row | Resolved normally (unchanged) |

`ecosystem-id` is always checked before `ecosystem-name` (existing
precedence, unchanged per spec.md's Edge Cases).
