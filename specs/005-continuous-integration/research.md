# Research: Continuous Integration for the Test Suite

## R1. The suite is 100% broken on a clean checkout — verified empirically

- **Decision**: Fix this before anything else in this feature; it's not a
  hypothetical risk.
- **Rationale**: Temporarily moved the local `.env` file aside and re-ran
  `vendor/bin/phpunit --testsuite Api`: every test that touches an
  encrypted cookie or the app's encrypter failed with
  `Illuminate\Encryption\MissingAppKeyException: No application encryption
  key has been specified.` (29 of 31 tests in that suite errored). Restoring
  `.env` immediately fixed it. This confirms `APP_KEY` is not currently
  resolvable from anywhere `phpunit.xml` already declares, and a GitHub
  Actions runner — which checks out a bare git repository with no `.env`
  (gitignored) — would hit exactly this failure on every run.

## R2. Fix: a fixed, non-secret test-only `APP_KEY` in `phpunit.xml`

- **Decision**: Add `<env name="APP_KEY" value="base64:<32 random bytes>"/>`
  to `phpunit.xml`'s existing `<php>` block, generated once
  (`base64_encode(random_bytes(32))`, matching the format
  `php artisan key:generate` itself produces) and committed as plain text.
- **Rationale**: This key only encrypts data that exists for the lifetime
  of a single test run (e.g., the `refreshToken` cookie exercised in
  `001`'s `TokenLifecycleTest`) — it is never used to protect real user
  data in any deployed environment, since dev/staging/production each get
  their own `APP_KEY` via their own `.env` (unchanged by this feature).
  Committing a throwaway key here carries no more risk than committing the
  `PASSWORD_CLIENT_SECRET=test-secret` value `001` already committed to the
  same file for the same reason (test-only, non-deployed secret).
- **Alternatives considered**: Generate a fresh key per CI run (`php artisan
  key:generate` as a workflow step) — rejected as unnecessary complexity;
  it would also require the workflow to write a `.env` file just to hold
  it, working against `phpunit.xml`'s existing "one place for all test
  config" convention (see plan.md's Structure Decision) for no security
  benefit, since the key protects nothing sensitive either way.

## R3. Workflow shape: GitHub Actions, `shivammathur/setup-php`, no services

- **Decision**: A single job — checkout, set up PHP 8.4 with the extensions
  the app actually declares/needs (`mbstring`, `xml`, `bcmath`, `pdo_sqlite`,
  `sqlite3`), `composer install --prefer-dist --no-progress`, then
  `vendor/bin/phpunit`. No `services:` block (no MySQL/Redis container) —
  the suite is already fully self-contained (SQLite in-memory, `Mail::fake()`,
  self-provisioned Passport keys per `001`'s quickstart validation).
- **Rationale**: `shivammathur/setup-php` is the de facto standard action
  for PHP CI on GitHub Actions (handles PHP version pinning and extension
  enabling far more reliably than the runner's preinstalled PHP). Checked
  `composer.json`: no `ext-*` entries are declared at all, so the app
  doesn't hard-require anything beyond what's already confirmed present
  locally and covered by the explicit extension list above. No database
  service container is needed because — unlike a typical Laravel app's CI
  setup — this skeleton's test suite was deliberately built (`001`'s
  research.md R1) to run against SQLite in-memory specifically so it needs
  no external service; CI should preserve that property, not add one back.
- **Alternatives considered**: A MySQL service container matching
  production — rejected; would only be justified if MySQL-specific SQL
  behavior needed coverage, and no such gap has been identified (SQLite
  compatibility for this schema was already implicitly validated across
  001-004's entire test suite).

## R5. A second, sharper hidden `.env` dependency found while verifying R2's fix: `APP_DEBUG`

- **Decision**: Also add `<env name="APP_DEBUG" value="true"/>` to
  `phpunit.xml`, matching `.env.example`'s own default (`APP_DEBUG=true`).
- **Rationale**: After fixing `APP_KEY` (R2), a clean-checkout run of the
  full suite (no `.env`) still failed — one test,
  `RoleManagementTest::test_attaching_an_unknown_permission_id_reports_permission_not_found`,
  got `{"status":"error","message":"An error occurred."}` instead of a body
  containing "permission". Reproduced deterministically (two consecutive
  clean-checkout runs, identical failure) — not flakiness. Root cause:
  `Optimus\Heimdal`'s exception formatter replaces every error message with
  `config('optimus.heimdal.server_error_production')` ("An error
  occurred.") whenever `app.debug` is false, regardless of exception type —
  so with no `.env`, `APP_DEBUG` is unset, `config('app.debug')` falls back
  to `false` (`config/app.php`: `env('APP_DEBUG', false)`), and several
  existing tests from `003` that assert on specific error-message content
  (not just status code) silently depended on a developer's local `.env`
  already setting `APP_DEBUG=true` — exactly the same class of hidden
  environment dependency as R1/R2, just a step further downstream. Fixing
  it the same way (declare it explicitly in `phpunit.xml`, matching the
  project's own stated default) keeps the fix minimal and consistent
  rather than rewriting the affected tests to avoid asserting on message
  content.
- **Alternatives considered**: Rewrite the affected tests to only assert
  status codes, not message content — rejected; message-content assertions
  are legitimate given `.env.example`'s own default is `APP_DEBUG=true`,
  and testing environments conventionally run with verbose errors. The gap
  was in `phpunit.xml` not declaring that default explicitly, not in the
  tests asserting too much.

## R4. Trigger scope

- **Decision**: `on: [push, pull_request]` with no branch filter — every
  push to every branch, and every pull request, runs the suite.
- **Rationale**: Directly matches spec.md FR-001 ("every push and every
  pull request"). A branch filter (e.g., only `main`) would leave feature
  branches unchecked until merge, defeating "catch a broken change before
  it merges" (User Story 1).
