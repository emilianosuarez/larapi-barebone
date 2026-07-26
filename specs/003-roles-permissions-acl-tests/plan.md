# Implementation Plan: Automated Tests for Roles, Permissions, and ACL

**Branch**: `003-roles-permissions-acl-tests` | **Date**: 2026-07-26 | **Spec**: [spec.md](./spec.md)

**Input**: Feature specification from `/specs/003-roles-permissions-acl-tests/spec.md`

## Summary

Add PHPUnit coverage for the skeleton's `spatie/laravel-permission`-backed
RBAC system: `Infrastructure\Http\Middleware\Acl`'s core enforcement
(401/403/200), the `Role` and `Permission` CRUD endpoints, and the
User↔Role↔Permission assignment chain that actually governs access. Adds
`Role`/`Permission` factories following the pattern established in
`001-multitenancy-auth-tests`. Fixes one real defect found while grounding
the tests: `RoleService::checkValidityOfPermissions()` throws
`Api\Roles\Exceptions\RoleNotFoundException` (with an extra constructor
argument that class doesn't declare and silently ignores) when an attached
permission id is invalid — it should throw the already-existing
`Api\Permissions\Exceptions\PermissionNotFoundException`.

## Technical Context

**Language/Version**: PHP 8.4, Laravel 12 (unchanged)

**Primary Dependencies**: `spatie/laravel-permission` (already in use, no
version change). No new dependencies.

**Storage**: Same SQLite in-memory test database and `phpunit.xml` env
established by `001-multitenancy-auth-tests`. `roles`/`permissions` tables
already migrated (`2025_09_01_143953_create_permission_tables.php`).

**Testing**: PHPUnit, `Infrastructure\Testing\TestCase`, `RefreshDatabase`,
same conventions as the two prior features.

**Target Platform**: Unchanged.

**Project Type**: Single Laravel API project, same layout.

**Performance Goals**: N/A (test-coverage feature).

**Constraints**:
- Permission names consumed by tests are derived from the *actual* running
  `Acl::getPermissionName()` logic, verified by executing it against the
  real registered routes (not guessed): `roles.getAll`, `roles.getById`,
  `roles.create`, `roles.update`, `roles.delete`,
  `rolesPermissions.addPermissions`, `rolesPermissions.removePermissions`,
  `permissions.getAll`, `permissions.getById`, `permissions.create`,
  `permissions.update`, `permissions.delete`, `usersRoles.addRoles`,
  `usersRoles.setRoles`, `usersRoles.removeRoles`.
- `config('permission.teams')` is `false` in this skeleton — Roles and
  Permissions are global, not Ecosystem-scoped. Tests must not assume
  per-ecosystem isolation of the RBAC catalog (that would be testing
  behavior that doesn't exist); this is documented, not changed.
- Both `Api\Roles\Models\Role` and `Spatie\Permission\Models\Role` (the
  latter used internally by `Acl::handle()` via `Role::findByName()`) point
  at the same `roles` table — records are interchangeable between the two
  class handles; tests may use either, but should prefer the `Api\Roles\...`
  models to match what the CRUD endpoints themselves use.
- spatie/laravel-permission caches role/permission lookups
  (`PermissionRegistrar`); as already handled in
  `api/Users/Tests/TokenLifecycleTest.php`, tests that create roles/
  permissions and then immediately rely on them in an HTTP request within
  the same test method must call
  `app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions()`
  after mutating role/permission assignments.

**Scale/Scope**: 2 new factories (`RoleFactory`, `PermissionFactory`), ~4 new
test files (`AclEnforcementTest`, `RoleManagementTest`,
`PermissionManagementTest`, `RoleAssignmentTest`), 1 one-line production bug
fix (`RoleService.php`).

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Principle | Check | Result |
|---|---|---|
| I. API-First, No Server-Rendered Views | Pure test + one exception-type fix; no views touched | ✅ PASS |
| II. Multitenancy by Default (Ecosystem) | Tests document, not violate, the existing (pre-this-feature) global-RBAC design; no ecosystem-scoped data is exposed cross-tenant by this feature | ✅ PASS |
| III. Modular Resource Structure | New tests colocated in `api/Roles/Tests/`, `api/Permissions/Tests/`, `api/Users/Tests/` (for role assignment) and `infrastructure/Http/Tests/` (for the Acl middleware itself); new factories in `database/factories/` | ✅ PASS |
| IV. Consistent Auth & Permissions | This feature *is* the test coverage for the permissions system; no new auth mechanism | ✅ PASS |
| V. Opinionated Minimalism ("Barebone") | No new dependencies; the one production fix is a 1-line exception-type correction, not a refactor | ✅ PASS |
| VI. Progressive Testing Discipline | Closes the single largest untested surface named in the project's own roadmap discussion | ✅ PASS |

No violations. Complexity Tracking table intentionally left empty.

*Re-checked after Phase 1 design: still no violations.*

## Project Structure

### Documentation (this feature)

```text
specs/003-roles-permissions-acl-tests/
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── acl-and-rbac-endpoints.md
└── tasks.md
```

### Source Code (repository root)

```text
database/factories/
├── RoleFactory.php          # new
└── PermissionFactory.php    # new

api/Roles/
├── Models/Role.php          # updated: HasFactory + newFactory()
├── Services/RoleService.php # updated: fix mislabeled exception (FR-006)
└── Tests/
    └── RoleManagementTest.php   # new

api/Permissions/
├── Models/Permission.php    # updated: HasFactory + newFactory()
└── Tests/
    └── PermissionManagementTest.php  # new

api/Users/Tests/
└── RoleAssignmentTest.php   # new: US3, addRoles/setRoles/removeRoles

infrastructure/Http/Tests/
└── AclEnforcementTest.php   # new: US1, core 401/403/200 mechanism
```

**Structure Decision**: Same colocation convention as prior features. The
Acl middleware itself lives in `infrastructure/Http/Middleware/`, so its
dedicated enforcement test lives in the sibling `infrastructure/Http/Tests/`
— the first test file for that module, exercising the `Infrastructure`
PHPUnit testsuite via HTTP (unlike `002`'s pure-unit exception test).

## Complexity Tracking

*No entries — Constitution Check reported no violations requiring justification.*
