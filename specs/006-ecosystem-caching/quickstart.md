# Quickstart: Validating This Feature

## Run the affected suite

```bash
vendor/bin/phpunit api/Ecosystems/Tests/EcosystemCacheTest.php
```

## Validate User Story 1 (dead code removed)

```bash
grep -rn "CacheClient" --include="*.php" . | grep -v vendor
```
Expected: no output.

## Validate User Story 2 (Redis actually activated)

```bash
grep -n "'connection'" config/cache.php   # under the 'redis' store, expect 'cache'
grep -n "CACHE_DRIVER" .env.example       # expect redis
```

Manual check (optional, requires a local Redis server):
```bash
redis-cli -n 1 ping   # database index 1 = REDIS_CACHE_DB default
```

## Validate User Story 3 (caching + invalidation)

```bash
vendor/bin/phpunit api/Ecosystems/Tests/EcosystemCacheTest.php --testdox
```
Expected: a repeat resolution doesn't re-query the database; a rename or
delete via the ecosystem management endpoints is reflected on the very
next resolution, not after a delay; an unknown identifier is never served
as a false cache hit.

## Full regression

```bash
vendor/bin/phpunit
```
Expected: all suites (001-005 plus this feature) pass deterministically,
under 2 minutes.
