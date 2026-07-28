# Tasks: Rate Limit Authentication Endpoints

**Input**: Design documents from `/specs/007-auth-rate-limiting/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/, quickstart.md (all present)

## Format: `[ID] [P?] [Story] Description`

---

## Phase 1: Setup

None — reuses existing test infrastructure from 001-006.

---

## Phase 2: Foundational (Blocking Prerequisites)

- [X] T001 In `infrastructure/Http/RouteServiceProvider.php`'s `boot()`,
  register three new named limiters alongside the existing `'api'` one:
  `login` (`[Limit::perMinute(5)->by($ip.'|'.$request->input('email')), Limit::perMinute(20)->by($ip)]`),
  `password-forgot` (same shape, keyed by `identifier`, 3/min and 10/min),
  `password-reset` (`Limit::perMinute(10)->by($ip)` only) (research.md R1-R2,
  data-model.md)
- [X] T002 In `infrastructure/Auth/routes_public.php`, chain
  `->middleware('throttle:login')` onto the `POST /login` route,
  `->middleware('throttle:password-forgot')` onto `POST /password/forgot`,
  and `->middleware('throttle:password-reset')` onto `POST /password/reset`
  — leave `POST /login/refresh` untouched (research.md R3, FR-008)

**Checkpoint**: The three limiters exist and are wired to their routes,
stacked on top of the unchanged general `'api'` limiter.

---

## Phase 3: User Story 1 - Stop unrestricted password guessing (Priority: P1) 🎯 MVP

**Independent Test**: `vendor/bin/phpunit --filter test_login infrastructure/Auth/Tests/AuthRateLimitingTest.php`

- [X] T003 [US1] Create `infrastructure/Auth/Tests/AuthRateLimitingTest.php`
  (extends `Infrastructure\Testing\TestCase`): assert the 6th `POST /api/login`
  attempt within a minute for the same (source, email) returns `429`, while
  the prior 5 return `401` (wrong credentials, proving the request reached
  normal handling until the limit hit) (US1-1, US1-2, SC-002); assert the
  21st attempt across *different* emails from the same source also returns
  `429` (US1-3); assert that traveling past the 1-minute window
  (`$this->travel(61)->seconds()`) allows a subsequent attempt through
  again (US1-4)

**Checkpoint**: Login throttling proven correct, including the two-tier
and window-expiry behavior.

---

## Phase 4: User Story 2 - Stop forgot-password from being hammered (Priority: P2)

**Independent Test**: Same file, forgot-focused test methods.

- [X] T004 [P] [US2] In the same file, add: the 4th `POST /api/password/forgot`
  attempt within a minute for the same (source, identifier) returns `429`
  (US2-1); the 11th attempt across different identifiers from the same
  source also returns `429` (US2-2)

**Checkpoint**: Forgot-password throttling proven correct.

---

## Phase 5: User Story 3 - Stop reset-token guessing (Priority: P3)

**Independent Test**: Same file, reset-focused test method.

- [X] T005 [P] [US3] In the same file, add: the 11th `POST /api/password/reset`
  attempt within a minute from the same source returns `429` (US3-1)

**Checkpoint**: Reset throttling proven correct.

---

## Phase 6: Polish & Cross-Cutting Concerns

- [X] T006 Run the full suite (`vendor/bin/phpunit`) twice consecutively;
  confirm identical results and total runtime stays under 2 minutes (SC-004)
- [X] T007 Cross-check every acceptance scenario in
  `specs/007-auth-rate-limiting/spec.md` against T003-T005, confirming
  SC-001 and SC-002
- [X] T008 Confirm (no code change expected) that all tests from `001`-`006`
  still pass unmodified — including that no *other* endpoint's requests are
  newly rate-limited by mistake — closes SC-003

---

## Dependencies & Execution Order

- Foundational (T001-T002) blocks all user stories
- US1 (T003), US2 (T004), US3 (T005) are independent of each other —
  additive test methods in the same file, no shared mutable state
- Polish (T006-T008) depends on all three stories being complete

### Parallel Opportunities

- T004 and T005 can be authored in parallel with each other (and after
  T003 establishes the file) — different test methods, no ordering
  dependency

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Foundational (T001-T002) — all three limiters wired, since they're one
   cohesive provider change
2. User Story 1 (T003) — login throttling proven
3. **STOP and VALIDATE** — already closes the highest-priority gap

### Incremental Delivery

Foundational → US1 → US2 → US3 → Polish, each independently mergeable.

---

## Notes

- Every test task cites its spec.md Acceptance Scenario(s) for traceability
- T001 registers all three limiters together since they're one small,
  cohesive change to one file — splitting it into three tasks would add
  bookkeeping without reducing risk
- Commit after the Phase 3 checkpoint (MVP) and again after Polish
