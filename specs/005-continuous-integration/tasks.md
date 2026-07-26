# Tasks: Continuous Integration for the Test Suite

**Input**: Design documents from `/specs/005-continuous-integration/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/, quickstart.md (all present)

## Format: `[ID] [P?] [Story] Description`

---

## Phase 1: Setup

None — this feature has no prerequisite infrastructure beyond what
001-004 already established.

---

## Phase 2: Foundational (Blocking Prerequisites)

- [X] T001 Add a fixed, non-secret test-only `APP_KEY` to `phpunit.xml`'s
  `<php>` block (generated via `base64_encode(random_bytes(32))`,
  `base64:`-prefixed to match `php artisan key:generate`'s format), with a
  comment noting it is test-only and protects nothing beyond a single test
  run (research.md R2, FR-002, FR-006)
- [X] T002 Verify the fix per quickstart.md: temporarily move `.env` aside,
  run `vendor/bin/phpunit`, confirm all 45 tests pass with no `.env`
  present, then restore `.env`

**Checkpoint**: The suite is provably CI-safe from a clean checkout before
any workflow file is even written.

---

## Phase 3: User Story 1 - Trust that a broken change can't merge unnoticed (P1) 🎯 MVP

**Independent Test**: Push a commit and observe the Actions run.

- [X] T003 [US1] Create `.github/workflows/tests.yml` per
  contracts/ci-workflow.md: triggers on `push` and `pull_request` (FR-001);
  checkout, `shivammathur/setup-php` with PHP 8.4 and extensions
  `mbstring`, `xml`, `bcmath`, `pdo_sqlite`, `sqlite3`; `composer install
  --prefer-dist --no-progress`; `vendor/bin/phpunit` (FR-003, FR-004)
- [ ] T004 [US1] Push this feature's branch (or open a PR) and confirm in
  GitHub's Actions tab that the workflow runs and succeeds on the current,
  now-fixed `main`-equivalent state (US1-1, US1-2, SC-001, SC-002)
- [ ] T005 [US1] Temporarily introduce a one-line failing assertion in any
  existing test, push, confirm the workflow fails and names the failing
  test, then revert the deliberate breakage (US1-3, SC-003)
- [ ] T006 [US1] Confirm the observed CI run duration is in the same order
  of magnitude as local runtime (~20-30s) plus fixed setup overhead, not
  minutes-long or hanging (US1-4, SC-004)

**Checkpoint**: CI is live, verified both green and red, and fast enough to
be practical.

---

## Phase 4: Polish & Cross-Cutting Concerns

- [X] T007 Run the full local suite (`vendor/bin/phpunit`) once more after
  all changes to confirm no regression from the `APP_KEY` addition itself
- [ ] T008 Cross-check every acceptance scenario in
  `specs/005-continuous-integration/spec.md` against T002-T006, confirming
  SC-001 through SC-004

---

## Dependencies & Execution Order

- Foundational (T001-T002) blocks User Story 1 — the workflow would be
  pointless to verify while the suite still fails on a clean checkout
- T003 blocks T004-T006 (need the workflow to exist before observing runs)
- T005 must be reverted before T006/T007 (don't leave a deliberately broken
  test in the tree)
- Polish (T007-T008) depends on User Story 1 being complete

---

## Implementation Strategy

### MVP First (and only — this feature has a single user story)

1. Foundational (T001-T002) — prove the suite is clean-checkout-safe
2. User Story 1 (T003-T006) — stand up and verify the workflow, both green
   and red paths
3. **STOP and VALIDATE** — this feature is complete once T006 passes

---

## Notes

- This feature has one user story by design (spec.md has no P2/P3) — CI
  existing at all is the whole deliverable; there's no smaller independently
  valuable slice to sequence separately.
- T005's deliberate-breakage step must not be left committed — revert it
  in the same session before finishing.
- Commit after the checkpoint in Phase 3.
