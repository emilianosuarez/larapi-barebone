# Tasks: Automated Tests for Forgot/Reset Password

**Input**: Design documents from `/specs/004-password-reset-tests/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/, quickstart.md (all present)

## Format: `[ID] [P?] [Story] Description`

---

## Phase 1: Setup

None needed — reuses `001-multitenancy-auth-tests`'s SQLite/testing infra.

---

## Phase 2: Foundational (Blocking Prerequisites)

- [X] T001 Fix `infrastructure/Auth/Services/PasswordResetService.php`'s
  `forgot()`: when `UserRepository::getByEmail()` returns null, skip
  token/notification and return the same generic `200` response shape as
  the success case instead of throwing `UserNotFoundException` (research.md
  R1, FR-002)
- [X] T002 [P] Fix `infrastructure/Auth/Requests/ResetPasswordRequest.php`:
  change `'password' => 'required|string'` to
  `'password' => 'required|string|confirmed'` (research.md R2, FR-005)

**Checkpoint**: Both real defects fixed; ready for tests to verify.

---

## Phase 3: User Story 1 - Trust that requesting a reset works without leaking accounts (P1) 🎯 MVP

**Independent Test**: `vendor/bin/phpunit --filter PasswordResetTest::.*forgot infrastructure/Auth/Tests/PasswordResetTest.php` (or the whole file)

- [X] T003 [US1] Create `infrastructure/Auth/Tests/PasswordResetTest.php`
  (extends `Infrastructure\Testing\TestCase`, `RefreshDatabase`): using
  `Mail::fake()`, assert `POST /password/forgot` with an existing user's
  email returns 200 with the documented generic shape and queues a
  `PasswordResetMail` for that user (US1-1); the same call with a
  nonexistent email returns the identical status/shape and queues nothing
  (US1-2); the same existing email but with the request scoped to a
  *different* Ecosystem than the user belongs to behaves like US1-2 (US1-3)

**Checkpoint**: Enumeration-safety and the happy path are both proven.

---

## Phase 4: User Story 2 - Trust that completing a reset works, safely (P2)

**Independent Test**: Same file, reset-focused test methods.

- [X] T004 [US2] In the same file, add: a valid token (captured from the
  faked `PasswordResetMail`) plus matching password/confirmation →
  `POST /password/reset` succeeds, and a subsequent `POST /api/login`
  succeeds with the new password and fails (`401`) with the old one (US2-1,
  requires `SetsUpPassportOAuthClient` per research.md R5)
- [X] T005 [P] [US2] In the same file, add: mismatched
  `password`/`password_confirmation` → `422`, and the original password
  still logs in successfully afterward (US2-2, proves FR-005's fix)
- [X] T006 [P] [US2] In the same file, add: an invalid/unknown token is
  rejected and the original password still works (US2-3)
- [X] T007 [US2] In the same file, add: a token used successfully once,
  then reused → the second attempt is rejected, and the password from the
  first reset remains in effect (US2-4) (depends on T004's happy-path
  pattern)

**Checkpoint**: Full reset lifecycle proven correct, including the two
fixed defects.

---

## Phase 5: Polish & Cross-Cutting Concerns

- [X] T008 Run the full suite (`vendor/bin/phpunit`) twice consecutively;
  confirm identical results and total runtime stays under 2 minutes (SC-004)
- [X] T009 Cross-check every acceptance scenario in
  `specs/004-password-reset-tests/spec.md` against T003-T007, confirming
  SC-001 and SC-002
- [X] T010 Confirm (no code change expected) that all tests from
  `001-multitenancy-auth-tests`, `002-ecosystem-resolution-validation`, and
  `003-roles-permissions-acl-tests` still pass unmodified — closes SC-003

---

## Dependencies & Execution Order

- Foundational (T001-T002) blocks all user stories
- T001, T002 are independent of each other (different files)
- US1 (T003) is independent of US2 (T004-T007) — T004 must land before T007
  (T007 builds on the "happy path then reuse" pattern), T005/T006 are
  independent additions to the same file
- Polish (T008-T010) depends on both stories being complete

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Foundational (T001-T002) — both real fixes, independent of any test
2. User Story 1 (T003) — enumeration-safety proven
3. **STOP and VALIDATE** — already a meaningful, shippable increment

### Incremental Delivery

Foundational → US1 → US2 → Polish, each independently mergeable.

---

## Notes

- Every test task cites its spec.md Acceptance Scenario(s) for traceability
- Both fixes land in Foundational so User Story tests assert the corrected
  behavior directly
- Commit after each phase checkpoint
