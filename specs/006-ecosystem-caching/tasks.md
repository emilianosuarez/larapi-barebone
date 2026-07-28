# Tasks: Remove Dead Cache Utility and Cache Ecosystem Resolution

**Input**: Design documents from `/specs/006-ecosystem-caching/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/, quickstart.md (all present)

## Format: `[ID] [P?] [Story] Description`

---

## Phase 1: Setup

None — reuses existing test/factory infrastructure from 001-005.

---

## Phase 2: User Story 1 - Remove the broken cache utility (Priority: P1) 🎯 MVP

**Independent Test**: `grep -rn "CacheClient" --include="*.php" .` (excluding vendor) returns nothing; full suite still passes.

- [X] T001 [P] [US1] Delete `infrastructure/Lib/CacheClient.php`
  (research.md R1)
- [X] T002 [P] [US1] Remove `'localKeysPrefixPattern'` and
  `'redis_connection'` keys from `config/cache.php` — orphaned, only ever
  consumed by the deleted `CacheClient` (FR-001)
- [X] T003 [US1] Run the full suite (`vendor/bin/phpunit`) and confirm it
  passes unchanged, proving nothing depended on `CacheClient` (US1-2)

**Checkpoint**: Dead, broken code is gone; nothing regressed.

---

## Phase 3: User Story 2 - Activate the skeleton's declared Redis cache (Priority: P1)

**Independent Test**: Inspect config per quickstart.md; confirm the `redis` store's connection and `.env.example`'s default.

- [X] T004 [P] [US2] In `config/cache.php`, change the `redis` store's
  `'connection'` from `'default'` to `'cache'` (research.md R2, FR-002)
- [X] T005 [P] [US2] In `.env.example`, set `CACHE_DRIVER=redis` (research.md
  R3, FR-003)
- [X] T006 [US2] Manually verify (per quickstart.md, requires a local Redis
  server — already confirmed reachable): boot the app with the updated
  `.env.example`-derived config and confirm cache writes land in Redis
  database index 1 (`redis-cli -n 1`), not index 0

**Checkpoint**: Redis is the real, correctly-isolated cache backend by
default.

---

## Phase 4: User Story 3 - Cache Ecosystem resolution, invalidated on mutation (Priority: P2)

**Independent Test**: `vendor/bin/phpunit api/Ecosystems/Tests/EcosystemCacheTest.php`

- [X] T007 [US3] Add `ecosystemCacheKeyById(int $id): string` and
  `ecosystemCacheKeyByName(string $name): string` as `public static`
  methods on `Infrastructure\Lib\Helper` (research.md R4, keeps key format
  shared between reader and invalidator)
- [X] T008 [US3] Update `Helper::getEcosystem()` to wrap its
  `Ecosystem::find($ecosystemId)` call in
  `Cache::remember(self::ecosystemCacheKeyById($ecosystemId), now()->addHour(), fn () => Ecosystem::find($ecosystemId))`,
  keeping the existing null-check/`UnknownEcosystemException` throw
  *after* the cache call (research.md R5, FR-004, FR-006) (depends on T007)
- [X] T009 [US3] Update `Helper::getEcosystemIdFromName()` to wrap its
  `Ecosystem::getByName($ecosystemName)` lookup the same way, caching the
  resolved id under `ecosystemCacheKeyByName()` (FR-004, FR-006) (depends
  on T007)
- [X] T010 [US3] Add `?string $previousName = null` as a second, optional
  constructor parameter to `api/Ecosystems/Events/EcosystemWasUpdated.php`
  (research.md R6)
- [X] T011 [US3] Update `Api\Ecosystems\Services\EcosystemService::update()`
  to capture `$previousName = $ecosystem->name` *before* calling
  `$this->ecosystemRepository->update(...)`, and pass it into the
  `EcosystemWasUpdated` event (research.md R6) (depends on T010)
- [X] T012 [US3] Create `api/Ecosystems/Listeners/InvalidateEcosystemCache.php`:
  a `handle($event)` method that forgets `ecosystemCacheKeyById($event->ecosystem->id)`
  and `ecosystemCacheKeyByName($event->ecosystem->name)`, plus, when the
  event is an `EcosystemWasUpdated` with a `$previousName` different from
  the current name, also forgets `ecosystemCacheKeyByName($event->previousName)`
  (research.md R7, FR-005) (depends on T007, T010)
- [X] T013 [US3] Register `InvalidateEcosystemCache` in
  `api/Ecosystems/EcosystemServiceProvider.php`'s existing `$listen` array
  for all three events (`EcosystemWasCreated`, `EcosystemWasUpdated`,
  `EcosystemWasDeleted`) (depends on T012)
- [X] T013b Register `Api\Ecosystems\EcosystemServiceProvider::class` in
  `config/app.php`'s `providers` array — discovered while manually
  verifying T013 that the provider (and its three structurally-identical,
  equally-unregistered siblings for Users/Roles/Permissions) was never
  booted at all, so `$listen` had no effect regardless of its contents
  (research.md R8; added in-flight, not part of the original plan)
- [X] T014 [US3] Create `api/Ecosystems/Tests/EcosystemCacheTest.php`
  (extends `Infrastructure\Testing\TestCase`, `RefreshDatabase`): assert a
  second resolution of the same Ecosystem (by id, and separately by name)
  doesn't issue a fresh database query (e.g. via `DB::listen()` query
  counting, or by deleting the row directly — bypassing the service/events —
  and confirming resolution still succeeds from cache) (US3-1); assert
  renaming an Ecosystem via `PATCH /api/ecosystems/{id}` (with an
  authorized caller, per `003`'s ACL-grant pattern) makes the very next
  resolution by old name fail (unknown), by new name succeed, and by id
  reflect the new name (US3-2); assert deleting via
  `DELETE /api/ecosystems/{id}` makes the next resolution attempt behave as
  "unknown ecosystem" per `002`'s contract, not a stale hit (US3-3); assert
  an unresolvable identifier is not falsely cached as valid across repeated
  attempts, including after a matching Ecosystem is subsequently created
  (US3-4) (depends on T008, T009, T012, T013)

**Checkpoint**: Ecosystem resolution is cached, correctly invalidated, and
the full cache-behavior contract is proven by tests.

---

## Phase 5: Polish & Cross-Cutting Concerns

- [X] T015 Run the full suite (`vendor/bin/phpunit`) twice consecutively;
  confirm identical results and total runtime stays under 2 minutes (SC-006)
- [X] T016 Cross-check every acceptance scenario in
  `specs/006-ecosystem-caching/spec.md` against T003-T014, confirming
  SC-001 through SC-004
- [X] T017 Confirm (no code change expected) that all tests from
  `001`-`005` still pass unmodified — closes SC-005

---

## Dependencies & Execution Order

- US1 (T001-T003) has no dependencies — start immediately
- US2 (T004-T006) is independent of US1 — different files, can proceed in
  parallel
- US3 (T007-T014) is independent of US1/US2 in principle, but T008/T009
  read cleaner once `CacheClient` is gone (no confusion about which cache
  mechanism to use) — sequence after US1 for clarity, though not a hard
  blocker
- Within US3: T007 blocks T008/T009/T012; T010 blocks T011/T012; T012
  blocks T013; T013 blocks T014 (needs invalidation wired to observe it)
- Polish (T015-T017) depends on all three stories being complete

### Parallel Opportunities

- T001+T002 in parallel (different files)
- T004+T005 in parallel (different files)
- T007 alone first in US3, then T010 can proceed in parallel with
  T008/T009 (different files/concerns)

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. User Story 1 (T001-T003) — remove the landmine
2. **STOP and VALIDATE** — already a meaningful, shippable increment on
   its own (a broken utility is gone)

### Incremental Delivery

1. US1 → dead code gone
2. US2 → Redis actually active as the cache backend
3. US3 → the actual performance win, correctly invalidated
4. Polish → determinism and full regression confirmed

---

## Notes

- Every test task cites its spec.md Acceptance Scenario(s) for traceability
- T011/T012 together are the one production-code addition beyond
  plumbing/config — the rest of US3 is genuinely new caching logic in
  `Helper`, not a fix to existing behavior
- Commit after each phase checkpoint
