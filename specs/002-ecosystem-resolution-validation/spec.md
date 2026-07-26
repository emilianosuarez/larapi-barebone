# Feature Specification: Improve Ecosystem Resolution and Validation

**Feature Branch**: `002-ecosystem-resolution-validation`

**Created**: 2026-07-26

**Status**: Draft

**Input**: User description: "Improve ecosystem resolution and validation — the second README roadmap item. Hardens the existing ecosystem (tenant) resolution mechanism (x-<app>-ecosystem-id / x-<app>-ecosystem-name headers) by fixing three concrete inconsistencies found in the current code: (1) a request with no ecosystem identifier at all currently returns 404 instead of 400; (2) the 'identifier present but unknown' path throws a raw, unnamed exception instead of a consistent, named one; (3) a non-numeric ecosystem-id header silently falls through to a database lookup instead of being validated up front. No new resolution mechanisms (e.g. hostname-based), no changes to EcosystemScope filtering, no new error envelope — the existing exception formatter already produces consistent JSON for any HTTP exception."

## User Scenarios & Testing *(mandatory)*

<!--
  The "user" of this feature is a developer integrating against this API
  (whether the skeleton's own maintainers writing tests, or a consumer of an
  API built on this skeleton). The value delivered is a resolution contract
  that behaves consistently and predictably, so client code can reliably
  distinguish "I sent a malformed/incomplete request" from "I referenced a
  tenant that doesn't exist."
-->

### User Story 1 - Distinguish "malformed request" from "unknown tenant" (Priority: P1)

An API client (or a developer debugging a failing integration) needs to tell
the difference between "I forgot to send the ecosystem header" and "I sent an
ecosystem header, but it points at a tenant that doesn't exist" — today both
produce the same 404 response, hiding which mistake was actually made.

**Why this priority**: This is the core inconsistency the roadmap item names.
Getting the status code semantics right is what makes every other improvement
in this feature (and any future client-side error handling built against it)
meaningful.

**Independent Test**: Can be fully tested by sending a request with no
ecosystem header at all and confirming it now returns 400, versus sending a
request with a header naming a nonexistent ecosystem and confirming it still
returns 404.

**Acceptance Scenarios**:

1. **Given** a request to any ecosystem-scoped endpoint, **When** it carries
   neither an `ecosystem-id` nor `ecosystem-name` identifier, **Then** the
   response is `400 Bad Request`.
2. **Given** a request to any ecosystem-scoped endpoint, **When** it carries an
   `ecosystem-id` or `ecosystem-name` that does not match any existing
   ecosystem, **Then** the response is `404 Not Found`.

---

### User Story 2 - Reject malformed ecosystem-id input before it reaches the database (Priority: P2)

A client sends a syntactically invalid `ecosystem-id` (for example, a
non-numeric value). The system should reject this as a plain input-validation
problem, rather than passing it through to a database lookup whose behavior
for a type-mismatched value is not guaranteed to be identical across the
different database engines this skeleton supports.

**Why this priority**: Lower risk than User Story 1 (the current behavior
already happens to reject these requests on the tested database engine), but
it closes a portability gap and makes the failure reason explicit rather than
incidental.

**Independent Test**: Can be fully tested by sending a request with a
non-numeric `ecosystem-id` header value and confirming it is rejected as a 400
without depending on how the configured database engine happens to compare a
string to an integer column.

**Acceptance Scenarios**:

1. **Given** a request carrying an `ecosystem-id` header whose value is not a
   valid positive integer (e.g. `"abc"`, `"-1"`, `"1.5"`), **When** the request
   reaches ecosystem resolution, **Then** the response is `400 Bad Request`,
   and no database lookup for that value is required to produce this result.
2. **Given** a request carrying an `ecosystem-id` header whose value is a valid
   positive integer that happens to match no ecosystem, **When** the request
   reaches ecosystem resolution, **Then** the response is `404 Not Found` (per
   User Story 1), not `400`.

---

### User Story 3 - One consistent failure family for resolution errors (Priority: P3)

A maintainer extending this skeleton (adding a new module, or reviewing error
handling) wants ecosystem-resolution failures to come from one recognizable,
documented exception family, so they can catch, test, and reason about them
uniformly instead of learning that one path uses a named exception and a
sibling path uses a generic, unnamed one.

**Why this priority**: An internal-quality/maintainability improvement rather
than an externally observable behavior change (the HTTP responses it produces
are already covered by User Stories 1 and 2) — valuable, but lowest priority
since no client-facing contract depends on it.

**Independent Test**: Can be tested by inspecting/asserting the exception type
thrown for both the "missing identifier" and "unknown identifier" paths and
confirming they belong to the same documented family, distinct from the
unrelated CRUD-facing "ecosystem not found" exception used by the ecosystem
management endpoints (`GET/POST/PATCH/DELETE /ecosystems`).

**Acceptance Scenarios**:

1. **Given** the two ecosystem-resolution failure paths (missing identifier,
   unknown identifier), **When** either is triggered, **Then** both throw a
   named, documented exception type from the same resolution-failure family,
   with no raw/unnamed generic exception remaining in the resolution code
   path.
2. **Given** the ecosystem management CRUD endpoints' own "not found" error
   (e.g. `GET /ecosystems/{id}` for a nonexistent id), **When** compared to the
   resolution-failure family from this feature, **Then** the two remain
   distinct exception types — this feature does not merge or repurpose the
   CRUD-facing exception.

---

### Edge Cases

- What happens when `ecosystem-id` is present but empty (`x-<app>-ecosystem-id:`
  with no value)? Treated the same as "not present" (400), not as an invalid
  numeric value.
- What happens when both `ecosystem-id` and `ecosystem-name` headers are sent,
  one valid and one invalid/unknown? Existing precedence (id checked before
  name) is preserved; this feature does not change which identifier wins, only
  how failures are classified and reported.
- What happens when `ecosystem-id` is a huge number outside typical integer
  range (e.g. far beyond any realistic row count)? Treated as a well-formed
  but unknown identifier → `404`, not `400` (it is numerically valid input,
  just unmatched).
- What happens to the ecosystem management CRUD endpoints' own not-found
  behavior (`api/Ecosystems/Exceptions/EcosystemNotFoundException`)? Unchanged
  — out of scope for this feature.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The system MUST respond `400 Bad Request` when an
  ecosystem-scoped request carries no ecosystem identifier at all (neither
  `ecosystem-id` nor `ecosystem-name`).
- **FR-002**: The system MUST respond `404 Not Found` when an ecosystem-scoped
  request carries an `ecosystem-id` or `ecosystem-name` that does not match
  any existing ecosystem.
- **FR-003**: The system MUST validate that an `ecosystem-id` header value is
  a well-formed positive integer before using it in a database lookup; a
  malformed value MUST produce `400 Bad Request` without depending on
  database-engine-specific comparison behavior.
- **FR-004**: An empty `ecosystem-id` or `ecosystem-name` header value MUST be
  treated identically to that header being entirely absent (FR-001), not as a
  malformed-value case (FR-003).
- **FR-005**: All ecosystem-resolution failure paths (missing identifier,
  malformed identifier, unknown identifier) MUST raise a distinct, named
  exception type belonging to one documented resolution-failure family under
  the request-context/infrastructure layer, replacing any raw/unnamed generic
  exception currently used for this purpose.
- **FR-006**: The exception family introduced/consolidated by FR-005 MUST
  remain distinct from, and MUST NOT be merged into, the existing CRUD-facing
  "ecosystem not found" exception used by the ecosystem management endpoints.
- **FR-007**: Existing behavior for a well-formed, matching ecosystem
  identifier (successful resolution) MUST remain unchanged.
- **FR-008**: Existing behavior for how ecosystem-scoped data filtering itself
  works (once an ecosystem is successfully resolved) MUST remain unchanged —
  this feature only changes how resolution *failures* are classified and
  reported.

### Key Entities

- **Ecosystem**: unchanged from the existing model — a tenant identified by
  `id` or `name`. This feature does not add fields or resolution mechanisms
  (e.g. the existing `hostname` field remains unused for resolution).

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 100% of the acceptance scenarios listed under User Stories 1-3
  are covered by an automated, passing test.
- **SC-002**: A client can determine, from the HTTP status code alone (400 vs
  404), whether it omitted required tenant information or referenced a tenant
  that doesn't exist — verified by the acceptance scenarios in User Story 1.
- **SC-003**: Existing automated coverage for successful ecosystem resolution
  and for tenant data isolation (from the prior "automated tests for
  multitenancy and authentication" feature) continues to pass unmodified in
  its assertions about the happy path, confirming this feature introduces no
  regression there.
- **SC-004**: The full test suite (existing plus this feature's additions)
  completes in under 2 minutes on a typical development machine, consistent
  with the existing testing-discipline bar for this skeleton.

## Assumptions

- "Ecosystem-scoped endpoint" means any route reached through the `api-base`
  middleware group (i.e., every route registered in this application today —
  confirmed in the prior feature's research), so these status-code changes
  apply uniformly across the whole API, not per-endpoint.
- The existing `Optimus\Heimdal` exception-formatting layer already renders
  any `Symfony\Component\HttpKernel\Exception\HttpException` subclass (which
  includes both 400- and 404-class exceptions) into a consistent JSON error
  body; this feature relies on that existing behavior rather than introducing
  a new error-response format.
- Changing the "missing identifier" case from 404 to 400 is a deliberate,
  intentional breaking change to the response contract introduced by the
  immediately prior feature (which had introduced the 404-for-missing
  behavior as a minimal fix); this feature supersedes that specific detail
  while keeping its underlying rejection guarantee (an unresolved ecosystem is
  never silently accepted).
- No public API consumers exist yet outside this repository's own test suite,
  so this status-code correction carries no external backward-compatibility
  cost beyond updating this repository's own tests.
