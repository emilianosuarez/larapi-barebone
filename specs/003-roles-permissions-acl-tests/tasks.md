# Tasks: Automated Tests for Roles, Permissions, and ACL

**Input**: Design documents from `/specs/003-roles-permissions-acl-tests/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/, quickstart.md (all present)

**Tests**: This feature's deliverable is test coverage — test-writing tasks
are the primary implementation tasks (Constitution Principle VI).

## Format: `[ID] [P?] [Story] Description`

---

## Phase 1: Setup

None needed — reuses `001-multitenancy-auth-tests`'s SQLite/testing infra.

---

## Phase 2: Foundational (Blocking Prerequisites)

- [X] T001 [P] Add `HasFactory` trait + `newFactory()` returning
  `RoleFactory::new()` to `api/Roles/Models/Role.php`
- [X] T002 [P] Add `HasFactory` trait + `newFactory()` returning
  `PermissionFactory::new()` to `api/Permissions/Models/Permission.php`
- [X] T003 [P] Create `database/factories/RoleFactory.php`: unique `name`,
  `guard_name` default `'api'` (depends on T001, research.md R4)
- [X] T004 [P] Create `database/factories/PermissionFactory.php`: unique
  `name`, `guard_name` default `'api'` (depends on T002, research.md R4)
- [X] T005 Fix `api/Roles/Services/RoleService.php`'s
  `checkValidityOfPermissions()`: throw
  `Api\Permissions\Exceptions\PermissionNotFoundException` instead of
  `RoleNotFoundException($missing[0])`; update `use` imports (research.md R3,
  FR-006)
- [X] T005b Fix `infrastructure/Http/Middleware/Acl.php`: wrap
  `$role->hasPermissionTo($permissionName)` in `try`/`catch
  (Spatie\Permission\Exceptions\PermissionDoesNotExist)` so a required
  permission that was never created yields 403, not an uncaught 500 —
  discovered while writing T006, documented in research.md R7 (added
  in-flight; not part of the original plan)

**Checkpoint**: `Role`/`Permission` fixtures creatable via factories; the
mislabeled-exception defect is fixed.

---

## Phase 3: User Story 1 - Trust that access control blocks unauthorized requests (P1) 🎯 MVP

**Independent Test**: `vendor/bin/phpunit infrastructure/Http/Tests/AclEnforcementTest.php`

- [X] T006 [US1] Create `infrastructure/Http/Tests/AclEnforcementTest.php`
  (extends `Infrastructure\Testing\TestCase`, `RefreshDatabase`,
  `SetsUpPassportOAuthClient`): using `GET /api/roles` (permission
  `roles.getAll`, per contracts/acl-and-rbac-endpoints.md) as the
  representative endpoint, assert: no token → 401 (US1-1); a logged-in user
  with no matching role/permission → 403 and no data leaked in the response
  (US1-2); a user whose role grants `roles.getAll` → 200 (US1-3); a user
  whose role grants some but not all permissions required by a
  multi-permission action (use `rolesPermissions.addPermissions` — a single
  action, so simulate "partial" by granting an unrelated permission only) →
  still 403 (US1-4)

**Checkpoint**: Core Acl mechanism proven correct and regression-tested.

---

## Phase 4: User Story 2 - Trust that Role and Permission management works (P2)

**Independent Test**: `vendor/bin/phpunit api/Roles/Tests/RoleManagementTest.php api/Permissions/Tests/PermissionManagementTest.php`

- [X] T007 [P] [US2] Create `api/Roles/Tests/RoleManagementTest.php`: an
  authorized caller (granted the relevant `roles.*`/`rolesPermissions.*`
  permissions) can create/list/get/update/delete a `Role` (US2-1, US2-2);
  get/update/delete on an unknown role id → 404 (US2-3); attaching an
  unknown permission id via `POST /api/roles/{id}/permissions` → 404
  reporting **permission** not found, proving the T005 fix (US2-4)
- [X] T008 [P] [US2] Create `api/Permissions/Tests/PermissionManagementTest.php`:
  same CRUD lifecycle for `Permission` (US2-1, US2-2, US2-3)

**Checkpoint**: Both catalogs' CRUD is proven correct; FR-006 regression
test passes.

---

## Phase 5: User Story 3 - Trust that granting/revoking access changes what a user can do (P3)

**Independent Test**: `vendor/bin/phpunit api/Users/Tests/RoleAssignmentTest.php`

- [X] T009 [US3] Create `api/Users/Tests/RoleAssignmentTest.php`: create a
  `Permission`, a `Role` granting it, and a `User` with no roles; assert the
  user is denied the gated endpoint; assign the role via
  `POST /api/users/{id}/roles`; assert access is now granted (US3-1); revoke
  via `DELETE /api/users/{id}/roles`; assert access is denied again (US3-2);
  separately, assign two roles then use `PATCH /api/users/{id}/roles`
  (`setRoles`) to replace with a set excluding one of them; assert access
  granted only by the dropped role is gone (US3-3)

**Checkpoint**: End-to-end RBAC chain proven correct.

---

## Phase 6: Polish & Cross-Cutting Concerns

- [X] T010 Run the full suite (`vendor/bin/phpunit`) twice consecutively;
  confirm identical results and total runtime stays under 2 minutes (SC-004)
- [X] T011 Cross-check every acceptance scenario in
  `specs/003-roles-permissions-acl-tests/spec.md` against T006-T009,
  confirming SC-001
- [X] T012 Confirm (no code change expected) that all tests from
  `001-multitenancy-auth-tests` and `002-ecosystem-resolution-validation`
  still pass unmodified — closes SC-003

---

## Dependencies & Execution Order

- Foundational (T001-T005) blocks all user stories
- T001 blocks T003; T002 blocks T004; T005 is independent of T001-T004
- US1 (T006), US2 (T007-T008), US3 (T009) are independent of each other once
  Foundational is done — different files
- Polish (T010-T012) depends on all three stories being complete

### Parallel Opportunities

- T001+T002 in parallel; T003+T004 in parallel (once their respective model
  update lands); T005 in parallel with all of the above (different file)
- T007+T008 in parallel (different files)
- Once Foundational is done, T006 (US1), T007+T008 (US2), T009 (US3) can all
  proceed in parallel — four independent files

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Foundational (T001-T005) — includes the real bug fix, independent of any
   test being written yet
2. User Story 1 (T006) — the core enforcement mechanism, proven
3. **STOP and VALIDATE** — already a meaningful, shippable increment

### Incremental Delivery

Foundational → US1 → US2 → US3 → Polish, each independently mergeable per
their Independent Test commands above.

---

## Notes

- Every test task cites its spec.md Acceptance Scenario(s) for traceability
- T005 (the real fix) lands in Foundational so US2's T007 can assert the
  corrected behavior directly, without a separate "before/after" test
- Commit after each phase checkpoint
