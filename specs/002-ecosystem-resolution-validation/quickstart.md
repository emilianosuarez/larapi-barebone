# Quickstart: Validating This Feature

Validation guide, not an implementation guide — assumes `tasks.md`'s tasks
(exception family, `RequestContext`/`Helper` updates, updated + new tests)
are implemented.

## Run the affected suites

```bash
vendor/bin/phpunit --testsuite Api
vendor/bin/phpunit --testsuite Infrastructure
```

Expect: all green, including the updated `api/Ecosystems/Tests/EcosystemResolutionTest.php`,
updated `api/Users/Tests/LoginTest.php`, and the new
`infrastructure/Context/Tests/EcosystemResolutionExceptionsTest.php`.

## Validate User Story 1 (correct status-code split)

```bash
vendor/bin/phpunit api/Ecosystems/Tests/EcosystemResolutionTest.php
```

Expected outcomes (see `contracts/ecosystem-resolution-errors.md`):
- No ecosystem header at all → `400`.
- Header present, no matching ecosystem (by id or by name) → `404`.

## Validate User Story 2 (malformed `ecosystem-id` rejected pre-database)

Same test file — a non-numeric `ecosystem-id` now asserts `400`, not the
previous (incidental, SQLite-specific) `404`.

## Validate User Story 3 (one exception family, CRUD exception stays separate)

```bash
vendor/bin/phpunit infrastructure/Context/Tests/EcosystemResolutionExceptionsTest.php
```

Expected outcomes:
- `MissingEcosystemIdentifierException` and `InvalidEcosystemIdentifierException`
  are both `instanceof EcosystemResolutionException` and both report status
  400.
- `UnknownEcosystemException` is `instanceof EcosystemResolutionException`
  and reports status 404.
- `Api\Ecosystems\Exceptions\EcosystemNotFoundException` is **not**
  `instanceof EcosystemResolutionException`.

## Manual smoke check (optional)

```bash
# No ecosystem header — now 400, not 404
curl -i --request POST http://localhost:8000/api/login \
  --header 'Content-Type: application/json' \
  --data-raw '{"email": "john@email.com", "password": "1234"}'

# Malformed ecosystem-id — 400, verified without depending on DB coercion behavior
curl -i --request POST http://localhost:8000/api/login \
  --header 'Content-Type: application/json' \
  --header 'x-myapp-ecosystem-id: not-a-number' \
  --data-raw '{"email": "john@email.com", "password": "1234"}'
```
