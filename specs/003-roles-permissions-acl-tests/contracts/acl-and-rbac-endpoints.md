# Contract: ACL Enforcement and Roles/Permissions Endpoints

These endpoints already exist. This documents the contract this feature's
tests verify — it is a specification of expected behavior, not new surface.

## Acl enforcement (applies to every `api-protected`/`api-owner` route)

| Given | Then |
|---|---|
| No `Authorization: Bearer` token | `401 Unauthorized` |
| Valid token, active user, user's role(s) do not grant the derived permission | `403 Forbidden` |
| Valid token, active user, user's role(s) grant the derived permission | Request proceeds to the controller |

Permission name derivation is fixed and verified — see research.md R1.

## `Role` CRUD (`api/roles`, permission names per R1)

| Method | Path | Permission | Success | Not found |
|---|---|---|---|---|
| GET | `/api/roles` | `roles.getAll` | 200, list | — |
| GET | `/api/roles/{id}` | `roles.getById` | 200, role | 404 |
| POST | `/api/roles` | `roles.create` | 201, role | — |
| PATCH | `/api/roles/{id}` | `roles.update` | 200, role | 404 |
| DELETE | `/api/roles/{id}` | `roles.delete` | 200/204 | 404 |
| POST | `/api/roles/{id}/permissions` | `rolesPermissions.addPermissions` | 200, role with permissions | 404 role; 404 **permission** (FR-006, corrected) |
| DELETE | `/api/roles/{id}/permissions` | `rolesPermissions.removePermissions` | 200, role without permissions | 404 role |

## `Permission` CRUD (`api/permissions`)

| Method | Path | Permission | Success | Not found |
|---|---|---|---|---|
| GET | `/api/permissions` | `permissions.getAll` | 200, list | — |
| GET | `/api/permissions/{id}` | `permissions.getById` | 200, permission | 404 |
| POST | `/api/permissions` | `permissions.create` | 201, permission | — |
| PATCH | `/api/permissions/{id}` | `permissions.update` | 200, permission | 404 |
| DELETE | `/api/permissions/{id}` | `permissions.delete` | 200/204 | 404 |

## User ↔ Role assignment (`api/users/{id}/roles`)

| Method | Path | Permission | Effect |
|---|---|---|---|
| POST | `/api/users/{id}/roles` | `usersRoles.addRoles` | Adds given role id(s) to the user's existing roles |
| PATCH | `/api/users/{id}/roles` | `usersRoles.setRoles` | Replaces the user's roles wholesale with the given id(s) |
| DELETE | `/api/users/{id}/roles` | `usersRoles.removeRoles` | Removes given role id(s) from the user's roles |

## What User Story 3 proves (composed, not a new endpoint)

A `Role` granting permission `X`, assigned to a `User` via
`POST /api/users/{id}/roles`, makes that `User`'s subsequent requests to the
endpoint gated by `X` succeed; removing the `Role` via
`DELETE /api/users/{id}/roles` (or revoking `X` from the `Role` via
`DELETE /api/roles/{id}/permissions`) makes them fail again with `403`.
