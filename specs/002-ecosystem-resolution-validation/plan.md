# Implementation Plan: Improve Ecosystem Resolution and Validation

**Branch**: `002-ecosystem-resolution-validation` | **Date**: 2026-07-26 | **Spec**: [spec.md](./spec.md)

**Input**: Feature specification from `/specs/002-ecosystem-resolution-validation/spec.md`

## Summary

Correct the HTTP semantics and exception hygiene of ecosystem (tenant)
resolution: a request with no ecosystem identifier at all now returns `400`
(was `404`); a request whose `ecosystem-id` is not a well-formed non-negative
integer is rejected as `400` before touching the database (was an incidental,
database-engine-dependent `404`); and a request whose identifier is
well-formed but matches no ecosystem still returns `404`. All three failure
paths are consolidated into one documented exception family
(`EcosystemResolutionException`), replacing both the raw unnamed exception
previously thrown by `Infrastructure\Lib\Helper::getEcosystem()` and the
single overloaded `EcosystemNotResolvedException` from the prior feature
(which incorrectly used 404 for the "missing entirely" case). No resolution
*mechanism* changes — only how failures are classified and reported.

## Technical Context

**Language/Version**: PHP 8.4, Laravel 12 (unchanged from prior feature)

**Primary Dependencies**: None new. Uses
`Symfony\Component\HttpKernel\Exception\BadRequestHttpException` (already a
transitive Symfony dependency via Laravel) alongside the already-used
`NotFoundHttpException`.

**Storage**: No schema changes. Continues to use the SQLite in-memory test
database and factories established by the prior feature
(`001-multitenancy-auth-tests`).

**Testing**: PHPUnit, via the same `Infrastructure\Testing\TestCase` harness.
This feature also exercises the `Infrastructure` testsuite
(`phpunit.xml` → `./infrastructure/`) for the first time, with a small,
fast unit test for the exception family (no HTTP/DB needed for that one).

**Target Platform**: Unchanged (Linux server; MySQL/PostgreSQL/SQLite per
README).

**Project Type**: Single Laravel API project, same `api/<Resource>/` +
`infrastructure/<Module>/` layout as the prior feature.

**Performance Goals**: N/A (error-path correctness feature, not a
performance feature).

**Constraints**:
- Existing `Optimus\Heimdal` exception formatter already renders any
  `HttpException` subclass into a consistent JSON error body (confirmed by
  reading `config/optimus.heimdal.php` and
  `vendor/emilianosuarez/heimdal/src/Formatters/HttpExceptionFormatter.php`)
  — this feature MUST NOT introduce a parallel error-formatting mechanism.
- `Infrastructure\Lib\Helper::setEcosystemById()` is shared by two call paths
  — the direct `ecosystem-id` header path, and the `ecosystem-name` →
  `getEcosystemIdFromName()` → `setEcosystemById()` path (where the resolved
  id, or `null` on an unknown name, was never client-supplied raw text).
  Format validation (FR-003) MUST only apply to the literal `ecosystem-id`
  header value, not to this internal by-name resolution path, or a request
  with a valid-but-unknown `ecosystem-name` would incorrectly become a `400`
  instead of the correct `404`.
- `api/Ecosystems/Exceptions/EcosystemNotFoundException` (CRUD-facing, used
  only by `Api\Ecosystems\Services\EcosystemService`) MUST remain untouched
  and MUST NOT implement/join the new resolution-failure family (FR-006).

**Scale/Scope**: 4 new exception classes (1 marker interface + 3 concrete),
~2 files touched in production code (`RequestContext.php`, `Helper.php`), 1
file deleted (the now-superseded `EcosystemNotResolvedException.php`), 1
existing test file updated for corrected status-code expectations, 1 new
small unit test file for exception-family assertions.

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principle | Check | Result |
|---|---|---|
| I. API-First, No Server-Rendered Views | Pure error-handling/status-code correction; no views touched | ✅ PASS |
| II. Multitenancy by Default (Ecosystem) | Strengthens the resolution contract (explicit validation, correct semantics) without weakening isolation; FR-007/FR-008 explicitly freeze existing filtering behavior | ✅ PASS |
| III. Modular Resource Structure | New exception classes live under `infrastructure/Context/Exceptions/`, alongside the class they supersede; new unit test lives under `infrastructure/Context/Tests/`, matching the module it verifies | ✅ PASS |
| IV. Consistent Auth & Permissions | Not touched — this feature is entirely about pre-auth tenant resolution | ✅ PASS |
| V. Opinionated Minimalism ("Barebone") | No new dependencies; deletes the exception class it supersedes rather than leaving it alongside the new ones; validation is a 1-line regex, not a new validation framework | ✅ PASS |
| VI. Progressive Testing Discipline | Every new/changed rejection path gets an automated test; existing tests updated in place rather than left inconsistent with new behavior | ✅ PASS |

No violations. Complexity Tracking table intentionally left empty.

*Re-checked after Phase 1 design: still no violations — the exception family
is a marker interface plus three small classes following the exact pattern
already established by `api/Ecosystems/Exceptions/EcosystemNotFoundException`
and the superseded `EcosystemNotResolvedException`; no new architectural
layer introduced.*

## Project Structure

### Documentation (this feature)

```text
specs/002-ecosystem-resolution-validation/
├── plan.md              # This file (/speckit-plan command output)
├── research.md          # Phase 0 output (/speckit-plan command)
├── data-model.md        # Phase 1 output (/speckit-plan command)
├── quickstart.md        # Phase 1 output (/speckit-plan command)
├── contracts/           # Phase 1 output (/speckit-plan command)
│   └── ecosystem-resolution-errors.md
└── tasks.md             # Phase 2 output (/speckit-tasks command - NOT created by /speckit-plan)
```

### Source Code (repository root)

```text
infrastructure/
├── Context/
│   ├── RequestContext.php                              # updated: branching + new exception usage
│   ├── Exceptions/
│   │   ├── EcosystemResolutionException.php             # new: marker interface for the family
│   │   ├── MissingEcosystemIdentifierException.php       # new: 400, no identifier at all
│   │   ├── InvalidEcosystemIdentifierException.php        # new: 400, malformed ecosystem-id
│   │   ├── UnknownEcosystemException.php                  # new: 404, well-formed but no match
│   │   └── EcosystemNotResolvedException.php              # DELETED (superseded)
│   └── Tests/
│       └── EcosystemResolutionExceptionsTest.php          # new: family/status-code unit test
└── Lib/
    └── Helper.php                                        # updated: getEcosystem() throws UnknownEcosystemException

api/
├── Ecosystems/
│   └── Tests/
│       └── EcosystemResolutionTest.php                    # updated: corrected status-code assertions
└── Users/
    └── Tests/
        └── LoginTest.php                                  # updated: missing-ecosystem case now expects 400
```

**Structure Decision**: Same colocation convention as the prior feature — the
new exception family and its unit test live inside `infrastructure/Context/`
(the module that owns ecosystem resolution), not a generic top-level
`exceptions/` or `tests/` directory. This is also the first feature to
exercise the `Infrastructure` PHPUnit testsuite (`./infrastructure/`),
already declared in `phpunit.xml` but unused until now.

## Complexity Tracking

*No entries — Constitution Check reported no violations requiring justification.*
