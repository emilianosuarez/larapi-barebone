# Implementation Plan: Automated Tests for Multitenancy and Authentication

**Branch**: `001-multitenancy-auth-tests` | **Date**: 2026-07-25 | **Spec**: [spec.md](./spec.md)

**Input**: Feature specification from `/specs/001-multitenancy-auth-tests/spec.md`

## Summary

Add an automated PHPUnit suite that proves the skeleton's two foundational
guarantees actually hold: (1) requests scoped to one `Ecosystem` can never read or
write another `Ecosystem`'s data, and (2) login, token refresh, and logout via
`LoginProxy`/Passport behave correctly on both happy and rejection paths. Because
the codebase currently has zero test coverage and a broken/legacy factory setup,
the technical approach also includes the minimal supporting infrastructure needed
to make those tests possible: a fast in-memory test database, modern Laravel 12
model factories for `Ecosystem` and `User`, and a way to bootstrap Passport
(encryption keys + a password-grant OAuth client) inside the test environment.
Where tests expose a genuine tenant-isolation gap (missing/invalid ecosystem header
silently bypassing the `EcosystemScope` global scope), the minimal fix is applied,
per FR-012 and Constitution Principle II.

## Technical Context

**Language/Version**: PHP 8.4 (composer.json requires `^8.4`), Laravel 12

**Primary Dependencies**: `laravel/framework` ^12.0, `laravel/passport` ^12.0
(OAuth2, password grant), `spatie/laravel-permission` ^6.21, internal
`emilianosuarez/api-consumer` package (in-process HTTP dispatch used by
`LoginProxy::proxy()` to call `/oauth/token` without a real network hop)

**Storage**: MySQL in dev/prod (`config/database.php` default connection); SQLite
in-memory (`:memory:`) for the `testing` environment (new — see research.md R1)

**Testing**: PHPUnit 11 (already in `require-dev`), executed through the existing
`infrastructure/Testing/TestCase.php` harness; `RefreshDatabase` added for the new
test classes so each test runs against fresh, migrated schema

**Target Platform**: Linux server (deployment target); tests run via
`vendor/bin/phpunit` locally and in CI

**Project Type**: Single Laravel API project, using this repo's existing
`api/<Resource>/` + `infrastructure/<Module>/` split (not the generic
`src/`+`tests/` template layout)

**Performance Goals**: N/A (this feature adds tests, not a runtime code path) —
the test suite itself must satisfy spec.md SC-004 (full targeted suite completes
in under 2 minutes on a typical dev machine)

**Constraints**:
- No new testing framework or test runner (Constitution Principle V/VI) — PHPUnit
  only, using what's already in `require-dev`.
- No dependency on a real, listening HTTP server for auth tests — `LoginProxy`'s
  OAuth calls are dispatched in-process by `api-consumer`'s `Router` (confirmed by
  reading `vendor/emilianosuarez/api-consumer/src/Router.php`), so `POST
  /oauth/token` never leaves the test process.
- No change to the tenancy mechanism itself (the `x-<app>-ecosystem-id` /
  `x-<app>-ecosystem-name` headers, `RequestContext`, `EcosystemScope`) beyond the
  one minimal FR-012 hardening fix.

**Scale/Scope**: 2 new test suites (Ecosystem isolation; Authentication flows)
covering the 9 acceptance scenarios / 12 functional requirements in spec.md; one
small production-code fix (FR-012); no new user-facing endpoints.

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principle | Check | Result |
|---|---|---|
| I. API-First, No Server-Rendered Views | Feature adds only tests + one internal guard clause; no views/HTML touched | ✅ PASS |
| II. Multitenancy by Default (Ecosystem) | Feature's entire purpose is proving/enforcing this; FR-012 closes a real gap instead of tolerating it | ✅ PASS |
| III. Modular Resource Structure | New tests are colocated under `api/<Resource>/Tests/` and `infrastructure/<Module>/Tests/`, matching the module they exercise and the directory roots PHPUnit already scans (see research.md R4) | ✅ PASS |
| IV. Consistent Auth & Permissions | Tests exercise the existing `LoginProxy` → Passport path only; no parallel auth mechanism introduced | ✅ PASS |
| V. Opinionated Minimalism ("Barebone") | Only adds tooling every derived project needs to test itself (factories, in-memory test DB); replaces broken legacy `ModelFactory.php` rather than adding alongside it | ✅ PASS |
| VI. Progressive Testing Discipline | This feature *is* the operationalization of this principle for the skeleton's core guarantees | ✅ PASS |

No violations. Complexity Tracking table intentionally left empty.

*Re-checked after Phase 1 design (data-model.md, contracts/, quickstart.md): still
no violations — the two new factories and one guard-clause fix do not introduce
new architectural layers, dependencies, or deviations from the module shape in
Principle III.*

## Project Structure

### Documentation (this feature)

```text
specs/001-multitenancy-auth-tests/
├── plan.md              # This file (/speckit-plan command output)
├── research.md          # Phase 0 output (/speckit-plan command)
├── data-model.md         # Phase 1 output (/speckit-plan command)
├── quickstart.md        # Phase 1 output (/speckit-plan command)
├── contracts/           # Phase 1 output (/speckit-plan command)
│   ├── auth-endpoints.md
│   └── ecosystem-scoping.md
└── tasks.md             # Phase 2 output (/speckit-tasks command - NOT created by /speckit-plan)
```

### Source Code (repository root)

This repo does not use the generic `src/`+`tests/` template layout. It uses a
per-module split (`api/<Resource>/...`) governed by Constitution Principle III,
plus `infrastructure/<Module>/...` for cross-cutting concerns, both already scanned
by `phpunit.xml`'s two testsuites (`Api` → `./Api/`, `Infrastructure` →
`./infrastructure/`).

```text
api/
├── Ecosystems/
│   ├── Models/Ecosystem.php          # gains HasFactory trait
│   └── Tests/
│       └── EcosystemIsolationTest.php    # US1: cross-tenant isolation
└── Users/
    └── Tests/
        └── AuthenticationTest.php        # US2: login / refresh / logout

infrastructure/
├── Auth/
│   └── User.php                          # (Infrastructure\Auth\User) gains HasFactory trait
├── Context/
│   └── RequestContext.php                # FR-012 fix: reject unresolved ecosystem
├── Http/Middleware/SetEcosystemContext.php   # FR-012 fix touches this call site
└── Testing/
    ├── TestCase.php                      # unchanged base class
    └── Concerns/
        └── SetsUpPassportOAuthClient.php # shared test helper (Passport keys + client)

database/
└── factories/
    ├── EcosystemFactory.php              # new, Laravel 12-style
    └── UserFactory.php                   # new, replaces broken legacy factory

phpunit.xml   # fixed: testsuite path ./Api/ → ./api/ (see research.md R4);
              # env vars added for APP_NAME_REQUEST_HEADER, PASSWORD_CLIENT_ID/SECRET
```

**Structure Decision**: Tests are colocated inside the resource/module they verify
(`api/Ecosystems/Tests/`, `api/Users/Tests/`), not placed in a new top-level
`tests/` directory. This matches the only test-discovery convention already
declared in `phpunit.xml` and keeps each domain self-contained per Principle III.
`database/factories/` already exists as the designated factory location per
`composer.json`'s PSR-4 map (`"Database\\Factories\\": "database/factories/"`).

## Complexity Tracking

*No entries — Constitution Check reported no violations requiring justification.*
