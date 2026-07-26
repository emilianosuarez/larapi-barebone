# Implementation Plan: Continuous Integration for the Test Suite

**Branch**: `005-continuous-integration` | **Date**: 2026-07-26 | **Spec**: [spec.md](./spec.md)

**Input**: Feature specification from `/specs/005-continuous-integration/spec.md`

## Summary

Add a GitHub Actions workflow (`.github/workflows/tests.yml`) that runs
`composer install` and the full PHPUnit suite on every push and pull
request. Fixes the blocker discovered while grounding this feature: the
suite throws `MissingAppKeyException` on every single test when there is no
local `.env` file (verified empirically by temporarily removing `.env` and
re-running the suite) — a naive CI workflow would fail 100% of the time
regardless of code correctness. The fix is a fixed, non-secret test-only
`APP_KEY` declared in `phpunit.xml`'s existing `<php><env>` block, the same
place every other test-only setting (`DB_CONNECTION`, `PASSWORD_CLIENT_ID`,
etc.) already lives.

## Technical Context

**Language/Version**: PHP 8.4 (matches `composer.json`'s `"php": "^8.4"`),
Laravel 12 (unchanged).

**Primary Dependencies**: None new for the application. CI tooling:
`shivammathur/setup-php` (the standard GitHub Action for provisioning PHP +
extensions + Composer in Actions runners).

**Storage**: SQLite in-memory, exactly as already configured in
`phpunit.xml` by `001-multitenancy-auth-tests` — no database service/container
needed in the workflow (confirms spec.md FR-004).

**Testing**: PHPUnit, unchanged. This feature is *about* running it in CI,
not about adding more of it.

**Target Platform**: GitHub Actions, `ubuntu-latest` runner.

**Project Type**: Single Laravel API project; this feature adds repo-root
tooling config (`.github/workflows/`), not application code.

**Performance Goals**: Workflow completes in low single-digit minutes
(dominated by `composer install`, not the ~20-25s test run itself).

**Constraints**:
- Required PHP extensions, confirmed present on the local dev machine and
  needed by the app/tests: `pdo_sqlite`, `sqlite3`, `pdo_mysql` (production
  driver, not needed for CI's test run but harmless to include),
  `mbstring`, `xml`, `bcmath`, `redis` (declared as a PHP extension in
  `composer.json`'s `require`? — verified: not in `composer.json`, but
  `predis/predis` is a pure-PHP Redis client with no `ext-redis` extension
  requirement, so no extension needed for it). `shivammathur/setup-php`
  handles enabling the extensions actually declared as `composer.json`
  requirements.
- `composer.lock` is gitignored (confirmed: `composer.lock` appears in
  `.gitignore`) — the workflow cannot use `composer install` with a
  committed lock file for reproducibility; it will resolve from
  `composer.json` each run, consistent with how this repo already works
  locally. (Not this feature's place to change that policy.)
- The `APP_KEY` fix must be a value with no relation to any real deployment
  secret (spec.md FR-006) — generated fresh, used nowhere else, documented
  as test-only in a comment next to it in `phpunit.xml`.
- No `.env` file is created or required by the workflow — the app boots
  directly from `phpunit.xml`'s declared env for the test run, same as
  local runs already do (once `APP_KEY` is added).

**Scale/Scope**: 1 new file (`.github/workflows/tests.yml`), 1 one-line
addition to `phpunit.xml` (`APP_KEY`).

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principle | Check | Result |
|---|---|---|
| I. API-First, No Server-Rendered Views | Not touched — CI tooling only | ✅ PASS (N/A) |
| II. Multitenancy by Default (Ecosystem) | Not touched | ✅ PASS (N/A) |
| III. Modular Resource Structure | Doesn't apply — a CI workflow is repo tooling (`.github/workflows/`), not domain code under `api/` or `infrastructure/`, the same way `phpunit.xml`/`composer.json` aren't modules either | ✅ PASS (N/A) |
| IV. Consistent Auth & Permissions | Not touched | ✅ PASS (N/A) |
| V. Opinionated Minimalism ("Barebone") | One workflow file, no new services/containers, no build/deploy scope creep (explicitly excluded in spec.md Assumptions) | ✅ PASS |
| VI. Progressive Testing Discipline | This feature is the enforcement mechanism for the principle across every future change | ✅ PASS |

No violations. Complexity Tracking table intentionally left empty.

*Re-checked after Phase 1 design: still no violations.*

## Project Structure

### Documentation (this feature)

```text
specs/005-continuous-integration/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── ci-workflow.md
└── tasks.md
```

### Source Code (repository root)

```text
.github/
└── workflows/
    └── tests.yml       # new

phpunit.xml             # updated: add test-only APP_KEY env
```

**Structure Decision**: `.github/workflows/tests.yml` is GitHub's fixed,
required location for Actions workflows — no alternative location is
possible. The `APP_KEY` addition goes in `phpunit.xml`'s existing
`<php><env>` block, alongside every other test-only setting already
declared there by prior features, rather than a new `.env.testing` file (no
such file convention exists in this repo today, and introducing one would
be a second place to look for test config instead of the one place that
already exists).

## Complexity Tracking

*No entries — Constitution Check reported no violations requiring justification.*
