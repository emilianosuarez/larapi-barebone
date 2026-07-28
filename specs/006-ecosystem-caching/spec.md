# Feature Specification: Remove Dead Cache Utility and Cache Ecosystem Resolution

**Feature Branch**: `006-ecosystem-caching`

**Created**: 2026-07-26

**Status**: Draft

**Input**: User description: "Remove Infrastructure\Lib\CacheClient (dead, broken code — calls a non-existent \RedisManager global class, has zero real call sites) and activate a real, generic caching capability for the skeleton, since predis/predis is already a required dependency and a dedicated 'cache' Redis connection is already configured but never actually used as the cache backend. Cache the Ecosystem resolution lookups that happen on every single request (the hottest, most rarely-changing read path in the skeleton), with invalidation on Ecosystem create/update/delete."

## User Scenarios & Testing *(mandatory)*

<!--
  The "user" is, as with prior features, a maintainer of this skeleton.
  The value: remove a broken landmine that looks like working
  infrastructure but isn't, and turn the skeleton's already-declared but
  inert Redis dependency into something that actually speeds up every
  single request — not a speculative, generic caching framework nobody
  asked for.
-->

### User Story 1 - Remove the broken cache utility before anyone builds on it (Priority: P1)

A maintainer forking this skeleton finds `Infrastructure\Lib\CacheClient` and
reasonably assumes it's the skeleton's supported way to cache things. It
isn't wired to anything, has no callers, and its one real code path calls a
class (`\RedisManager` in the global namespace) that doesn't exist — using
it would fail at runtime. It should not exist in a state where a maintainer
could be misled into building on it.

**Why this priority**: Dead code that looks alive is worse than no code —
it actively misleads. This is a pure removal with no behavior to preserve,
the lowest-risk starting point.

**Independent Test**: Can be fully tested by confirming
`Infrastructure\Lib\CacheClient` no longer exists in the codebase and that
nothing references it, and that the full test suite still passes (proving
nothing depended on it).

**Acceptance Scenarios**:

1. **Given** the codebase, **When** searched for `CacheClient` or its
   orphaned config keys, **Then** no references remain anywhere.
2. **Given** the full test suite, **When** run after the removal, **Then**
   it passes exactly as before (no hidden dependency existed).

---

### User Story 2 - Make the skeleton's declared Redis cache actually work (Priority: P1)

The skeleton already requires `predis/predis` and already configures a
dedicated Redis connection specifically for caching
(`config/database.php`'s `redis.cache` connection, with its own database
index, separate from the `default` Redis connection) — but the cache
system's `redis` store definition points at the `default` connection
instead, and the application's own default `CACHE_DRIVER` is `file`, so
none of this is actually active. A maintainer who sets up Redis (as the
skeleton already instructs via `.env.example`) should get a working,
correctly-isolated Redis cache without extra wiring.

**Why this priority**: Equal priority to User Story 1 — both are about
making existing, already-declared infrastructure actually do what it
appears to do, before any new caching behavior (User Story 3) is built on
top of it.

**Independent Test**: Can be fully tested by confirming the `redis` cache
store resolves to the dedicated `cache` Redis connection (not `default`),
and that a fresh `.env.example`-based setup uses Redis as the cache driver
out of the box.

**Acceptance Scenarios**:

1. **Given** the cache configuration, **When** the `redis` store is
   resolved, **Then** it uses the dedicated `cache` Redis connection
   (its own database index), not the `default` connection used for other
   Redis purposes.
2. **Given** a fresh setup following `.env.example`, **When** the
   application boots, **Then** `CACHE_DRIVER` defaults to `redis`, not
   `file`.

---

### User Story 3 - Stop re-querying the database for the same tenant on every request (Priority: P2)

Every single request to this API resolves its Ecosystem (tenant) from the
request header — a database lookup that happens unconditionally, on every
request, for data that essentially never changes between one request and
the next. A maintainer wants that lookup cached, so repeated requests for
the same tenant don't each pay for a fresh database round trip, while still
seeing an Ecosystem rename or deletion reflected immediately rather than
staying stale.

**Why this priority**: This is the actual performance win — but it depends
on User Stories 1-2 having made the cache backend trustworthy first, so it
is sequenced after them.

**Independent Test**: Can be fully tested by resolving an Ecosystem once
(populating the cache), then confirming a second resolution for the same
identifier succeeds without a fresh database query — and, separately, that
renaming or deleting that Ecosystem is reflected immediately in subsequent
resolutions, not after some delay.

**Acceptance Scenarios**:

1. **Given** an Ecosystem has already been resolved once (by id or by
   name), **When** it is resolved again, **Then** the result comes from
   cache rather than a fresh database query, and is identical to the
   uncached result.
2. **Given** a cached Ecosystem, **When** it is renamed via the ecosystem
   management endpoint, **Then** the very next resolution (by either its
   old or new name, and by id) reflects the change — no stale cached
   version is served.
3. **Given** a cached Ecosystem, **When** it is deleted via the ecosystem
   management endpoint, **Then** the very next resolution attempt behaves
   as "unknown ecosystem" (per the existing `002` resolution contract), not
   as a stale cache hit returning deleted data.
4. **Given** an ecosystem identifier that doesn't resolve to any Ecosystem
   (per `002`'s existing rejection contract), **When** resolution is
   attempted repeatedly, **Then** it is not incorrectly cached as if it
   were a valid one.

---

### Edge Cases

- What happens if the configured cache backend is unreachable (e.g. Redis
  down)? Out of scope for this feature to add new fallback behavior — this
  feature makes the cache *correct* and *active*, it does not add
  resilience/circuit-breaking beyond whatever Laravel's cache system
  already provides for a store that fails to connect.
- What happens to the ecosystem management CRUD endpoints' own listing/
  fetch-by-id behavior (`GET /api/ecosystems`, `GET /api/ecosystems/{id}`)?
  Unchanged and not cached by this feature — those are low-frequency admin
  operations, not the per-request hot path this feature targets (see
  Assumptions).
- What happens to the `spatie/laravel-permission` cache (already active,
  already correctly invalidated by existing code in `PermissionController`/
  `RoleController` and by this repo's own tests since `003`)? Unrelated and
  unchanged by this feature — it uses its own cache key and lifecycle.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: `Infrastructure\Lib\CacheClient` and its orphaned
  configuration keys (`cache.localKeysPrefixPattern`, `cache.redis_connection`)
  MUST be removed entirely.
- **FR-002**: The `redis` cache store MUST use the dedicated `cache` Redis
  connection (already defined, with its own database index), not the
  `default` Redis connection.
- **FR-003**: `CACHE_DRIVER` MUST default to `redis` in `.env.example`,
  consistent with `predis/predis` already being a required, non-optional
  dependency.
- **FR-004**: Resolving an Ecosystem by id or by name (the lookups that
  happen on every request, per `Infrastructure\Lib\Helper`) MUST be served
  from cache on repeat resolutions of the same identifier, using the
  application's standard cache mechanism (not a bespoke client).
- **FR-005**: Creating, updating, or deleting an Ecosystem (via the
  existing ecosystem management endpoints) MUST invalidate any cached
  entries for that Ecosystem immediately — no request may resolve a stale
  cached Ecosystem after a mutation.
- **FR-006**: An identifier that does not resolve to any Ecosystem MUST NOT
  be cached as if it were a valid resolution (no negative caching that
  could mask a subsequently-created Ecosystem with that identifier).
- **FR-007**: Caching MUST NOT change the existing resolution contract from
  `002-ecosystem-resolution-validation` (400 for missing identifier, 404
  for unknown, correct data for a match) — only how repeat lookups are
  served, not what they return.

### Key Entities

- **Ecosystem**: Unchanged entity; this feature adds a cache layer in
  front of its by-id and by-name lookups specifically.
- **Cache entry**: Keyed by ecosystem id or name, value is the resolved
  Ecosystem (or absence thereof, per FR-006), invalidated on mutation via
  the Ecosystem module's existing domain events
  (`EcosystemWasCreated`/`EcosystemWasUpdated`/`EcosystemWasDeleted`).

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 100% of the acceptance scenarios listed under User Stories
  1-3 are covered by an automated, passing test.
- **SC-002**: No reference to the removed `CacheClient` remains anywhere in
  the codebase.
- **SC-003**: A repeated request for the same, unchanged Ecosystem does not
  require a fresh database query on the second and subsequent resolutions.
- **SC-004**: An Ecosystem rename or deletion is reflected on the very next
  request — zero staleness window, not "eventually within the cache TTL."
- **SC-005**: Existing automated coverage from features 001-005 continues
  to pass unmodified, confirming no regression.
- **SC-006**: The full test suite completes in under 2 minutes on a typical
  development machine.

## Assumptions

- Tests exercise the caching *logic* (population, hit, invalidation) using
  the array cache driver already configured for the `testing` environment
  (`phpunit.xml`, since `001`) — they do not require a live Redis server in
  CI, consistent with `005-continuous-integration`'s "no external service
  containers" constraint. A local Redis server was confirmed reachable on
  this development machine for manual verification, but automated tests
  don't depend on that.
- Only the two per-request Ecosystem resolution lookups
  (`Infrastructure\Lib\Helper::getEcosystem()` by id,
  `::getEcosystemIdFromName()` by name — confirmed to be the only two
  direct `Ecosystem::find()`/`Ecosystem::getByName()` call sites outside
  the admin CRUD repository) are cached. The ecosystem management CRUD
  endpoints themselves are not, since they're low-frequency admin
  operations, not the hot path.
- Cache invalidation is event-driven, hooked into the `Ecosystem` module's
  already-dispatched domain events, rather than adding manual
  cache-forgetting calls into controllers (contrast with the existing,
  older `app()['cache']->forget('spatie.permission.cache')` pattern in
  `PermissionController`/`RoleController`, which this feature does not
  modify or extend).
- This feature does not introduce a general-purpose caching trait/helper
  for arbitrary repositories — that would be speculative (Constitution
  Principle V); it caches the one concrete, already-identified hot path.
  A broader caching pattern can be proposed as a separate feature once a
  second concrete need exists.
