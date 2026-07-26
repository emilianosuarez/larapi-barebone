# Quickstart: Validating This Feature

## Run the affected suites

```bash
vendor/bin/phpunit --testsuite Api
vendor/bin/phpunit --testsuite Infrastructure
```

## Validate User Story 1 (ACL enforcement)

```bash
vendor/bin/phpunit infrastructure/Http/Tests/AclEnforcementTest.php
```
Expected: no-token → 401; wrong/no permission → 403; correct permission →
200; partial multi-permission grant still → 403.

## Validate User Story 2 (Role/Permission CRUD + FR-006 fix)

```bash
vendor/bin/phpunit api/Roles/Tests/RoleManagementTest.php api/Permissions/Tests/PermissionManagementTest.php
```
Expected: full CRUD lifecycle passes for an authorized caller; unknown ids →
404; attaching an unknown permission id to a role → 404 reporting the
*permission* as not found.

## Validate User Story 3 (assignment governs access)

```bash
vendor/bin/phpunit api/Users/Tests/RoleAssignmentTest.php
```
Expected: assigning a role grants access to the endpoint its permission
gates; removing the role (or the role's permission) revokes it; `setRoles`
wholesale replacement drops access from a role no longer included.

## Full regression

```bash
vendor/bin/phpunit
```
Expected: all suites (this feature's additions plus 001/002's existing
tests) pass, deterministically, under 2 minutes.
