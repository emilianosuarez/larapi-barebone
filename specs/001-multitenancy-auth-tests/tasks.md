# Tasks: Automated Tests for Multitenancy and Authentication

**Input**: Design documents from `/specs/001-multitenancy-auth-tests/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/, quickstart.md (all present)

**Tests**: This feature's entire deliverable *is* tests (Constitution Principle VI),
so test-writing tasks are not optional here — they are the primary implementation
tasks for User Stories 1 and 2.

**Organization**: Tasks are grouped by user story to enable independent
implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (US1, US2, US3)
- Every task includes an exact file path

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Make the test environment usable at all before any test can run.

- [X] T001 Fix `phpunit.xml` testsuite path casing (`./Api/` → `./api/`) so the
  `Api` testsuite actually discovers tests on case-sensitive filesystems
  (research.md R4)
- [X] T002 Add test-environment `<env>` entries to `phpunit.xml`:
  `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `APP_NAME_REQUEST_HEADER=testapp`,
  `PASSWORD_CLIENT_ID=1`, `PASSWORD_CLIENT_SECRET=test-secret` (research.md R1, R3, R5)
- [X] T003 Delete the dead `database/factories/ModelFactory.php` (Laravel 5-era
  API, wrong namespace `Api\Users\Model\User` — confirmed unused; research.md R2)

**Checkpoint**: `vendor/bin/phpunit` runs against an in-memory SQLite DB with
deterministic env vars, with no dead factory file left behind.

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Core infrastructure every user story's tests depend on.

**⚠️ CRITICAL**: No user story test can be written meaningfully until this phase
is complete.

- [X] T004 [P] Add `use Illuminate\Database\Eloquent\Factories\HasFactory;` trait
  to `Api\Ecosystems\Models\Ecosystem` in `api/Ecosystems/Models/Ecosystem.php`
- [X] T005 [P] Add `use Illuminate\Database\Eloquent\Factories\HasFactory;` trait
  to `Infrastructure\Auth\User` in `infrastructure/Auth/User.php`
- [X] T006 [P] Create `database/factories/EcosystemFactory.php` per data-model.md
  ("New Test Fixtures" → EcosystemFactory): unique `name`, valid minimal
  `branding` JSON, no `hostname` collisions (depends on T004)
- [X] T007 [P] Create `database/factories/UserFactory.php` per data-model.md
  ("New Test Fixtures" → UserFactory): active user, hashed password with a known
  plaintext exposed for login tests, explicit `ecosystem_id`/`for(Ecosystem::factory())`
  association support (depends on T005, T006)
- [X] T008 Create `infrastructure/Testing/Concerns/SetsUpPassportOAuthClient.php`:
  a trait that, in a `setUpPassportOAuthClient()` method, generates Passport
  encryption keys if missing (`Artisan::call('passport:keys', ['--force' => true])`)
  and inserts an `oauth_clients` row for the password grant matching
  `config('auth.oauth_clients.password.id')` / `.secret` (research.md R3)
- [X] T009 Create `Infrastructure\Context\Exceptions\EcosystemNotResolvedException`
  in `infrastructure/Context/Exceptions/EcosystemNotResolvedException.php`,
  extending `Symfony\Component\HttpKernel\Exception\NotFoundHttpException`,
  following the existing sibling pattern in
  `api/Ecosystems/Exceptions/EcosystemNotFoundException.php`
- [X] T010 Implement the FR-012 guard in
  `infrastructure/Context/RequestContext.php`'s `setEcosystemFromRequest()` (or
  the `Infrastructure\Lib\Helper` methods it calls): after attempting id/name
  resolution, if no `Ecosystem` was resolved, throw
  `EcosystemNotResolvedException` (T009) instead of silently returning — per the
  contract in `contracts/ecosystem-scoping.md` (depends on T009)

**Checkpoint**: Fixtures (`Ecosystem`, `User`) are creatable via factories, a
password-grant OAuth client can be bootstrapped in tests, and unresolved
ecosystems are rejected instead of silently bypassing tenant scoping.

---

## Phase 3: User Story 1 - Trust that tenants stay isolated (Priority: P1) 🎯 MVP

**Goal**: Prove that Ecosystem-scoped requests can never read or write another
Ecosystem's data, and that unresolved ecosystems are rejected rather than
silently unscoped.

**Independent Test**: `vendor/bin/phpunit api/Ecosystems/Tests/` — passes using
only Foundational-phase fixtures/guard, no dependency on User Story 2.

### Tests for User Story 1

- [X] T011 [P] [US1] Create `api/Ecosystems/Tests/EcosystemIsolationTest.php`
  (extends `Infrastructure\Testing\TestCase`, uses `RefreshDatabase`): seed two
  `Ecosystem`s (A, B) via `EcosystemFactory` each with their own `User` via
  `UserFactory`; assert a request carrying Ecosystem A's header only ever
  sees/lists Ecosystem A's users (never B's) — covers spec.md Acceptance
  Scenario US1-1; also assert a request bearing a valid access token issued
  under Ecosystem A combined with Ecosystem B's header does not expose or
  mutate Ecosystem B's data — covers US1-2 (per `contracts/ecosystem-scoping.md`)
- [X] T012 [P] [US1] Create `api/Ecosystems/Tests/EcosystemResolutionTest.php`
  (extends `Infrastructure\Testing\TestCase`, uses `RefreshDatabase`): assert a
  tenant-scoped request with no ecosystem header is rejected (US1-3), a request
  with an ecosystem id/name that matches no `Ecosystem` row is rejected (US1-4),
  and a non-numeric `ecosystem-id` header value is rejected (Edge Case) — all per
  `contracts/ecosystem-scoping.md`'s rejection contract

**Checkpoint**: `api/Ecosystems/Tests/*` passes independently; tenant isolation
and the FR-012 guard are both proven by automated tests.

---

## Phase 4: User Story 2 - Trust that login, refresh, and logout work (Priority: P2)

**Goal**: Prove the `LoginProxy`/Passport authentication flow works end-to-end on
both happy and rejection paths.

**Independent Test**: `vendor/bin/phpunit api/Users/Tests/` — passes using only
Foundational-phase fixtures (`UserFactory`, `SetsUpPassportOAuthClient`), no
dependency on User Story 1's isolation assertions.

### Tests for User Story 2

- [X] T013 [P] [US2] Create `api/Users/Tests/LoginTest.php` (extends
  `Infrastructure\Testing\TestCase`, uses `RefreshDatabase` and
  `SetsUpPassportOAuthClient` from T008): assert `POST /api/login` with valid
  credentials + valid ecosystem header returns `token_type`, `access_token`,
  `refresh_token`, `expires_in`, and `ecosystem_id` matching the resolved
  ecosystem, plus a `refreshToken` cookie (US2-1); assert an unknown email and a
  wrong password both return 401 with no token issued (US2-2); assert login
  without a resolvable ecosystem header is rejected per the T010 guard (Edge
  Case) — per `contracts/auth-endpoints.md`
- [X] T014 [P] [US2] Create `api/Users/Tests/TokenLifecycleTest.php` (extends
  `Infrastructure\Testing\TestCase`, uses `RefreshDatabase` and
  `SetsUpPassportOAuthClient` from T008): assert `POST /api/login/refresh` with a
  valid refresh cookie returns a new access token (US2-3); assert a missing,
  expired, or already-used refresh token returns 401 with no new token issued
  (US2-4, Edge Case: replay); assert `POST /api/logout` revokes the access token
  and its refresh token and clears the cookie, then a follow-up authenticated
  request with the same access token fails and a follow-up refresh with the same
  refresh token fails (US2-5); assert calling logout twice does not error
  unexpectedly (Edge Case) — per `contracts/auth-endpoints.md`

**Checkpoint**: `api/Users/Tests/*` passes independently; login, refresh, and
logout are all proven correct on happy and rejection paths.

---

## Phase 5: User Story 3 - Fast, reliable feedback for future feature work (Priority: P3)

**Goal**: Confirm the new suites are deterministic and require no undocumented
manual setup, so they stay part of routine workflow instead of being skipped.

**Independent Test**: Run the full targeted suite twice in a row and diff results;
run it on a fresh checkout following only `quickstart.md`.

- [X] T015 [US3] Run `vendor/bin/phpunit --testsuite Api` twice consecutively;
  confirm identical pass/fail results both times (no test leaks state via
  `RefreshDatabase` misuse or shared fixtures) and record total run time against
  the <2 minute budget from spec.md SC-004 — validates against
  `specs/001-multitenancy-auth-tests/quickstart.md` ("Validate determinism")
- [X] T016 [US3] Follow `specs/001-multitenancy-auth-tests/quickstart.md` from a
  clean state (no prior `passport:install`, no manually seeded OAuth client) and
  confirm the suite runs with zero undocumented manual steps beyond
  `composer install`

**Checkpoint**: Suite is proven deterministic and self-contained — safe to run on
every change without special setup.

---

## Phase 6: Polish & Cross-Cutting Concerns

**Purpose**: Close the loop with the spec/roadmap and constitution.

- [X] T017 [P] Update `README.md`'s Roadmap section to remove/check off "Add
  automated tests for multitenancy and authentication flows," now delivered by
  this feature
- [X] T018 Re-run the full suite (`vendor/bin/phpunit --testsuite Api`) and
  cross-check every acceptance scenario in `specs/001-multitenancy-auth-tests/spec.md`
  against an assertion in T011-T014, confirming spec.md SC-001 (100% coverage)

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No dependencies — start immediately
- **Foundational (Phase 2)**: Depends on Setup (needs `phpunit.xml` env vars from
  T002 for factories/OAuth bootstrap to be meaningful) — BLOCKS all user stories
- **User Stories (Phase 3-5)**: All depend on Foundational phase completion; US1
  and US2 are independent of each other; US3 depends on US1 and US2's test files
  existing (it validates them, doesn't add new assertions)
- **Polish (Phase 6)**: Depends on US1 and US2 being complete (T018 needs their
  test files to exist)

### User Story Dependencies

- **User Story 1 (P1)**: Can start after Foundational (Phase 2) — no dependency
  on US2
- **User Story 2 (P2)**: Can start after Foundational (Phase 2) — no dependency
  on US1 (uses the same Foundational fixtures/bootstrap, but asserts unrelated
  behavior)
- **User Story 3 (P3)**: Functionally depends on US1 + US2 test files existing,
  since it validates their determinism/setup story rather than adding new
  behavior of its own

### Parallel Opportunities

- T004, T005 in parallel (different model files)
- T006, T007 in parallel once T004/T005 land (different factory files)
- T011, T012 in parallel (different test files, both only need Phase 2 complete)
- T013, T014 in parallel (different test files, both only need Phase 2 complete)
- US1 (T011-T012) and US2 (T013-T014) can be executed in parallel by different
  people/agents once Phase 2 is done — they touch entirely different files

---

## Parallel Example: Foundational + User Stories 1 & 2

```bash
# Once Setup (Phase 1) is done:
Task: "Add HasFactory to Api\\Ecosystems\\Models\\Ecosystem in api/Ecosystems/Models/Ecosystem.php"
Task: "Add HasFactory to Infrastructure\\Auth\\User in infrastructure/Auth/User.php"

# After T004/T005:
Task: "Create database/factories/EcosystemFactory.php"
Task: "Create database/factories/UserFactory.php"

# Once Phase 2 (T004-T010) is fully complete, US1 and US2 in parallel:
Task: "Create api/Ecosystems/Tests/EcosystemIsolationTest.php"
Task: "Create api/Ecosystems/Tests/EcosystemResolutionTest.php"
Task: "Create api/Users/Tests/LoginTest.php"
Task: "Create api/Users/Tests/TokenLifecycleTest.php"
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1: Setup (T001-T003)
2. Complete Phase 2: Foundational (T004-T010) — this alone also fixes the real
   FR-012 tenant-isolation defect, independent of any test being written yet
3. Complete Phase 3: User Story 1 (T011-T012)
4. **STOP and VALIDATE**: `vendor/bin/phpunit api/Ecosystems/Tests/` all green
5. This is already a meaningful, shippable increment: the skeleton's core
   multitenancy guarantee is now both enforced and proven

### Incremental Delivery

1. Setup + Foundational → fixtures, OAuth test bootstrap, and the FR-012 fix ready
2. Add User Story 1 → tenant isolation proven → mergeable on its own
3. Add User Story 2 → auth flows proven → mergeable on its own
4. Add User Story 3 → determinism/no-manual-steps confirmed
5. Polish → roadmap updated, full coverage cross-checked against spec.md

---

## Notes

- [P] tasks touch different files and have no incomplete dependency between them
- Every test task cites the exact spec.md Acceptance Scenario(s) and
  contracts/*.md section it satisfies, for direct traceability back to spec.md
- T010 (the FR-012 fix) is real production code, not a test — it is included in
  Foundational because both US1 and US2 tests need the rejection behavior to
  exist to assert against it
- Commit after each task or logical group; stop at either Phase 3 or Phase 4
  checkpoint to validate that story independently before continuing
