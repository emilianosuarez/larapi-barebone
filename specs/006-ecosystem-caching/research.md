# Research: Remove Dead Cache Utility and Cache Ecosystem Resolution

## R1. `CacheClient` is dead, broken code — confirmed, not assumed

- **Decision**: Delete it entirely; do not refactor/repair it.
- **Rationale**: `grep -rl "CacheClient"` across the repo (excluding
  `vendor/`) returns only `infrastructure/Lib/CacheClient.php` itself — no
  real caller anywhere. Its `getConnexion()` method calls
  `\RedisManager::connection($connection)` — an unqualified, global-namespace
  class reference. Laravel's actual Redis manager class is
  `Illuminate\Redis\RedisManager` (confirmed present in `vendor/laravel/framework`);
  no `use` import aliases it to the global namespace anywhere in this file
  or bootstrapped by the app, so this call would throw
  `Error: Class "RedisManager" not found` the moment any method were
  actually invoked. Combined with zero real callers, this is unreachable,
  broken code masquerading as working infrastructure.

## R2. The `redis` cache store already had a dedicated connection defined — just never used

- **Decision**: Point `config/cache.php`'s `redis` store at
  `'connection' => 'cache'` instead of `'connection' => 'default'`.
- **Rationale**: `config/database.php` already defines a separate
  `redis.cache` connection with its own database index
  (`REDIS_CACHE_DB`, default `1`, versus the `default` connection's
  `REDIS_DB`, default `0`) — clearly intended to isolate cache keys from
  whatever else might use the `default` Redis connection (queues, other
  ad-hoc usage). The only code that ever referenced this dedicated
  connection was the now-deleted `CacheClient` (via the also-orphaned
  `config('cache.redis_connection')` key) — so activating Laravel's own
  `redis` cache store correctly, pointed at the connection actually meant
  for it, both fixes and completes intent that was already half-built into
  the config.

## R3. `CACHE_DRIVER` defaults to `file` today, despite Redis being a required dependency

- **Decision**: Default `CACHE_DRIVER=redis` in `.env.example`.
- **Rationale**: `predis/predis` is in `composer.json`'s `require` (not
  `require-dev`) — every project built on this skeleton already pulls it in
  unconditionally. Yet neither `.env` nor `.env.example` sets `CACHE_DRIVER`,
  so `config('cache.default')`'s `env('CACHE_DRIVER', 'file')` fallback
  silently uses file-based caching. A locally running Redis server was
  confirmed reachable (`redis-cli ping` → `PONG`) on this development
  machine, so switching the default doesn't introduce a dependency that
  isn't already expected to be present for anyone following this
  skeleton's own `.env.example`.

## R4. Exactly two call sites need cache-wrapping — confirmed by search, not assumption

- **Decision**: Cache-wrap only `Infrastructure\Lib\Helper::getEcosystem()`
  (by id) and `::getEcosystemIdFromName()` (by name).
- **Rationale**: `grep -rn "Ecosystem::find(\|Ecosystem::getByName("` across
  `api/`+`infrastructure/` (excluding tests) returns exactly two matches,
  both in `infrastructure/Lib/Helper.php`. Every other Ecosystem read goes
  through `Api\Ecosystems\Repositories\EcosystemRepository` (used only by
  the low-frequency admin CRUD endpoints, `GET /api/ecosystems` etc.) —
  correctly left uncached per spec.md's Edge Cases and Assumptions.
  Resolving by name funnels into resolving by id anyway
  (`getEcosystemIdFromName()` returns an id, then `setEcosystemById()` →
  `getEcosystem()` runs next), so caching both means a by-name request
  warms/reuses the same by-id cache entry rather than duplicating the full
  `Ecosystem` object under two keys.

## R5. Negative-caching avoidance needs no extra code — a property of `Cache::remember()` itself

- **Decision**: Let the cached closures return `null` on a miss; check for
  `null` *after* the `Cache::remember()` call, exactly where
  `Helper::getEcosystem()` already throws `UnknownEcosystemException` today
  (unchanged from `002`).
- **Rationale**: Laravel's `Cache::remember($key, $ttl, $callback)`
  (`Illuminate\Cache\Repository::remember()`) checks
  `if (! is_null($value = $this->get($key))) { return $value; }` before
  invoking the callback — meaning if a previous call stored `null` (from a
  callback that found nothing), the *next* `remember()` call still sees
  `is_null($value)` as true and re-invokes the callback rather than trusting
  the stored `null`. This means a miss is never durably treated as a cache
  hit across calls, satisfying FR-006 without any bespoke "don't cache
  misses" branching.

## R6. Invalidating a rename requires the *old* name, which the event didn't carry

- **Decision**: Add an optional second constructor parameter,
  `?string $previousName = null`, to `EcosystemWasUpdated`; capture
  `$ecosystem->name` in `EcosystemService::update()` *before* calling
  `EcosystemRepository::update()` (which mutates the same in-memory
  `$ecosystem` instance via `fill()`+`save()`).
- **Rationale**: Traced the exact call sequence: by the time
  `EcosystemWasUpdated` is dispatched, `$ecosystem` already reflects the
  *new* data (same PHP object, mutated in place) — Eloquent's own
  `getOriginal()` would also already be resynced to the new values after
  `save()`, so it can't recover the old name either. Without capturing it
  earlier, a rename from `"acme"` to `"acme-corp"` would leave the
  `ecosystem:name:acme` cache entry stale (still resolving to the
  renamed/old data) until its TTL expires — violating spec.md SC-004's
  "zero staleness window." The added parameter is optional/nullable with a
  default, so it doesn't break the `EcosystemWasCreated`/`EcosystemWasDeleted`
  events (which don't need it) or any other constructor caller.

## R7. Invalidation belongs in a listener, not inline in the service/controller

- **Decision**: `api/Ecosystems/Listeners/InvalidateEcosystemCache.php`,
  registered in `EcosystemServiceProvider`'s `$listen` array for all three
  events.
- **Rationale**: `EcosystemServiceProvider` already extends
  `Infrastructure\Events\EventServiceProvider` and already declares a
  `$listen` array with all three events mapped to empty arrays (literally
  `// listeners for when a user is created` — leftover scaffolding,
  currently unused) — this is the skeleton's own, already-established
  intended pattern for this, just never filled in. Contrast with the older
  `app()['cache']->forget('spatie.permission.cache')` calls inline in
  `PermissionController`/`RoleController` (from before `003`) — this
  feature does not copy that pattern or touch those controllers; it uses
  the cleaner, already-scaffolded event-listener mechanism instead.

## R8. A third real defect found while verifying invalidation: module `ServiceProvider`s were never registered

- **Decision**: Add `Api\Ecosystems\EcosystemServiceProvider::class` to
  `config/app.php`'s `providers` array.
- **Rationale**: Writing the listener and registering it in
  `EcosystemServiceProvider::$listen` (R7) had no effect — a manual repro
  (rename an Ecosystem, confirm the old name still resolved) showed the
  cache was never invalidated. Root cause: `EcosystemServiceProvider` was
  never listed in `config/app.php`'s `providers` array, so Laravel never
  booted it and never registered its `$listen` map at all — the exact same
  gap exists for its three siblings
  (`Api\Users\UserServiceProvider`, `Api\Roles\RoleServiceProvider`,
  `Api\Permissions\PermissionServiceProvider`, all structurally identical,
  all with empty `$listen` arrays, none registered). This means the
  event-listener pattern these four modules were scaffolded with has never
  actually run in this skeleton, for anything, until this feature makes
  Ecosystems' case work. Only `Api\Ecosystems\EcosystemServiceProvider` is
  registered here, since that's what this feature needs; the three sibling
  providers currently have nothing listening anyway (empty arrays), so
  registering them would be a no-op today — flagged as a related, separately
  addressable gap rather than folded into this feature's scope.
- **Alternatives considered**: Skip the event/listener mechanism entirely
  and forget the cache keys directly inside
  `EcosystemService::create()`/`update()`/`delete()` (mirroring the older
  `PermissionController`/`RoleController` pattern) — rejected once the real
  fix (registering the provider) was found to be a one-line, correctly-scoped
  change; falling back to the inline pattern would have papered over a real
  configuration gap instead of fixing it, and would have contradicted R7's
  reasoning for preferring the already-scaffolded mechanism.
