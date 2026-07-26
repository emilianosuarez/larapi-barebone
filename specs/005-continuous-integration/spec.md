# Feature Specification: Continuous Integration for the Test Suite

**Feature Branch**: `005-continuous-integration`

**Created**: 2026-07-26

**Status**: Draft

**Input**: User description: "Set up CI so the 45-test PHPUnit suite (built across features 001-004) runs automatically on every push and pull request, instead of only running when a developer remembers to run it locally. Discovered while investigating: the suite currently fails entirely on a clean checkout with no local .env file (MissingAppKeyException from every single test), which would make a naive CI setup fail 100% of the time — this must be fixed as part of standing up CI, not worked around."

## User Scenarios & Testing *(mandatory)*

<!--
  The "user" is, as with the prior four features, a maintainer of this
  skeleton. The value: the substantial test investment made in
  001-004 (45 tests, several real defects caught) only keeps paying off if
  it's impossible to merge a change that breaks it without noticing.
-->

### User Story 1 - Trust that a broken change can't merge unnoticed (Priority: P1)

A maintainer (or a contributor to a project forked from this skeleton)
opens a pull request or pushes a branch. They want automatic, visible
confirmation that the full test suite still passes, without needing to
remember to run it locally — and they want that confirmation to work on a
completely clean checkout, not just on a developer machine that happens to
already have a working local environment.

**Why this priority**: This is the entire point of the feature — every
other benefit (catching regressions, enabling confident refactors) flows
from this. It's also the reason the `.env`/`APP_KEY` gap must be fixed here:
a CI pipeline that fails on every run regardless of code correctness is
worse than no CI at all (it trains people to ignore it).

**Independent Test**: Can be fully tested by pushing a commit — first one
that doesn't touch application code (should pass), then one that
deliberately breaks a test (should fail) — and observing the CI run's
result in both cases, starting from a checkout with no pre-existing `.env`
or generated artifacts (Passport keys, `vendor/`, etc.).

**Acceptance Scenarios**:

1. **Given** a push or pull request against the repository, **When** the
   CI workflow runs, **Then** it installs dependencies, runs the full
   PHPUnit suite against a fresh, isolated database, and reports a clear
   pass/fail result — without requiring any manually-provisioned `.env`
   file, database, or other local-machine state.
2. **Given** the full test suite passes locally, **When** the same commit
   runs in CI, **Then** CI also reports success (no environment-specific
   false negative).
3. **Given** a commit that breaks one test, **When** CI runs, **Then** it
   reports failure and identifies which test(s) failed.
4. **Given** the CI run, **When** it completes, **Then** its total duration
   is proportional to the suite's already-measured local runtime (~20-25s)
   plus fixed setup overhead — it must not silently hang or require manual
   intervention.

---

### Edge Cases

- What happens on a totally clean checkout (no `.env`, no `vendor/`, no
  generated Passport keys, no seeded database)? This is not an edge case
  for this feature — it is the primary scenario CI must handle correctly by
  definition, and it's the exact scenario that currently fails 100% of the
  time (see FR-002).
- What happens if a future change reintroduces a dependency on
  developer-machine state (e.g., a hardcoded path, an assumed local
  service)? Out of scope to prevent generally — this feature makes the
  *current* suite CI-safe; it doesn't add general environment-isolation
  linting.
- What happens to the existing `Passport::keys`/OAuth-client bootstrap
  (`SetsUpPassportOAuthClient`, from `001`) in CI? Nothing changes — it
  already self-provisions per test run and was already verified to work
  from a clean state (`001`'s quickstart validation); this feature doesn't
  touch it.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: A CI workflow MUST run automatically on every push and every
  pull request against the repository.
- **FR-002**: The CI workflow MUST succeed on a completely clean checkout —
  no local `.env`, no pre-existing dependency cache, no pre-generated
  Passport keys. The current blocker (the suite throws
  `MissingAppKeyException` on every test without a real `.env`/`APP_KEY`)
  MUST be fixed as part of this feature, consistent with how prior features
  (001-004) each closed the concrete defect blocking their goal.
- **FR-003**: The CI workflow MUST install PHP dependencies (`composer
  install`) and run the full PHPUnit suite (`vendor/bin/phpunit`) — both
  the `Api` and `Infrastructure` testsuites.
- **FR-004**: The CI workflow MUST use the same test database strategy
  already established for local runs (SQLite in-memory via `phpunit.xml`) —
  no separate database service/container is required.
- **FR-005**: A failing test MUST cause the CI run to report failure
  clearly (non-zero exit status, visible in the platform's UI), not be
  silently swallowed.
- **FR-006**: The fix required by FR-002 MUST NOT weaken or bypass real
  application security in non-CI environments — the `APP_KEY` provisioning
  fix is scoped to how *tests* obtain a key, not to how the running
  application (dev/staging/production) manages its own `.env`.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: A push to the repository triggers an automatic CI run,
  visible without any manual step.
- **SC-002**: The CI run succeeds on the current `main` branch as-is (after
  this feature's fix), from a completely clean checkout — verified by
  actually observing a green run, not just by local reasoning.
- **SC-003**: A deliberately broken test causes the CI run to fail visibly,
  verified by actually observing a red run.
- **SC-004**: CI run duration stays close to local suite runtime (order of
  tens of seconds, not minutes), so it remains practical to wait for on
  every push.

## Assumptions

- The repository's CI platform is GitHub Actions (the repository is hosted
  on GitHub per `README.md`'s stated URL, and there is no existing `.github/`
  directory or other CI configuration to reconcile with — confirmed by
  checking the repository before writing this spec).
- FR-002's fix is a fixed, non-secret `APP_KEY` value declared directly in
  `phpunit.xml`'s existing `<php><env>` block, following the same pattern
  already used there for `DB_CONNECTION`, `PASSWORD_CLIENT_ID`, etc. — not a
  committed `.env` file, and not a change to how the real application
  resolves its own `APP_KEY` in any non-test environment. This key protects
  nothing beyond the lifetime of a single test run (cookie encryption
  within that run) and carries no risk if it becomes public, since it is
  never used for real traffic.
- No new external services (databases, queues, caches) are introduced for
  CI — the suite already runs fully self-contained (SQLite in-memory,
  `Mail::fake()`, self-provisioned Passport keys), so CI only needs a PHP
  runtime and Composer.
- This feature does not add a build/deploy pipeline, only the test-run
  workflow — deployment automation would be a separate, later feature.
