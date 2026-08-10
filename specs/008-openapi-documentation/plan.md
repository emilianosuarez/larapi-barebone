# Implementation Plan: OpenAPI Documentation

**Branch**: `main` (this repo's spec-kit features are implemented directly
on `main`, per specs 001-007 precedent — no per-feature branch) | **Date**: 2026-08-10 | **Spec**: [spec.md](./spec.md)

**Input**: Feature specification from `/specs/008-openapi-documentation/spec.md`

**Note**: This template is filled in by the `/speckit-plan` command; its definition describes the execution workflow.

## Summary

Every HTTP endpoint in the application gets colocated, structured API
documentation as PHP 8 attributes (`#[OA\Get]`, `#[OA\Post]`, etc. from
`zircote/swagger-php`), migrating the existing-but-inert docblock-style
`@OA` annotations (`RoleController`, `PermissionController`,
`UserController`, and their models) to the same attribute format, and
adding attributes to every endpoint that currently has none (Ecosystems
CRUD, `UserController::delete`, Login/Refresh/Logout, Password
forgot/reset, API root). `darkaonline/l5-swagger` is installed to actually
generate an OpenAPI JSON document from those attributes and serve it
through a browsable Swagger UI route, so the documentation reaches an
engineer instead of remaining an inert comment. Two genuine defects found
while mapping the real request bodies are fixed in the same pass: two
dangling `$ref`s (`ExampleArray`, `UserIdsArray`) that point at schemas
never defined anywhere, and a misleading schema name (`UserIdsArray`
actually documents role IDs).

## Technical Context

**Language/Version**: PHP 8.4 (repo baseline; `darkaonline/l5-swagger`
`^11.1` requires `php ^8.2`, satisfied)

**Primary Dependencies**: `darkaonline/l5-swagger` `^11.1` (new,
`require-dev`... actually `require` — see rationale below), transitively
`zircote/swagger-php` `^6.0` and `swagger-api/swagger-ui`; Laravel 12
(`^12.1` satisfied by installed `v12.48.1`)

**Storage**: N/A — no database changes; generated spec is a file
(`storage/api-docs/api-docs.json`), already a Laravel-managed writable
path

**Testing**: PHPUnit 11 (existing suite), one new feature test asserting
generated-docs completeness against the live route table

**Target Platform**: Same as the rest of the repo — API server, plus this
feature adds one new human-facing surface (the Swagger UI route) reachable
wherever the API itself is reachable

**Project Type**: Web service (existing structure, no new project)

**Performance Goals**: N/A — documentation generation is not on any
request's hot path outside `testing` env (see research.md R7); no
performance requirement from spec.md

**Constraints**: Must not require a manual one-off step beyond normal
setup/deploy (FR-010) — satisfied by Laravel package auto-discovery for
the service provider/routes, and `L5_SWAGGER_GENERATE_ALWAYS` only in
testing (production regenerates via a standard `artisan` command, the same
pattern this repo already uses for other setup steps, e.g. `artisan
migrate`)

**Scale/Scope**: 31 existing routes across 5 domain areas (research.md /
data-model.md have the full inventory); no new routes are added by this
feature itself (the Swagger UI's own 2-3 routes are registered by the
package, outside this repo's custom route-loading convention)

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

- **Principle I (API-First, No Server-Rendered Views)**: The Swagger UI
  page is a *developer tool* view (like `php artisan route:list` or a
  README), not a product feature or server-rendered business-logic view —
  it renders a static JSON document client-side via `swagger-api/
  swagger-ui`'s bundled assets, the same category of exception this
  principle's own rationale carves out ("`resources/views` exists only for
  framework scaffolding ... MUST NOT host product features"). PASS.
- **Principle II (Multitenancy by Default)**: No domain entity, query, or
  ecosystem-scoping logic is touched by this feature — purely
  documentation metadata layered on top of existing, unchanged
  controllers/services. PASS (not applicable).
- **Principle III (Modular Resource Structure)**: New root-metadata class
  goes in `infrastructure/OpenApi/` (a cross-cutting concern, not a
  domain resource) per this principle's own text. Per-domain endpoint
  attributes stay inside each domain's existing `Controllers/` files —
  no new top-level structure introduced. PASS.
- **Principle IV (Consistent Auth & Permissions)**: The documented
  security scheme (`oauth2_security`, password grant) describes the
  *existing* `LoginProxy`/Passport flow exactly as implemented — this
  feature does not add or change any auth mechanism. PASS.
- **Principle V (Opinionated Minimalism)**: One new dependency
  (`darkaonline/l5-swagger`, pulling in `zircote/swagger-php`) is added.
  Justified against the "every API built on top of it would need" bar:
  API documentation generation is a need of *every* project derived from
  this skeleton, and the skeleton already started this work (dangling
  `@OA` docblocks exist today) without finishing it — this feature
  completes an already-committed-to capability rather than introducing a
  new one. PASS, with justification recorded here per the constitution's
  requirement that new dependencies be justified against Principle V.
- **Principle VI (Progressive Testing Discipline)**: New logic
  (documentation completeness) ships with a PHPUnit test (research.md
  R7). PASS.

No violations requiring the Complexity Tracking table below.

## Project Structure

### Documentation (this feature)

```text
specs/008-openapi-documentation/
├── plan.md              # This file (/speckit-plan command output)
├── research.md          # Phase 0 output (/speckit-plan command)
├── data-model.md         # Phase 1 output (/speckit-plan command)
├── quickstart.md        # Phase 1 output (/speckit-plan command)
├── contracts/           # Phase 1 output (/speckit-plan command)
└── tasks.md             # Phase 2 output (/speckit-tasks command - NOT created by /speckit-plan)
```

### Source Code (repository root)

```text
composer.json                                  # add darkaonline/l5-swagger require
config/l5-swagger.php                           # new, published from the package; annotation paths set to api/ + infrastructure/
phpunit.xml                                     # add L5_SWAGGER_GENERATE_ALWAYS=true test env var

infrastructure/
├── OpenApi/
│   └── OpenApiInfo.php                         # new: root #[OA\Info]/#[OA\Server]/#[OA\SecurityScheme]
├── Api/Controllers/DefaultApiController.php    # add #[OA\Get] on index()
├── Auth/Controllers/
│   ├── LoginController.php                     # add #[OA\Post] on login()/refresh()/logout()
│   └── PasswordResetController.php             # add #[OA\Post] on forgot()/reset()

api/
├── Roles/
│   ├── Controllers/RoleController.php          # migrate docblocks -> attributes (all 6 methods)
│   └── Models/Role.php                         # migrate #[OA\Schema] -> attribute
├── Permissions/
│   ├── Controllers/PermissionController.php    # migrate docblocks -> attributes (all 5 methods)
│   └── Models/Permission.php                   # migrate #[OA\Schema] -> attribute
├── Users/
│   ├── Controllers/UserController.php          # migrate docblocks -> attributes; add delete()
│   └── Models/User.php                         # migrate #[OA\Schema] (User, UserUpdate) -> attributes
└── Ecosystems/
    ├── Controllers/EcosystemController.php     # add #[OA\...] on all 5 methods (none exist today)
    └── Models/Ecosystem.php                    # add new #[OA\Schema(schema: "Ecosystem")]

# tests (new)
api/OpenApi/ (or infrastructure/Testing equivalent — finalized in tasks.md)
└── DocumentationGenerationTest.php             # asserts generated spec covers every live route
```

**Structure Decision**: No new "project" — this is documentation metadata
added to the existing modular structure (Constitution Principle III), plus
one new cross-cutting `infrastructure/OpenApi/` directory for root metadata
that doesn't belong to any single domain, following the same pattern
`infrastructure/Transformers/`, `infrastructure/Auth/`, etc. already use.

## Complexity Tracking

*No violations — table not needed.*
