# Tasks: OpenAPI Documentation

**Input**: Design documents from `/specs/008-openapi-documentation/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/, quickstart.md (all present)

**Tests**: Included per Constitution Principle VI (new logic ships with PHPUnit tests).

**Organization**: Tasks are grouped by user story to enable independent implementation and testing of each story. Because attribute-based documentation is authored as one indivisible unit per controller method (method + path + parameters + security + request body + responses live in a single `#[OA\...]` call, not separable edits), US1 and US2's *implementation* tasks land together per controller (writing the full attribute); each story's *independent test* still verifies only that story's concern in isolation on the resulting artifact.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Can run in parallel (different files, no dependencies)
- **[Story]**: Which user story this task belongs to (e.g., US1, US2, US3)

---

## Phase 1: Setup

- [X] T001 Add `darkaonline/l5-swagger` (`^11.1`) to `composer.json` `require` and run `composer update darkaonline/l5-swagger` (research.md R1); confirm `zircote/swagger-php` `^6.0` and `swagger-api/swagger-ui` land as transitive dependencies in `composer.lock`
- [X] T002 Run `php artisan vendor:publish --provider "L5Swagger\L5SwaggerServiceProvider"`, producing `config/l5-swagger.php`
- [X] T003 In `config/l5-swagger.php`, set `documentations.default.paths.annotations` to `[base_path('api'), base_path('infrastructure')]` (research.md R6)
- [X] T004 [P] In `phpunit.xml`, add `<env name="L5_SWAGGER_GENERATE_ALWAYS" value="true"/>` inside the existing `<php>` block, alongside the other testing-only env vars (research.md R7)

**Checkpoint**: `php artisan l5-swagger:generate` runs without error and produces an (empty-of-custom-paths) `storage/api-docs/api-docs.json`.

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Root OpenAPI metadata that every endpoint attribute (all user stories) depends on — the `oauth2_security` scheme name and the `/api` server prefix must exist before any operation attribute can reference them.

**⚠️ CRITICAL**: No user story work can begin until this phase is complete

- [X] T005 Create `infrastructure/OpenApi/OpenApiInfo.php`: a non-routed class carrying `#[OA\Info(title: "Larapi Barebone API", version: "1.0.0")]`, `#[OA\Server(url: "/api")]`, and `#[OA\SecurityScheme(securityScheme: "oauth2_security", type: "oauth2", flows: new OA\Flow(flow: "password", tokenUrl: "/api/login", refreshUrl: "/api/login/refresh", scopes: []))]` (research.md R3-R5, data-model.md)

**Checkpoint**: `php artisan l5-swagger:generate` produces a document with top-level `info`, `servers`, and `components.securitySchemes.oauth2_security` populated.

---

## Phase 3: User Story 1 - Browse the full API reference in one place (Priority: P1) 🎯 MVP

**Goal**: Every one of the application's 31 endpoints (data-model.md's full inventory) appears in a single browsable Swagger UI page, grouped by domain tag, each with method, path, parameters, security requirement, and possible responses.

**Independent Test**: Run `php artisan l5-swagger:generate` then the route-coverage script in quickstart.md step 2 — every line reads `OK`, none read `MISSING`. Open `/api/documentation` in a browser and confirm a rendered page loads, grouped by tag.

### Implementation for User Story 1

Each task below writes the complete `#[OA\...]` attribute for its method(s) — method, path, tag, summary, path/query parameters, `security`, request body, and responses — since the attribute is one indivisible declaration (see note above). Tasks are still scoped and verified per-story: US1's independent test only checks method/path/tag/security/response-code coverage; US2's independent test (Phase 4) re-inspects these same files for body/schema completeness.

- [X] T006 [P] [US1] Migrate `RoleController`'s 6 methods (`getAll`, `getById`, `create`, `update`, `delete`, `addPermissions`, `removePermissions`) from docblock `@OA\...` to `#[OA\...]` attributes in `api/Roles/Controllers/RoleController.php`; add `use OpenApi\Attributes as OA;`; tag `roles`; fix the dangling `addPermissions`/`removePermissions` request body ref from `#/components/schemas/ExampleArray` (never defined — data-model.md) to `#/components/schemas/PermissionIdArray`
- [X] T007 [P] [US1] Migrate `PermissionController`'s 5 methods (`getAll`, `getById`, `create`, `update`, `delete`) from docblock `@OA\...` to `#[OA\...]` attributes in `api/Permissions/Controllers/PermissionController.php`; add `use OpenApi\Attributes as OA;`; tag `permissions`
- [X] T008 [P] [US1] Migrate `UserController`'s 6 already-documented methods (`getAll`, `getById`, `create`, `update`, `addRoles`, `setRoles`, `removeRoles`) from docblock `@OA\...` to `#[OA\...]` attributes, and add a new `#[OA\Delete]` attribute to the currently-undocumented `delete($userId)` method, in `api/Users/Controllers/UserController.php`; add `use OpenApi\Attributes as OA;`; tag `users`; fix the dangling `addRoles`/`setRoles`/`removeRoles` request body ref from `#/components/schemas/UserIdsArray` (never defined, and misnamed — it documents role IDs, not user IDs — data-model.md) to `#/components/schemas/RoleIdArray`
- [X] T009 [P] [US1] Add `#[OA\Get]`, `#[OA\Get]`, `#[OA\Post]`, `#[OA\Patch]`, `#[OA\Delete]` attributes to `EcosystemController`'s `getAll`, `getById`, `create`, `update`, `delete` (currently fully undocumented) in `api/Ecosystems/Controllers/EcosystemController.php`; add `use OpenApi\Attributes as OA;`; tag `ecosystems`
- [X] T010 [P] [US1] Add `#[OA\Post]` attributes to `LoginController::login`, `::refresh`, `::logout` in `infrastructure/Auth/Controllers/LoginController.php`; add `use OpenApi\Attributes as OA;`; tag `auth`; `login`/`refresh` have no `security` requirement (public), `logout` requires `oauth2_security` (data-model.md inventory)
- [X] T011 [P] [US1] Add `#[OA\Post]` attributes to `PasswordResetController::forgot` and `::reset` in `infrastructure/Auth/Controllers/PasswordResetController.php`; add `use OpenApi\Attributes as OA;`; tag `auth`; no `security` requirement (both public, pre-authentication flows)
- [X] T012 [P] [US1] Add a `#[OA\Get]` attribute to `DefaultApiController::index` in `infrastructure/Api/Controllers/DefaultApiController.php`; add `use OpenApi\Attributes as OA;`; tag `default`; no `security` requirement (public)
- [X] T013 [US1] Run `php artisan l5-swagger:generate` and the quickstart.md step 2 route-coverage script; fix any `MISSING` route or generation error before proceeding (depends on T006-T012)

**Checkpoint**: All 31 endpoints are documented and browsable; SC-001 and SC-002 are satisfiable by manual inspection.

---

## Phase 4: User Story 2 - Understand request/response shape without trial and error (Priority: P2)

**Goal**: Every endpoint that accepts a body or returns a resource has its shape fully documented via reusable named schemas, with no dangling `$ref`.

**Independent Test**: Open `/api/documentation`, expand `POST /roles` — required fields (`name`) and an example (`Administrator`) are visible; expand `GET /roles/{id}`'s `200` response — the `Role` schema (id, name) is visible; confirm no schema reference in the generated `storage/api-docs/api-docs.json` is unresolved.

### Implementation for User Story 2

- [X] T014 [P] [US2] Migrate the `Role` schema from docblock `@OA\Schema` to `#[OA\Schema(schema: "Role")]` attribute on `api/Roles/Models/Role.php`; add `use OpenApi\Attributes as OA;`
- [X] T015 [P] [US2] Migrate the `Permission` schema from docblock `@OA\Schema` to `#[OA\Schema(schema: "Permission")]` attribute on `api/Permissions/Models/Permission.php`; add `use OpenApi\Attributes as OA;`
- [X] T016 [P] [US2] Migrate the `User` and `UserUpdate` schemas from docblock `@OA\Schema` to two `#[OA\Schema(...)]` attributes on `api/Users/Models/User.php`; add `use OpenApi\Attributes as OA;`
- [X] T017 [P] [US2] Add a new `#[OA\Schema(schema: "Ecosystem")]` attribute on `api/Ecosystems/Models/Ecosystem.php` (fields: `id` integer, `name` string required, `description` string, `branding` object required, `front_config` object, `hostname` string — per `CreateEcosystemRequest` rules and the model's `$fillable`); add `use OpenApi\Attributes as OA;`
- [X] T018 [P] [US2] Add the two new array schemas referenced by T006/T008 — `#[OA\Schema(schema: "PermissionIdArray", type: "array", items: new OA\Items(type: "integer"))]` and `#[OA\Schema(schema: "RoleIdArray", type: "array", items: new OA\Items(type: "integer"))]` — as attributes on `infrastructure/OpenApi/OpenApiInfo.php` (same home as the other root-level, no-single-owner metadata; data-model.md)
- [X] T019 [US2] Create `infrastructure/OpenApi/Tests/OpenApiDocumentationTest.php` (extends `Infrastructure\Testing\TestCase`): request the generated docs JSON route, assert `200`; decode the body and assert every path from `php artisan route:list --path=api` is present (mirrors quickstart.md step 2, automated); assert `components.schemas` contains `Role`, `Permission`, `User`, `UserUpdate`, `Ecosystem`, `PermissionIdArray`, `RoleIdArray` with no dangling `$ref` anywhere in the document (depends on T014-T018)

**Checkpoint**: Every documented request body and response resource resolves to a real, reusable schema; SC-001 is now automatically, continuously verified (not just manually) via T019, satisfying SC-004.

---

## Phase 5: User Story 3 - Keep documentation in sync with the code that implements it (Priority: P3)

**Goal**: Every endpoint uses the same documentation style (PHP 8 attributes, not docblocks), so there is exactly one place to update per endpoint and no separately-maintained duplicate.

**Independent Test**: `grep -rn "@OA\\\\" api/ infrastructure/` returns zero matches (no docblock-style annotations remain anywhere); every controller/model touched by this feature uses `#[OA\...]` exclusively.

### Implementation for User Story 3

- [X] T020 [US3] Add a test method to `infrastructure/OpenApi/Tests/OpenApiDocumentationTest.php` (from T019) asserting `grep -rn '@OA\\' api/ infrastructure/` (or an equivalent PHP file-scan) finds zero remaining docblock-style `@OA` annotations, guarding against regression back to the inert pre-feature style (depends on T006-T012, T014-T017, T019)

**Checkpoint**: 100% attribute-style documentation confirmed by an automated, CI-enforced check — not just a one-time manual migration.

---

## Phase 6: Polish & Cross-Cutting Concerns

- [X] T021 Run `vendor/bin/phpunit` twice, confirm identical green results, per this project's established verification pattern
- [X] T022 Simulate a clean CI checkout locally (move `.env` and `storage/oauth-*.key` aside), run `vendor/bin/phpunit`, confirm still green (proves `L5_SWAGGER_GENERATE_ALWAYS` and annotation scanning both work with no local-only state), then restore
- [X] T023 Run the full quickstart.md validation manually (`php artisan serve`, open `/api/documentation`, visually confirm grouping/tags/auth locks) before considering the feature done

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: No dependencies — can start immediately
- **Foundational (Phase 2)**: Depends on Setup (T001-T004) completion — BLOCKS all user stories (every operation attribute references the `oauth2_security` scheme and relies on the `/api` server prefix defined here)
- **User Story 1 (Phase 3)**: Depends on Foundational (T005)
- **User Story 2 (Phase 4)**: Depends on Foundational (T005); schema tasks (T014-T018) are independent of Phase 3's controller edits but T019's test depends on Phase 3 having generated a complete document (T013) to compare against
- **User Story 3 (Phase 5)**: Depends on Phases 3 and 4 being complete (it asserts *their* output contains no leftover docblocks)
- **Polish (Phase 6)**: Depends on all prior phases

### Parallel Opportunities

- T001-T004 (Setup) are mostly sequential (config depends on the package being installed) except T004, which is independent
- T006-T012 (all US1 controller/auth edits) touch disjoint files — fully parallel
- T014-T018 (all US2 schema edits) touch disjoint files — fully parallel, and parallel with T006-T012 (different files, though T018 lands in the same file as T005 — sequence after T005)

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Complete Phase 1: Setup
2. Complete Phase 2: Foundational
3. Complete Phase 3: User Story 1
4. **STOP and VALIDATE**: quickstart.md steps 1-3
5. This alone already satisfies FR-001/002/003/006/007/010/011 and SC-001/002

### Incremental Delivery

1. Setup + Foundational → generator/UI wired, root metadata exists
2. User Story 1 → every endpoint listed and browsable (MVP)
3. User Story 2 → every body/response shape documented, zero dangling refs
4. User Story 3 → style consistency enforced by an automated test
5. Polish → full-suite + clean-checkout verification, then commit/push/CI per established project workflow

## Notes

- [P] tasks touch different files and have no ordering dependency on each other within their phase
- Commit after each phase checkpoint, not after every individual task, to keep the history reviewable
- T019/T020 land in the same new test file — write T019 first, then extend it with T020's method
