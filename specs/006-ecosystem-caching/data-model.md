# Data Model: Remove Dead Cache Utility and Cache Ecosystem Resolution

No schema changes. Documents the cache entries this feature introduces and
the one event-signature change.

## Cache Entries

| Key | Value | Populated by | Invalidated by |
|---|---|---|---|
| `ecosystem:id:<id>` | The resolved `Ecosystem` model (or `null`, not durably cached — see research.md R5) | `Helper::getEcosystem($id)` | `InvalidateEcosystemCache` listener, on `EcosystemWasCreated`/`Updated`/`Deleted` for that id |
| `ecosystem:name:<name>` | The resolved `Ecosystem`'s id (or `null`) | `Helper::getEcosystemIdFromName($name)` | Same listener, on the current name **and**, for an update, the previous name (research.md R6) |

TTL: 1 hour, as a safety-net expiry — primary invalidation is event-driven
and immediate (spec.md SC-004), the TTL only guards against any mutation
path this feature didn't anticipate.

## Updated Entity: `EcosystemWasUpdated` event

| Field | Before | After |
|---|---|---|
| `$ecosystem` | `Ecosystem` (post-update state) | Unchanged |
| `$previousName` | *(did not exist)* | `?string`, defaults `null`; the ecosystem's `name` immediately before this update, captured by `EcosystemService::update()` |

## Removed: `Infrastructure\Lib\CacheClient`

No longer exists. Its config dependencies (`cache.localKeysPrefixPattern`,
`cache.redis_connection`) are removed from `config/cache.php` alongside it
— both were consumed only by this class.
