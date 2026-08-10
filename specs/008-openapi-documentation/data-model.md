# Data Model: OpenAPI Documentation

This feature's "data" is the documentation metadata itself (spec entities
from `spec.md`), realized as `zircote/swagger-php` PHP attributes. No
database schema changes.

## Endpoint documentation entry → `#[OA\Get|Post|Patch|Delete(...)]`

One attribute instance per controller method, attached directly above the
method it documents. Fields used, mapped from `spec.md`'s FR-002/003/004/006:

| Spec field | Attribute property |
|---|---|
| HTTP method | attribute class (`OA\Get`, `OA\Post`, `OA\Patch`, `OA\Delete`) |
| path | `path:` (relative to the root `#[OA\Server(url: "/api")]`, see research.md R3) |
| summary | `summary:` |
| grouping (FR-011) | `tags:` — one tag per domain area: `roles`, `permissions`, `users`, `ecosystems`, `auth` |
| path parameters | `parameters:` → `new OA\Parameter(name:, in: "path", required: true, schema:)` |
| query parameters | `parameters:` → `new OA\Parameter(name: "filters", in: "query", schema:)` |
| request body shape | `requestBody:` → `new OA\RequestBody(content: new OA\JsonContent(ref: ...))` |
| security requirement | `security:` → `[["oauth2_security" => []]]`, omitted on the 6 public endpoints listed in research.md R4 |
| responses | `responses:` → one `new OA\Response(response:, description:)` per possible status |

**Full endpoint inventory** (31 routes, confirmed against the actual route
files — this is the authoritative list every controller method attribute
must cover):

| Method | Path (relative to `/api`) | Controller::method | Auth required |
|---|---|---|---|
| GET | `/` | `DefaultApiController::index` | no |
| POST | `/login` | `LoginController::login` | no |
| POST | `/login/refresh` | `LoginController::refresh` | no |
| POST | `/logout` | `LoginController::logout` | yes |
| POST | `/password/forgot` | `PasswordResetController::forgot` | no |
| POST | `/password/reset` | `PasswordResetController::reset` | no |
| GET | `/roles` | `RoleController::getAll` | yes |
| GET | `/roles/{id}` | `RoleController::getById` | yes |
| POST | `/roles` | `RoleController::create` | yes |
| PATCH | `/roles/{id}` | `RoleController::update` | yes |
| DELETE | `/roles/{id}` | `RoleController::delete` | yes |
| POST | `/roles/{id}/permissions` | `RoleController::addPermissions` | yes |
| DELETE | `/roles/{id}/permissions` | `RoleController::removePermissions` | yes |
| GET | `/permissions` | `PermissionController::getAll` | yes |
| GET | `/permissions/{id}` | `PermissionController::getById` | yes |
| POST | `/permissions` | `PermissionController::create` | yes |
| PATCH | `/permissions/{id}` | `PermissionController::update` | yes |
| DELETE | `/permissions/{id}` | `PermissionController::delete` | yes |
| GET | `/users` | `UserController::getAll` | yes |
| POST | `/users` | `UserController::create` | no (public registration) |
| GET | `/users/{id}` | `UserController::getById` | yes (owner) |
| PATCH | `/users/{id}` | `UserController::update` | yes (owner) |
| DELETE | `/users/{id}` | `UserController::delete` | yes |
| POST | `/users/{id}/roles` | `UserController::addRoles` | yes |
| PATCH | `/users/{id}/roles` | `UserController::setRoles` | yes |
| DELETE | `/users/{id}/roles` | `UserController::removeRoles` | yes |
| GET | `/ecosystems` | `EcosystemController::getAll` | yes |
| GET | `/ecosystems/{id}` | `EcosystemController::getById` | yes |
| POST | `/ecosystems` | `EcosystemController::create` | yes |
| PATCH | `/ecosystems/{id}` | `EcosystemController::update` | yes |
| DELETE | `/ecosystems/{id}` | `EcosystemController::delete` | yes |

## Resource definition → `#[OA\Schema(schema: "...")]`

Attached at class level on each Eloquent model, per spec's "one definition
per domain model" (Assumptions). Existing schemas (`Role`, `Permission`,
`User`, `UserUpdate`) are migrated as-is from their current docblock form
(field names/types/examples unchanged — no behavior change, just syntax).

**New schemas needed** (gaps found while mapping real request/response
shapes, not present in any prior docblock):

- **`Ecosystem`** — no schema exists today because `EcosystemController` has
  no documentation at all. Fields taken from
  `api/Ecosystems/Requests/CreateEcosystemRequest` validation rules and the
  `Ecosystem` model's fillable attributes.
- **`PermissionIdArray`** — replaces the dangling, never-defined
  `#/components/schemas/ExampleArray` reference currently in
  `RoleController::addPermissions`/`removePermissions` docblocks (a real
  defect: this `$ref` points nowhere, `zircote/swagger-php` v6 fails
  generation loudly on an unresolvable `$ref` when strict-refs is on — see
  Edge Cases in spec.md, "malformed or conflicting annotation"). Modeled as
  `type: "array", items: new OA\Items(type: "integer")`, matching
  `RoleService::addPermissions(array $permissionIds)`'s actual signature.
- **`RoleIdArray`** — replaces the dangling `#/components/schemas/
  UserIdsArray` reference in `UserController::addRoles`/`setRoles`/
  `removeRoles` (also never defined; also misleadingly named — it documents
  role IDs being attached to a user, not user IDs). Same array-of-integer
  shape, matching `UserService::addRoles`/`setRoles`/`removeRoles`.

No state transitions apply — these are static documentation attributes, not
domain entities with lifecycle.

## API reference document → l5-swagger-generated `storage/api-docs/api-docs.json`

Top-level metadata lives on `infrastructure/OpenApi/OpenApiInfo.php` (see
research.md R5): `#[OA\Info(title: "Larapi Barebone API", version: "1.0.0")]`
— a static literal, not `Infrastructure\Version::getGitTag()` (which shells
out to `git describe --tags`); with `L5_SWAGGER_GENERATE_ALWAYS=true` in
testing (research.md R7) the doc regenerates on every request, and shelling
out to git on every test request is unnecessary fragility (no tags in a
shallow CI checkout, exec disabled in some sandboxes) for a version string
nothing currently depends on. `#[OA\Server(url: "/api")]`,
`#[OA\SecurityScheme(securityScheme: "oauth2_security", ...)]` (research.md
R4). Regenerated by `zircote/swagger-php` scanning `api/` + `infrastructure/`
(research.md R6) whenever `L5_SWAGGER_GENERATE_ALWAYS` is true (testing) or
via `php artisan l5-swagger:generate` (all other environments).
