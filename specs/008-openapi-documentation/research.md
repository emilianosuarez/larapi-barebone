# Research: OpenAPI Documentation

## R1. Generator/UI package choice

**Decision**: `darkaonline/l5-swagger` `^11.1` (pulls in `zircote/swagger-php`
`^6.0` as its annotation/attribute processor and `swagger-api/swagger-ui` for
the browsable page).

**Rationale**: Confirmed via `composer show -a darkaonline/l5-swagger` against
this repo's actual lockfile state — `11.1.0` requires
`laravel/framework ^13.0 || ^12.1 || ^11.44` and `php ^8.2`, both satisfied
(this repo runs `laravel/framework v12.48.1` on `php 8.4.6`). It is a Laravel
service provider that wires three things this repo currently lacks: (1)
scanning configured paths for `#[OA\...]` attributes, (2) generating
`storage/api-docs/api-docs.json` from them, (3) serving a browsable Swagger UI
route backed by that JSON. It auto-registers via Laravel package discovery
(`composer.json`'s `extra.laravel.dont-discover` is empty, so discovery is
not disabled for any package).

**Alternatives considered**:
- Hand-rolling a route that returns `zircote/swagger-php`'s generated JSON
  with no UI: rejected — fails FR-001/SC-002 ("browsable", "identify ... in
  under 2 minutes"); a raw JSON download does not meet that bar and this repo
  would then have to maintain its own UI wiring for no benefit over an
  actively maintained package.
- `vyuldashev/laravel-openapi` (code-first, PHP objects instead of
  attributes): rejected — the user explicitly specified attribute-based
  `#[OA\...]` documentation colocated on controller methods, matching the
  existing (inert) docblock annotations' style family.

## R2. Attribute syntax migration from docblock annotations

**Decision**: Replace every `/** @OA\X(...) */` docblock in
`RoleController`, `PermissionController`, `UserController`, and the `Role`,
`Permission`, `User` models with `#[OA\X(...)]` PHP attributes, using
`use OpenApi\Attributes as OA;`. Existing docblocks carry no `use
OpenApi\Annotations as OA;` import today — meaning they were never
resolvable by a doctrine-annotations-based reader either, consistent with
"reaches no one." The attribute form is unambiguous without any `use`-based
alias resolution quirk.

**Rationale**: `zircote/swagger-php` `^6.0` fully supports PHP 8 attributes
(the format the user asked for) and this is the format the current
`zircote/swagger-php` project treats as primary going forward. One
consistent format across every controller directly satisfies FR-008/User
Story 3 (colocated, one style).

**Alternatives considered**: Keep old docblocks for already-documented
controllers and add attributes only to new ones — rejected per the user's
explicit choice (asked and confirmed: migrate everything for consistency).

## R3. Path/server modeling for the existing `/api` prefix gap

**Decision**: Add `#[OA\Server(url: "/api")]` at the root (via a dedicated
`infrastructure/OpenApi/OpenApiInfo.php` holder class carrying `#[OA\Info]`,
`#[OA\Server]`, and `#[OA\SecurityScheme]`) and keep individual operation
`path:` values exactly as already written (`/roles`, `/permissions/{id}`,
`/login`, etc. — no `/api/` prefix repeated on every operation).

**Rationale**: `infrastructure/Http/RouteServiceProvider.php` mounts every
module's routes under `Route::prefix('api')`, so the full served path is
always `/api` + the route's own path. OpenAPI's `servers[].url` +
`paths[].<path>` concatenate exactly this way — this models the real
routing structure once instead of duplicating `/api/` into 31 separate
`path:` strings (and risking drift if the prefix ever changes). This still
satisfies FR-002 ("path ... including the `/api` prefix as actually
served") because the rendered/served spec's effective request URL is the
server URL joined with the path — this is what Swagger UI displays and
uses when constructing "Try it out" requests.

**Alternatives considered**: Prefixing every `path:` with literal `/api`:
rejected as needless duplication across every one of the 31 operations, and
it would silently go stale if the prefix constant in
`RouteServiceProvider::$apiPrefix` ever changes.

## R4. Security scheme modeling for Passport password grant

**Decision**: `#[OA\SecurityScheme(securityScheme: "oauth2_security", type:
"oauth2", flows: new OA\Flow(flow: "password", tokenUrl: "/api/login",
refreshUrl: "/api/login/refresh", scopes: []))]`, referenced by
`security: [["oauth2_security" => []]]` on every endpoint that requires
authentication (i.e. everything except `GET /`, `POST /login`, `POST
/login/refresh`, `POST /users` (public registration), `POST
/password/forgot`, `POST /password/reset`).

**Rationale**: Matches `infrastructure/Auth/LoginProxy` /
`infrastructure/Auth/Controllers/LoginController.php`'s actual behavior —
credentials are exchanged for a token at `POST /login` (Passport password
grant under the hood) and refreshed at `POST /login/refresh`; this is the
one auth mechanism the constitution mandates (Principle IV: Passport via
`LoginProxy` exclusively) and the name `oauth2_security` is already the name
every pre-existing docblock in this codebase references, so reusing it keeps
every already-written `security: {"oauth2_security": {}}` block valid with
no rename needed.

**Alternatives considered**: Modeling scopes explicitly (e.g. per-permission
OAuth2 scopes matching `spatie/laravel-permission` permission strings):
rejected as out of scope — this repo's Passport client is configured for
password grant without granular scopes (`config/auth.php`,
`AuthServiceProvider`), so documenting scopes that don't exist would be
inaccurate, not more complete.

## R5. Where root metadata (`Info`/`Server`/`SecurityScheme`) lives

**Decision**: A new, non-controller PHP class,
`infrastructure/OpenApi/OpenApiInfo.php`, holding only class-level
`#[OA\Info(...)]`, `#[OA\Server(...)]`, and `#[OA\SecurityScheme(...)]`
attributes (no methods, never routed to, never instantiated — `zircote/
swagger-php` only needs the attributes to exist on a scanned class).

**Rationale**: None of `title`/`version`/`server`/`security scheme` belongs
to any single existing controller — attaching root metadata to, say,
`DefaultApiController` would make removing that controller silently break
the whole spec. `infrastructure/` is this repo's designated home for
cross-cutting concerns per Constitution Principle III ("Cross-cutting
concerns ... belong exclusively in `infrastructure/`").

**Alternatives considered**: Attaching `#[OA\Info]` to
`DefaultApiController` (the `GET /` handler): rejected for the coupling
reason above.

## R6. Annotation-scan path configuration

**Decision**: Publish `config/l5-swagger.php` and set
`documentations.default.paths.annotations` to `[base_path('api'),
base_path('infrastructure')]` (matching this repo's two PSR-4 roots, `Api\`
→ `api/` and `Infrastructure\` → `infrastructure/`, per `composer.json`).
Set `documentations.default.paths.docs_json` to the default
`storage/api-docs/api-docs.json` and leave the UI route at the package
default (`/api/documentation` when combined with the app's `/api`-prefixed
routing is *not* auto-applied by l5-swagger — l5-swagger registers its own
route group independently of this repo's custom `RouteServiceProvider`
scanning, using its own `routes.api` config, default prefix
`api/documentation`).

**Rationale**: Verified via `composer show -a` that the package is
self-contained (its own service provider, its own route registration) and
does not depend on this repo's `loadApiRoutes()` convention — no changes to
`RouteServiceProvider.php` are needed for the UI/JSON routes to exist.

**Alternatives considered**: Scanning only `api/` — rejected, would exclude
`LoginController`, `PasswordResetController`, `DefaultApiController`, and
the new `OpenApiInfo` root-metadata class, all of which live in
`infrastructure/`.

## R7. Verifying generation succeeds in CI (SC-004)

**Decision**: Set `L5_SWAGGER_GENERATE_ALWAYS=true` as a `phpunit.xml`
`<env>` (testing-only, matching the existing pattern of test-only env vars
already in that file, e.g. `PASSWORD_CLIENT_SECRET`), and add one PHPUnit
feature test that requests the generated JSON docs route and asserts a
`200` response whose decoded body contains every currently-registered API
path (derived from the app's actual route list at test time, not a
hand-copied literal list, so the test can't silently drift from the real
route table the way the original docblocks did).

**Rationale**: `L5_SWAGGER_GENERATE_ALWAYS=true` forces regeneration on
every request in the `testing` environment only (no perf cost in
production, where it stays unset/false and generation is an explicit
`artisan l5-swagger:generate` step), giving every `vendor/bin/phpunit` run
— including the existing CI workflow's `Run test suite` step — a real,
live check that generation from current attributes succeeds and every
route is present, satisfying SC-004 ("loads successfully ... in the
project's CI environment on a clean checkout") without adding a new CI
workflow step.

**Alternatives considered**: A separate `.github/workflows` step running
`php artisan l5-swagger:generate` directly: rejected as redundant — the new
PHPUnit test exercises the exact same generation code path and is already
covered by the existing `Run test suite` CI step, keeping one CI entry
point instead of two.
