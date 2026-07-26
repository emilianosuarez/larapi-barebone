# Data Model: Automated Tests for Roles, Permissions, and ACL

No schema changes. Documents existing entities the tests exercise, the one
new field-level correction (FR-006), and new test fixtures.

## Existing Entities (unchanged)

### Role (`Api\Roles\Models\Role`, table `roles`)
Fields: `id`, `name` (unique with `guard_name`), `guard_name`. Belongs to
many `Permission`s (`model_has_permissions`... actually `role_has_permissions`
pivot, standard spatie schema). Not Ecosystem-scoped (`config('permission.teams')`
is `false`).

### Permission (`Api\Permissions\Models\Permission`, table `permissions`)
Fields: `id`, `name` (unique with `guard_name`), `guard_name`. Not
Ecosystem-scoped.

### User ↔ Role (`model_has_roles` pivot, standard spatie schema)
A `User` may hold zero or more `Role`s (`spatie/laravel-permission`'s
`HasRoles` trait, already on `Infrastructure\Auth\User`). Governs what
`Acl::handle()`'s `$user->getRoleNames()` returns for that user.

## New Test Fixtures (factories)

### `RoleFactory` (`database/factories/RoleFactory.php`)
Unique `name`, `guard_name` defaulting to `'api'`.

### `PermissionFactory` (`database/factories/PermissionFactory.php`)
Unique `name`, `guard_name` defaulting to `'api'`.

## Corrected Behavior (FR-006 — not a new entity, a corrected error path)

| Input | Current behavior | Required behavior |
|---|---|---|
| `POST /api/roles/{id}/permissions` with a permission id that doesn't exist | Throws `Api\Roles\Exceptions\RoleNotFoundException` → 404 "The role was not found" (wrong — the role exists, the permission doesn't) | Throws `Api\Permissions\Exceptions\PermissionNotFoundException` → 404 "The permission was not found" |
| Same endpoint with a permission id that exists | Attaches normally | Unchanged |

## RBAC Access Chain (what User Story 3's tests assert, end to end)

```
Permission (e.g. "roles.getAll")
    ↓ attached to
Role (e.g. "role-viewer")
    ↓ assigned to
User
    ↓ authenticates, calls
GET /api/roles  →  Acl derives required permission "roles.getAll"
                →  checks User's Role(s) for that permission
                →  200 if present, 403 if not
```
