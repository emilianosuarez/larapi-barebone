# Implementation Plan: Remove Dead Cache Utility and Cache Ecosystem Resolution

**Branch**: `006-ecosystem-caching` | **Date**: 2026-07-26 | **Spec**: [spec.md](./spec.md)

**Input**: Feature specification from `/specs/006-ecosystem-caching/spec.md`

## Summary

Remove `Infrastructure\Lib\CacheClient` (dead, broken — calls a
non-existent `\RedisManager` global class, zero real callers) and its
orphaned config keys. Fix `config/cache.php`'s `redis` store to use the
already-defined but never-referenced dedicated `cache` Redis connection,
and default `CACHE_DRIVER` to `redis` in `.env.example`, activating
infrastructure the skeleton already declares (`predis/predis`) but never
turns on. Cache `Infrastructure\Lib\Helper`'s two per-request Ecosystem
resolution lookups (by id, by name — the only two direct `Ecosystem::find()`/
`Ecosystem::getByName()` call sites outside the low-frequency admin CRUD
repository) using Laravel's standard `Cache` facade, invalidated via the
`Ecosystem` module's already-dispatched but currently listener-less domain
events (`EcosystemWasCreated`/`Updated`/`Deleted` — `EcosystemServiceProvider`
already has an empty `$listen` array scaffolded for exactly this).

## Technical Context

**Language/Version**: PHP 8.4, Laravel 12 (unchanged)

**Primary Dependencies**: `predis/predis` (already required, currently
unused as the actual cache backend). No new dependencies.

**Storage**: Redis (via the already-configured `redis.cache` connection in
`config/database.php`) for the real cache backend; SQLite in-memory
(unchanged) for the test database. Tests use the `array` cache driver
already set for the `testing` environment since `001` — caching *logic* is
tested without requiring a live Redis service in CI, per
`005-continuous-integration`'s no-service-container constraint.

**Testing**: PHPUnit, `Infrastructure\Testing\TestCase`, `RefreshDatabase`.
Same conventions as prior features.

**Target Platform**: Unchanged.

**Project Type**: Single Laravel API project, same layout.

**Performance Goals**: Eliminate a database query on every repeat
resolution of an already-seen Ecosystem — this is the feature's entire
point (spec.md SC-003).

**Constraints**:
- `EcosystemWasUpdated`'s existing constructor only carries the
  post-update `Ecosystem` (already mutated in place by the time the event
  fires, since `EcosystemRepository::update()` calls `fill()`+`save()`
  before the event dispatches) — a rename's *old* name is not otherwise
  recoverable at invalidation time. `EcosystemWasUpdated` gains an optional
  second constructor parameter, `?string $previousName = null`, captured by
  `EcosystemService::update()` *before* calling the repository, so the
  cache-invalidation listener can forget both the old and new name's cache
  entries (spec.md FR-005, SC-004 — zero staleness window, not just "the
  new name works").
- FR-006 (no negative caching of unknown identifiers) is satisfied by
  Laravel's own `Cache::remember()` semantics: a closure returning `null`
  is not durably cached for repeat `remember()` calls (the next call's
  "is the cached value null?" check fails and recomputes) — no extra code
  needed beyond letting the lookup closures return `null` on a miss and
  checking that null *after* the cache call, exactly where
  `Helper::getEcosystem()` already throws `UnknownEcosystemException`
  today.
- Cache key naming lives as two small `public static` helper methods on
  `Infrastructure\Lib\Helper` itself (`ecosystemCacheKeyById()`,
  `ecosystemCacheKeyByName()`) — not a new class — so the reader
  (`Helper`) and the invalidation listener use the exact same key format
  without duplicating string-building logic, while staying a plain
  function pair rather than reintroducing a bespoke cache-wrapper class
  (the thing this feature is removing).

**Scale/Scope**: 1 file deleted (`CacheClient.php`), 2 config files updated
(`config/cache.php`, `.env.example`), 1 event class updated
(`EcosystemWasUpdated`), 1 service method updated (`EcosystemService::update()`),
1 new listener (`api/Ecosystems/Listeners/InvalidateEcosystemCache.php`),
1 provider updated (`EcosystemServiceProvider`'s `$listen` array), 1 module
updated (`Infrastructure\Lib\Helper`), 1 new test file.

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principle | Check | Result |
|---|---|---|
| I. API-First, No Server-Rendered Views | Not touched | ✅ PASS (N/A) |
| II. Multitenancy by Default (Ecosystem) | Directly reinforces it — speeds up the per-request tenant resolution every route depends on, without changing its correctness contract (FR-007 freezes `002`'s resolution behavior) | ✅ PASS |
| III. Modular Resource Structure | New listener lives in `api/Ecosystems/Listeners/`, registered via the module's own, already-scaffolded `EcosystemServiceProvider`; cache key helpers stay in `infrastructure/Lib/Helper.php`, the existing home of resolution logic | ✅ PASS |
| IV. Consistent Auth & Permissions | Not touched | ✅ PASS (N/A) |
| V. Opinionated Minimalism ("Barebone") | Removes a bespoke, broken utility rather than replacing it with a new one; uses Laravel's standard `Cache` facade; explicitly does not add a general-purpose caching trait for arbitrary repositories (spec.md Assumptions) — caches exactly the one identified hot path | ✅ PASS |
| VI. Progressive Testing Discipline | New caching/invalidation behavior gets automated tests; existing coverage re-verified unmodified | ✅ PASS |

No violations. Complexity Tracking table intentionally left empty.

*Re-checked after Phase 1 design: still no violations — the
`EcosystemWasUpdated` constructor change is additive/optional (default
`null`), not a breaking change to any existing caller.*

## Project Structure

### Documentation (this feature)

```text
specs/006-ecosystem-caching/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── ecosystem-cache-behavior.md
└── tasks.md
```

### Source Code (repository root)

```text
infrastructure/
├── Lib/
│   ├── Helper.php                  # updated: cache-wrapped resolution, key helpers
│   └── CacheClient.php             # DELETED

config/
└── cache.php                       # updated: redis store -> 'cache' connection; drop orphaned keys

.env.example                        # updated: CACHE_DRIVER=redis

api/Ecosystems/
├── Events/EcosystemWasUpdated.php  # updated: optional $previousName param
├── Services/EcosystemService.php   # updated: capture previous name before update
├── EcosystemServiceProvider.php    # updated: register the new listener for all 3 events
├── Listeners/
│   └── InvalidateEcosystemCache.php # new
└── Tests/
    └── EcosystemCacheTest.php       # new
```

**Structure Decision**: Same colocation convention as prior features. The
new `Listeners/` directory under `api/Ecosystems/` is a natural sibling to
the module's existing `Events/`, `Services/`, `Repositories/` — the first
listener directory in the repo, filling in the pattern
`EcosystemServiceProvider` already scaffolded but left empty.

## Complexity Tracking

*No entries — Constitution Check reported no violations requiring justification.*
