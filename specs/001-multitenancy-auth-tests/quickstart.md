# Quickstart: Validating This Feature

This is a validation guide, not an implementation guide — it assumes the tasks in
`tasks.md` (factories, test bootstrap concern, `phpunit.xml` fixes, the two test
suites, and the FR-012 guard) have been implemented.

## Prerequisites

- PHP 8.4 with `pdo_sqlite` and `sqlite3` extensions enabled (already present per
  research.md R1).
- `composer install` already run (existing repo setup step).
- No running database service required — the test suite is self-contained
  (SQLite in-memory).
- No `passport:install` needed beforehand — Passport keys and the password-grant
  OAuth client are bootstrapped by the test suite itself (research.md R3).

## Run the full new coverage

```bash
vendor/bin/phpunit --testsuite Api
```

Expect: all tests under `api/Ecosystems/Tests/` and `api/Users/Tests/` pass, with
total suite time comfortably under the spec.md SC-004 budget (2 minutes).

## Validate User Story 1 (tenant isolation) independently

```bash
vendor/bin/phpunit api/Ecosystems/Tests/EcosystemIsolationTest.php
```

Expected outcomes (see `contracts/ecosystem-scoping.md`):
- A request scoped to Ecosystem A never sees Ecosystem B's users.
- A request with no ecosystem header, or an unresolvable one, is rejected — not
  silently unscoped.
- An access token from Ecosystem A cannot be combined with Ecosystem B's header to
  act on Ecosystem B's data.

## Validate User Story 2 (auth flows) independently

```bash
vendor/bin/phpunit api/Users/Tests/AuthenticationTest.php
```

Expected outcomes (see `contracts/auth-endpoints.md`):
- `POST /api/login` with valid credentials + valid ecosystem header returns an
  access token, refresh token/cookie, and matching `ecosystem_id`.
- Invalid credentials return 401 with no token issued.
- `POST /api/login/refresh` with a valid refresh token returns a new access token;
  with a missing/invalid/expired one, returns 401 with none issued.
- `POST /api/logout` revokes both the access token and refresh token; both are
  provably unusable afterward (a follow-up authenticated request / refresh attempt
  fails).

## Validate determinism (User Story 3)

```bash
vendor/bin/phpunit --testsuite Api && vendor/bin/phpunit --testsuite Api
```

Expected: identical pass/fail results both runs (no shared state leaks between
tests — `RefreshDatabase` resets schema/data each test).

## Manual smoke check (optional, mirrors README's existing curl example)

Only useful for spot-checking the FR-012 guard against a real dev DB (not part of
automated CI validation):

```bash
# No ecosystem header at all — must now be rejected, not silently succeed
curl -i --request POST http://localhost:8000/api/login \
  --header 'Content-Type: application/json' \
  --data-raw '{"email": "john@email.com", "password": "1234"}'
```

Expect a 4xx rejection referencing the ecosystem, per `contracts/ecosystem-scoping.md`
— not the pre-existing silent, unscoped behavior.
