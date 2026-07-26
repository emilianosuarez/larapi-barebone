# Feature Specification: Automated Tests for Multitenancy and Authentication

**Feature Branch**: `001-multitenancy-auth-tests`

**Created**: 2026-07-25

**Status**: Draft

**Input**: User description: "Automated tests for multitenancy and authentication flows. This is the first feature built on top of the Larapi Barebone skeleton, directly addressing the roadmap item 'Add automated tests for multitenancy and authentication flows' and enforcing Constitution Principle II (Multitenancy by Default) and Principle VI (Progressive Testing Discipline). Scope: PHPUnit tests verifying Ecosystem-based multitenancy (correct scoping, no cross-ecosystem data access) and LoginProxy/Passport authentication flows (login, refresh, logout), covering happy paths and key failure/edge cases (missing/invalid ecosystem header, invalid credentials, invalid refresh token, cross-ecosystem access attempts)."

## User Scenarios & Testing *(mandatory)*

<!--
  The "user" of this feature is a maintainer/contributor of the Larapi Barebone
  skeleton (and, by extension, of any API forked from it). The value delivered is
  confidence that the skeleton's two foundational guarantees — tenant isolation and
  working auth — actually hold, and stay holding as the skeleton evolves.
-->

### User Story 1 - Trust that tenants stay isolated (Priority: P1)

A maintainer changes code anywhere in the request path (middleware, a repository, a
controller) and wants to know immediately, without manual testing, whether that
change accidentally exposed one Ecosystem's data to a request scoped to a different
Ecosystem.

**Why this priority**: Cross-tenant data leakage is the single most damaging failure
mode for a multitenant skeleton — it is a security incident for every derived
project, not a cosmetic bug. This is the highest-value guarantee to automate.

**Independent Test**: Can be fully tested by running the multitenancy test suite
alone (no auth tests required) against a database seeded with at least two
Ecosystems, each with its own data, and confirming requests scoped to Ecosystem A
never return or mutate Ecosystem B's records.

**Acceptance Scenarios**:

1. **Given** two Ecosystems A and B each with their own users, **When** a request is
   made with the header identifying Ecosystem A, **Then** only Ecosystem A's data is
   returned and Ecosystem B's data is never present in the response.
2. **Given** a valid access token issued under Ecosystem A, **When** that token is
   used on a request that also carries Ecosystem B's header, **Then** the request is
   rejected or scoped to a single, unambiguous Ecosystem — it MUST NOT act on
   Ecosystem B's data using Ecosystem A's token, or vice versa.
3. **Given** a request with no ecosystem-identifying header and no other way to
   resolve one, **When** the request reaches a tenant-scoped endpoint, **Then** the
   system does not silently proceed as if a valid ecosystem were resolved.
4. **Given** a request with an ecosystem header pointing to an Ecosystem that does
   not exist, **When** the request reaches a tenant-scoped endpoint, **Then** the
   system does not silently proceed as if a valid ecosystem were resolved.

---

### User Story 2 - Trust that login, refresh, and logout work (Priority: P2)

A maintainer changes code related to authentication (LoginProxy, Passport
configuration, related middleware) and wants automated confirmation that a user can
still log in, refresh their access token, and log out, and that credentials/tokens
that should be rejected are, in fact, rejected.

**Why this priority**: Authentication is the second foundational guarantee of the
skeleton. It's slightly lower priority than tenant isolation because an auth bug
tends to fail loudly (users can't log in) rather than silently (as a data leak
would), making it comparatively easier to catch by hand — but it still must be
automated to satisfy Progressive Testing Discipline.

**Independent Test**: Can be fully tested by running the authentication test suite
alone (no multitenancy assertions required) against one seeded Ecosystem and one
seeded user, exercising login → refresh → logout in sequence.

**Acceptance Scenarios**:

1. **Given** a registered user with valid credentials and a valid ecosystem header,
   **When** they submit those credentials to the login endpoint, **Then** they
   receive an access token, a refresh mechanism, and an indication of which
   Ecosystem the token is scoped to.
2. **Given** a user submits an incorrect password or an email that does not exist,
   **When** they attempt to log in, **Then** the request is rejected and no token is
   issued.
3. **Given** a user holding a valid refresh credential from a prior login, **When**
   they request a token refresh, **Then** they receive a new valid access token
   without re-submitting credentials.
4. **Given** a refresh credential that is missing, expired, or has already been
   used/revoked, **When** a refresh is attempted, **Then** the request is rejected
   and no new access token is issued.
5. **Given** a user with a valid access token, **When** they log out, **Then** that
   access token (and its associated refresh credential) stops working for
   subsequent authenticated requests.

---

### User Story 3 - Fast, reliable feedback for future feature work (Priority: P3)

A maintainer adding a brand-new resource to the skeleton (following the Modular
Resource Structure principle) wants existing multitenancy/auth tests to run quickly
and deterministically as part of their normal workflow, so the tests are actually
kept green rather than skipped or deleted under time pressure.

**Why this priority**: Coverage that isn't trustworthy or fast enough to run
routinely stops providing value. This is lower priority than the coverage itself
(P1/P2) but determines whether that coverage survives long-term.

**Independent Test**: Can be tested by running the full new test suite twice in a
row on an unchanged codebase and confirming identical pass/fail results both times,
with total run time compatible with routine local use.

**Acceptance Scenarios**:

1. **Given** the multitenancy and authentication test suites, **When** they are run
   repeatedly against the same unmodified code, **Then** results are identical every
   run (no flakiness from shared state, ordering, or leftover data between tests).
2. **Given** a fresh checkout of the skeleton, **When** a maintainer follows the
   documented setup steps and runs the test suite, **Then** the tests run without
   requiring manual, undocumented setup steps beyond what the skeleton's testing
   harness already provides.

---

### Edge Cases

- What happens when a request supplies an ecosystem header value in an unexpected
  format (e.g., non-numeric ecosystem id)?
- What happens when a user that belongs to Ecosystem A attempts to log in while the
  request's ecosystem header identifies Ecosystem B?
- What happens when two concurrent test cases in the suite target different
  Ecosystems at the same time — does tenant isolation hold under the test harness
  itself, not just in production-like requests?
- What happens when a refresh is attempted twice with the same refresh credential
  (replay)?
- What happens when logout is called twice in a row, or with a token that was
  already revoked?

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The test suite MUST verify that a request scoped to a given Ecosystem
  can only read and write data belonging to that Ecosystem.
- **FR-002**: The test suite MUST verify that data belonging to one Ecosystem is
  never returned, counted, or otherwise exposed in a response to a request scoped to
  a different Ecosystem.
- **FR-003**: The test suite MUST verify the system's behavior when a
  tenant-scoped request arrives without any ecosystem-identifying information, and
  that behavior MUST NOT be "silently treat as some default tenant with real data."
- **FR-004**: The test suite MUST verify the system's behavior when a
  tenant-scoped request arrives with an ecosystem identifier that does not
  correspond to any existing Ecosystem, and that behavior MUST NOT be "silently
  treat as a valid, resolved tenant."
- **FR-005**: The test suite MUST verify the full login flow: valid credentials
  plus a valid ecosystem context produce a usable access token scoped to that
  Ecosystem.
- **FR-006**: The test suite MUST verify that invalid credentials (wrong password,
  unknown email) are rejected without issuing a token.
- **FR-007**: The test suite MUST verify the token refresh flow: a valid refresh
  credential produces a new valid access token.
- **FR-008**: The test suite MUST verify that an invalid, expired, missing, or
  already-used refresh credential is rejected without issuing a new access token.
- **FR-009**: The test suite MUST verify the logout flow: after logout, the
  previously valid access token (and its refresh credential) can no longer be used
  to perform authenticated actions.
- **FR-010**: The test suite MUST verify that an access token issued under one
  Ecosystem cannot be combined with a different Ecosystem's header to act on that
  other Ecosystem's data.
- **FR-011**: Test cases MUST be independently runnable and MUST NOT depend on
  execution order or on state left behind by other tests (each test sets up and, if
  needed, tears down its own Ecosystem/user fixtures).
- **FR-012**: Where these tests reveal that current skeleton behavior does not
  actually enforce isolation or auth rejection described above (e.g., an invalid or
  missing ecosystem header is currently accepted silently), the gap MUST be closed
  with the minimal code change necessary to make the corresponding test pass,
  consistent with Constitution Principle II treating cross-tenant access as a
  defect rather than an accepted edge case.

### Key Entities

- **Ecosystem**: A tenant. Owns users and domain data; identified in requests via a
  header (by id or by name). Two or more Ecosystems must exist as fixtures to
  exercise isolation tests.
- **User**: Belongs to exactly one Ecosystem; authenticates via email/password to
  obtain a token scoped to that Ecosystem.
- **Access Token / Refresh Credential**: Issued on login, scoped to a single user
  and, transitively, to that user's Ecosystem; consumed on refresh; invalidated on
  logout.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 100% of the acceptance scenarios listed under User Story 1 and User
  Story 2 are covered by an automated, passing test.
- **SC-002**: Running the full multitenancy + authentication test suite twice in a
  row on unchanged code produces identical results both times (zero flaky tests).
- **SC-003**: A maintainer can determine, within one test-suite run, whether a code
  change broke tenant isolation or authentication — no manual/exploratory testing
  needed to catch a regression in these two areas.
- **SC-004**: The full multitenancy + authentication test suite completes in under
  2 minutes on a typical development machine, so it remains practical to run on
  every change.

## Assumptions

- Tests are written using PHPUnit against the skeleton's existing testing harness
  (`infrastructure/Testing/TestCase.php`), consistent with Constitution Principle VI
  — no new testing framework is introduced.
- "Ecosystem header" refers to the existing `x-<app>-ecosystem-id` /
  `x-<app>-ecosystem-name` request headers already implemented in the skeleton; this
  feature tests that mechanism, it does not redesign it.
- Where a test exposes a genuine isolation or auth-rejection gap in current code
  (see FR-012), fixing it is in scope only to the minimal extent needed to make the
  test pass; broader hardening of ecosystem resolution (error messages, additional
  validation modes, etc.) is explicitly out of scope and left for a separate,
  dedicated feature.
- Test data (Ecosystems, users, credentials) is created through factories/seeders
  local to the test suite and does not depend on any pre-existing environment data.
- Performance target (SC-004) assumes a local SQLite or lightweight test database
  as already configured for the `testing` environment, not a production-scale
  dataset.
- The "expired" sub-case of FR-008 (refresh credential rejection) is satisfied by
  a code-level guarantee rather than a real-time-based automated test: the OAuth
  library issuing tokens embeds expiry using the real system clock at issuance
  time, which is not controllable from tests without waiting out the real TTL or
  mocking the library's internal clock — disproportionate for this feature. The
  "missing" and "already-used" sub-cases of the same rejection contract are
  covered by an automated test; SC-001's "100%" is measured against acceptance
  scenarios at this granularity, not every literal sub-case they enumerate.
