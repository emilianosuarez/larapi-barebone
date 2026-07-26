# Tasks: Improve Ecosystem Resolution and Validation

**Input**: Design documents from `/specs/002-ecosystem-resolution-validation/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/, quickstart.md (all present)

**Tests**: Every behavior change in this feature has a directly corresponding
test task — this is a correctness/status-code feature, so test coverage is
not optional here (Constitution Principle VI).

**Organization**: Tasks are grouped by user story to enable independent
implementation and testing of each story.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (US1, US2, US3)
- Every task includes an exact file path

---

## Phase 1: Setup

**Purpose**: None needed — this feature reuses all infrastructure (SQLite
test DB, factories, testing harness) established by
`001-multitenancy-auth-tests`. No setup tasks.

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: The exception family every user story's tests and production
code changes depend on.

**⚠️ CRITICAL**: No user story work can be verified until this phase is
complete.

- [X] T001 [P] Create `infrastructure/Context/Exceptions/EcosystemResolutionException.php`:
  a marker interface with no methods, per data-model.md
- [X] T002 [P] Create `infrastructure/Context/Exceptions/MissingEcosystemIdentifierException.php`:
  extends `Symfony\Component\HttpKernel\Exception\BadRequestHttpException`,
  implements `EcosystemResolutionException`, message "Ecosystem identifier is
  required (ecosystem-id or ecosystem-name header)." (depends on T001)
- [X] T003 [P] Create `infrastructure/Context/Exceptions/InvalidEcosystemIdentifierException.php`:
  extends `BadRequestHttpException`, implements `EcosystemResolutionException`,
  message "Ecosystem identifier is malformed." (depends on T001)
- [X] T004 [P] Create `infrastructure/Context/Exceptions/UnknownEcosystemException.php`:
  extends `Symfony\Component\HttpKernel\Exception\NotFoundHttpException`,
  implements `EcosystemResolutionException`, message "Ecosystem not found."
  (depends on T001)
- [X] T005 Update `infrastructure/Lib/Helper.php`: change `getEcosystem()` to
  throw `UnknownEcosystemException` instead of the raw
  `new NotFoundHttpException(__("Ecosystem not found"))`; update the `use`
  imports accordingly (remove the now-unused `NotFoundHttpException` import,
  add `UnknownEcosystemException`) (depends on T004)
- [X] T006 Update `infrastructure/Context/RequestContext.php`'s
  `setEcosystemFromRequest()`: when `$ecosystemId` is present, validate it
  with `preg_match('/^\d+$/', (string) $ecosystemId)` before calling
  `Helper::setEcosystemById()`, throwing `InvalidEcosystemIdentifierException`
  on failure (per research.md R2/R3 — validate only here, not inside
  `Helper::setEcosystemById()`); change the final `else` branch (neither
  identifier present) to throw `MissingEcosystemIdentifierException` instead
  of the old `EcosystemNotResolvedException`; update `use` imports (depends
  on T002, T003)
- [X] T007 Delete `infrastructure/Context/Exceptions/EcosystemNotResolvedException.php`
  (fully superseded by T002/T006 — research.md R5) (depends on T006)

**Checkpoint**: Production code now throws the correct, named exception for
every resolution-failure path; ready for tests to verify the resulting HTTP
behavior.

---

## Phase 3: User Story 1 - Distinguish "malformed request" from "unknown tenant" (Priority: P1) 🎯 MVP

**Goal**: A request with no ecosystem identifier gets `400`; a request with
an identifier that matches nothing still gets `404`.

**Independent Test**: `vendor/bin/phpunit api/Ecosystems/Tests/EcosystemResolutionTest.php`
after only Phase 2 is complete.

### Tests for User Story 1

- [X] T008 [US1] Update `api/Ecosystems/Tests/EcosystemResolutionTest.php`:
  change `test_request_without_any_ecosystem_header_is_rejected()`'s
  assertion from `assertNotFound()` to `assertStatus(400)` — covers
  Acceptance Scenario US1-1
- [X] T009 [US1] In the same file, add
  `test_request_with_empty_ecosystem_id_header_is_treated_as_missing()`:
  send `x-testapp-ecosystem-id: ''` (empty value) and assert `400` (same
  path as "absent entirely," per FR-004 / spec.md Edge Cases)
- [X] T010 [US1] Confirm (no code change expected, just re-run) that
  `test_request_with_nonexistent_ecosystem_id_is_rejected()` and
  `test_request_with_nonexistent_ecosystem_name_is_rejected()` in the same
  file still assert `404` and still pass unchanged — covers Acceptance
  Scenario US1-2
- [X] T011 [US1] Update `api/Users/Tests/LoginTest.php`:
  change `test_login_without_a_resolvable_ecosystem_is_rejected()`'s
  assertion from `assertNotFound()` to `assertStatus(400)`, to match the
  corrected contract on this second, independently-covered endpoint

**Checkpoint**: `EcosystemResolutionTest.php` and `LoginTest.php` both green;
400-vs-404 split is proven on two different endpoints.

---

## Phase 4: User Story 2 - Reject malformed ecosystem-id before the database (Priority: P2)

**Goal**: A non-numeric `ecosystem-id` is rejected as `400` deterministically,
not as an incidental side effect of a database lookup.

**Independent Test**: Same file as US1, but this story's specific assertion
can be verified in isolation by running only its test method.

### Tests for User Story 2

- [X] T012 [US2] Update `api/Ecosystems/Tests/EcosystemResolutionTest.php`:
  change `test_request_with_non_numeric_ecosystem_id_is_rejected()`'s
  assertion from `assertNotFound()` to `assertStatus(400)` — covers
  Acceptance Scenario US2-1; update its docblock to note this is now an
  explicit validation guarantee, not incidental SQLite behavior
- [X] T013 [P] [US2] In the same file, add
  `test_request_with_negative_or_decimal_ecosystem_id_is_rejected()`:
  parameterized-style coverage (or a small loop/data provider) over `"-1"`
  and `"1.5"` asserting `400` for both — reinforces US2-1 against the exact
  malformed-input examples named in spec.md's acceptance scenario
- [X] T014 [P] [US2] In the same file, add
  `test_request_with_large_numeric_ecosystem_id_is_not_treated_as_malformed()`:
  a large-but-well-formed numeric `ecosystem-id` (e.g. `"999999999"`) that
  matches no row asserts `404`, not `400` — covers Acceptance Scenario US2-2
  and the Edge Case distinguishing "well-formed but unknown" from
  "malformed"

**Checkpoint**: Malformed vs. well-formed-but-unknown `ecosystem-id` values
are both correctly and deterministically classified, independent of database
engine.

---

## Phase 5: User Story 3 - One consistent failure family (Priority: P3)

**Goal**: All three resolution-failure exceptions are provably one documented
family, distinct from the unrelated CRUD-facing exception.

**Independent Test**: `vendor/bin/phpunit infrastructure/Context/Tests/EcosystemResolutionExceptionsTest.php`
alone — no HTTP/DB required.

### Tests for User Story 3

- [X] T015 [US3] Create `infrastructure/Context/Tests/EcosystemResolutionExceptionsTest.php`
  (plain PHPUnit `TestCase`, no Laravel bootstrap required — pure PHP
  assertions): assert `MissingEcosystemIdentifierException` and
  `InvalidEcosystemIdentifierException` are both `instanceof EcosystemResolutionException`
  and `getStatusCode() === 400`; assert `UnknownEcosystemException` is
  `instanceof EcosystemResolutionException` and `getStatusCode() === 404` —
  covers Acceptance Scenario US3-1
- [X] T016 [US3] In the same file, add an assertion that
  `Api\Ecosystems\Exceptions\EcosystemNotFoundException` is **not**
  `instanceof EcosystemResolutionException` — covers Acceptance Scenario
  US3-2 / FR-006

**Checkpoint**: The exception family is verified structurally, independent
of the HTTP-level tests in Phases 3-4.

---

## Phase 6: Polish & Cross-Cutting Concerns

- [X] T017 Run the full suite (`vendor/bin/phpunit`) twice consecutively;
  confirm identical results both times and total runtime stays under the
  2-minute budget (spec.md SC-004, matching the bar already established by
  `001-multitenancy-auth-tests`)
- [X] T018 Cross-check every acceptance scenario in
  `specs/002-ecosystem-resolution-validation/spec.md` against an assertion
  added/updated in T008-T016, confirming SC-001 (100% coverage) and SC-002
  (status-code-based client disambiguation is verifiable)
- [X] T019 Confirm (no code change expected) that
  `api/Ecosystems/Tests/EcosystemIsolationTest.php` from the prior feature
  still passes unmodified — it uses `RequestContext::setEcosystemId()`
  directly for fixture setup rather than the header/exception path this
  feature changes, so it should be unaffected; this closes SC-003

---

## Dependencies & Execution Order

### Phase Dependencies

- **Foundational (Phase 2)**: No dependencies (reuses prior feature's
  infra) — BLOCKS all user stories; T001 blocks T002-T004 (interface must
  exist first); T004 blocks T005; T002+T003 block T006; T006 blocks T007
- **User Stories (Phase 3-5)**: All depend on Foundational phase completion;
  US1, US2, and US3 are independent of each other (different assertions,
  US1/US2 share a file but not a test method, US3 is a wholly separate file)
- **Polish (Phase 6)**: Depends on Phases 3-5 being complete

### Parallel Opportunities

- T001 first; then T002, T003, T004 in parallel (different files, all only
  depend on T001)
- T013, T014 in parallel with each other (same file, additive new test
  methods with no shared mutable state — safe to author in either order,
  though as a single file only one edit lands at a time in practice)
- Phase 3 (US1) and Phase 5 (US3) can be worked in parallel once Phase 2 is
  done — they touch entirely different files. Phase 4 (US2) shares
  `EcosystemResolutionTest.php` with Phase 3, so within that file the edits
  are sequential even though they're conceptually independent stories.

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 2: Foundational (T001-T007) — this alone already fixes the
   two real defects (wrong status code for missing identifier; unnamed
   exception for unknown identifier)
2. Complete Phase 3: User Story 1 (T008-T011)
3. **STOP and VALIDATE**: `vendor/bin/phpunit api/Ecosystems/Tests/EcosystemResolutionTest.php api/Users/Tests/LoginTest.php`
   all green
4. This is already a meaningful, shippable increment: the core 400-vs-404
   distinction is proven

### Incremental Delivery

1. Foundational → exception family + corrected production code ready
2. Add User Story 1 → status-code split proven → mergeable on its own
3. Add User Story 2 → malformed-input validation proven independent of DB
   engine → mergeable on its own
4. Add User Story 3 → exception family structurally verified
5. Polish → determinism re-confirmed, full spec.md coverage cross-checked,
   prior feature's isolation tests confirmed unaffected

---

## Notes

- [P] tasks touch different files (or, for T013/T014, are additive to the
  same file with no ordering dependency) and have no incomplete dependency
  between them
- Every test task cites the exact spec.md Acceptance Scenario(s) it
  satisfies, for direct traceability
- T007 (deleting the superseded exception) is placed at the end of
  Foundational, after T006 has already stopped referencing it, so nothing is
  ever left in a broken intermediate state
- Commit after each phase checkpoint
