# Data Model: Automated Tests for Multitenancy and Authentication

This feature adds no new persisted entities or schema. It documents the existing
entities the tests exercise, and the one new field-level guarantee (FR-012)
implementation must uphold, plus the test fixtures ("factories") needed to exercise
them.

## Existing Entities (unchanged schema)

### Ecosystem
Source: `api/Ecosystems/Models/Ecosystem.php`, table `ecosystems`
(`database/migrations/2025_08_29_184131_add_ecosystems_table.php`)

| Field | Notes |
|---|---|
| `id` | PK, referenced by `users.ecosystem_id` |
| `name` | unique, not null — used for `x-<app>-ecosystem-name` resolution |
| `description` | nullable |
| `branding` | JSON, not null |
| `front_config` | JSON, nullable |
| `hostname` | unique, nullable |

- **Test-relevant invariant**: identifiable via `id` or `name`; both resolution
  paths (`Helper::setEcosystemById`, `Helper::setEcosystemFromName`) must be
  covered by User Story 1 tests.

### User
Source: `Infrastructure\Auth\User` (`infrastructure/Auth/User.php`), table `users`
(`database/migrations/2014_10_12_000000_create_users_table.php` +
`2025_08_29_184131_add_ecosystems_table.php` for `ecosystem_id`)

| Field | Notes |
|---|---|
| `id` | PK |
| `ecosystem_id` | FK → `ecosystems.id`, not null, default `1` |
| `name`, `email` (unique), `password` | credentials |
| `active` | drives `AccessTokenChecker`'s active-user check |
| `deleted_at` | soft deletes |

- **Test-relevant invariant**: every `User` belongs to exactly one `Ecosystem`.
  The `HasEcosystem` trait registers `EcosystemScope` as a global scope AND forces
  `ecosystem_id` on save to `RequestContext::ecosystemId()` — so a `User` factory
  must be creatable both (a) inside a resolved-ecosystem test context (normal path)
  and (b) explicitly pinned to a given `ecosystem_id` regardless of context (needed
  to seed "the other tenant's" data before asserting it's invisible).

### Access Token / Refresh Token
Source: Laravel Passport tables (`oauth_access_tokens`, `oauth_refresh_tokens`,
`oauth_clients`) — standard Passport schema, not modified by this feature.

- **Test-relevant invariant**: an access token is scoped to a `User`, which is
  transitively scoped to one `Ecosystem`; `LoginProxy::proxy()` echoes
  `ecosystem_id` (from `Helper::getEcosystemId()`, i.e. the *request's* resolved
  ecosystem, not the token's) back in the login response payload — tests must
  assert these agree in the happy path and can be forced to disagree in the
  cross-ecosystem-header edge case (Acceptance Scenario US1-2).

## New Test Fixtures (factories)

### `EcosystemFactory` (`database/factories/EcosystemFactory.php`)
- Produces a valid, minimal `Ecosystem`: unique `name`, empty-but-valid `branding`
  JSON (`[]` or minimal keys), no `hostname` collision.
- No relationships defined at the factory level (a `User` factory attaches to one
  explicitly).

### `UserFactory` (`database/factories/UserFactory.php`)
- Produces a valid, `active` `User` with a hashed password and a **known plaintext
  password** exposed to the test (needed to exercise `POST /login`).
- Must support `->for(Ecosystem::factory(), 'ecosystem')`-style association (or
  equivalent explicit `ecosystem_id` state) so a test can deterministically place a
  user in "Ecosystem A" vs. "Ecosystem B."
- Replaces the dead `database/factories/ModelFactory.php` definition (wrong
  namespace, Laravel 5 API) — see research.md R2. `ModelFactory.php` is removed as
  part of this feature (Principle V: don't leave known-dead code alongside its
  replacement).

## New Guard Behavior (FR-012 — not a new entity, a new rejection path)

| Input | Current behavior | Required behavior |
|---|---|---|
| No ecosystem header/id/name present | Silently proceeds with no ecosystem in context; scoped queries run **unscoped** | Request is rejected before reaching controller logic (this feature's fix) |
| Ecosystem id/name present but no matching row | Already throws `NotFoundHttpException` via `Helper::getEcosystem()` — no gap here (confirmed during implementation) | Unchanged; covered by a regression test |
| Valid, existing ecosystem id or name | Resolves normally | Unchanged |

This is implemented as an early rejection in the `set.ecosystem` middleware path
(`SetEcosystemContext` → `RequestContext::setEcosystemFromRequest`), not as a new
persisted entity or migration.
