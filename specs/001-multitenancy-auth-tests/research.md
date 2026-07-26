# Research: Automated Tests for Multitenancy and Authentication

All items below were resolved by reading the actual repository (no external
unknowns remained after that), so there are no outstanding `NEEDS CLARIFICATION`
markers.

## R1. Test database strategy

- **Decision**: Use SQLite in-memory (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`)
  for the `testing` environment, driven via `phpunit.xml` `<php><env>` entries, with
  `Illuminate\Foundation\Testing\RefreshDatabase` on the new test classes.
- **Rationale**: `phpunit.xml` currently sets `APP_ENV=testing` but no `DB_*`
  overrides, so tests would otherwise hit whatever `DB_CONNECTION` is in the
  developer's real `.env` (MySQL per `.env.example`) — slow, stateful, and unsafe
  to run repeatedly (violates spec.md SC-002, no shared state between runs). PHP's
  `pdo_sqlite`/`sqlite3` extensions are already present locally. `config/database.php`
  already defines a working `sqlite` connection.
- **Alternatives considered**: Real MySQL test database via Docker — rejected as
  unnecessary infra weight for a skeleton repo (Constitution Principle V); requires
  a running service just to run `vendor/bin/phpunit`, which would violate spec.md
  SC-004 "practical to run on every change."

## R2. Fixture/factory strategy

- **Decision**: Add Laravel 12-style factories: `database/factories/EcosystemFactory.php`
  and `database/factories/UserFactory.php` (extending
  `Illuminate\Database\Eloquent\Factories\Factory`), and add the `HasFactory` trait
  to `Api\Ecosystems\Models\Ecosystem` and `Infrastructure\Auth\User`.
- **Rationale**: `database/factories/ModelFactory.php` is Laravel 5-era code
  (`$factory->define(...)` global closure API), which Laravel 12 no longer wires up
  automatically — and it references the wrong namespace (`Api\Users\Model\User`
  instead of the real `Api\Users\Models\User` / `Infrastructure\Auth\User`), so it
  is already dead code today. Modern factories are the only way to build
  `Ecosystem` + `User` fixtures without hand-rolling inserts in every test.
- **Alternatives considered**: Database seeders instead of factories — rejected;
  seeders are for baseline/reference data, factories are the idiomatic Laravel tool
  for per-test fixtures and are what `HasFactory` + `UserFactory` conventions
  elsewhere in the ecosystem expect.

## R3. Bootstrapping Passport (keys + OAuth client) for tests

- **Decision**: A small shared test concern (`infrastructure/Testing/Concerns/SetsUpPassportOAuthClient.php`)
  that, in `setUp()`: (a) generates Passport's encryption keys in-memory/temp if not
  already present (`Artisan::call('passport:keys', ['--force' => true])`), and
  (b) inserts an `oauth_clients` row for the password grant whose `id`/`secret`
  match fixed test values, which `phpunit.xml` sets via `PASSWORD_CLIENT_ID` /
  `PASSWORD_CLIENT_SECRET` env vars (read by `config('auth.oauth_clients.password.*')`,
  consumed by `LoginProxy::proxy()`).
- **Rationale**: `storage/oauth-private.key` / `storage/oauth-public.key` are
  git-ignored (`/storage/*.key` in `.gitignore`) — they only exist locally because
  someone ran `passport:install`. A fresh checkout/CI run has neither the keys nor
  a seeded password-grant client, so `POST /login` would fail before any test logic
  runs. `LoginProxy::attemptLogin()` calls `$this->apiConsumer->post('/oauth/token', ...)`,
  which (confirmed by reading `vendor/emilianosuarez/api-consumer/src/Router.php`)
  dispatches the request in-process via `$app->handle($request)` — no real network
  call, no separate server process needed, so this bootstrap is self-contained
  within the test run.
- **Alternatives considered**: Mocking `LoginProxy`/Passport entirely — rejected;
  it would test nothing about the real login/refresh/logout wiring, defeating the
  purpose of User Story 2. Committing real keys to the repo — rejected as a
  security anti-pattern and contrary to why `.gitignore` excludes them.

## R4. Test file location and a `phpunit.xml` discovery bug

- **Decision**: Colocate tests under `api/<Resource>/Tests/` and
  `infrastructure/<Module>/Tests/`, matching each module they exercise. Fix
  `phpunit.xml`'s `Api` testsuite path from `./Api/` to `./api/`.
- **Rationale**: `phpunit.xml` already declares two testsuites — `Api` pointing at
  `./Api/` and `Infrastructure` pointing at `./infrastructure/` — establishing
  colocated tests (not a generic top-level `tests/` dir) as this repo's intended
  convention. However, the real directory is lowercase `api/`; `./Api/` only
  resolves today by accident on case-insensitive filesystems (macOS/Windows) and
  would silently discover zero tests on case-sensitive Linux CI. This is a direct
  blocker to spec.md SC-001 ("100% of acceptance scenarios covered by an automated,
  *passing* test" — a test that's silently never run doesn't satisfy this) and is
  fixed as part of this feature.
- **Alternatives considered**: Introduce a conventional top-level `tests/`
  directory instead — rejected; it would require also changing `phpunit.xml`'s
  existing testsuite structure and would fragment tests away from the module they
  verify, cutting against Principle III's "predictable, uniform shape per resource."

## R5. Deterministic ecosystem header name in tests

- **Decision**: Set `APP_NAME_REQUEST_HEADER` to a fixed test value (e.g. `testapp`)
  via `phpunit.xml` env, so tests use predictable headers
  (`x-testapp-ecosystem-id`, `x-testapp-ecosystem-name`) instead of depending on
  whatever a developer's local `.env` happens to contain.
- **Rationale**: `RequestContext::setEcosystemFromRequest()` derives the header
  name from `config('app.app_name_request_header')`
  (`env('APP_NAME_REQUEST_HEADER', '')`); leaving it unset/empty in tests would
  produce a nonsensical `x--ecosystem-id` header and couple test correctness to
  environment state outside the test suite's control.
- **Alternatives considered**: None — this is a direct, low-risk mechanical fix.

## R6. Closing the FR-012 gap: unresolved ecosystem must not silently pass through

- **Decision**: In `RequestContext::setEcosystemFromRequest()` (called from
  `SetEcosystemContext` middleware, which sits in the `api-base` group that every
  route in this application passes through — confirmed by reading
  `infrastructure/Http/Kernel.php` and `RouteServiceProvider::loadRoutesFromPath()`,
  which registers every module's `routes_public.php` / `routes_protected.php` /
  `routes_owner.php` / `routes.php` under a group that always includes
  `set.ecosystem`), throw `EcosystemNotResolvedException` (404) when **neither**
  an `ecosystem-id` nor `ecosystem-name` header is present at all.
- **Correction after reading `infrastructure/Lib/Helper.php` more closely during
  implementation**: the *invalid/nonexistent* identifier case (FR-004) was
  already handled correctly before this feature — `Helper::getEcosystem()`
  already calls `Ecosystem::find($ecosystemId)` and throws
  `NotFoundHttpException` when it's `null`, and `setEcosystemFromName()` /
  `getEcosystemIdFromName()` funnel into the same `getEcosystem()` call when a
  name doesn't match any row. The *only* real gap was the third branch in
  `setEcosystemFromRequest()` — when **neither** header/input is present at all,
  it called `Helper::setEcosystemSettings(null, $product)`, which no-ops silently
  instead of throwing. That is the single line this feature's fix targets.
- **Rationale**: `EcosystemScope::apply()`
  (`infrastructure/Database/Scopes/EcosystemScope.php`) explicitly skips
  filtering when `! RequestContext::hasEcosystem()` — so a request that reaches
  a scoped query with no ecosystem resolved at all runs **unscoped across every
  tenant** instead of being rejected. This is exactly the defect Constitution
  Principle II calls out ("Cross-ecosystem data access is a defect, not an edge
  case"). Because every registered route already requires ecosystem resolution
  today (no route is legitimately ecosystem-less in this skeleton), rejecting
  ecosystem-less requests outright is safe and has no known legitimate use case
  to preserve.
- **Alternatives considered**: Leave the gap and only document it — rejected;
  contradicts spec.md FR-012 and Constitution Principle II, which the user
  explicitly asked this feature to enforce. Add an opt-out flag for "ecosystem-less"
  routes — rejected as speculative (YAGNI, Principle V); no such route exists today,
  add it only if a real one shows up.
