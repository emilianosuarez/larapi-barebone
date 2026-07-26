# Feature Specification: Automated Tests for Roles, Permissions, and ACL

**Feature Branch**: `003-roles-permissions-acl-tests`

**Created**: 2026-07-26

**Status**: Draft

**Input**: User description: "Add automated test coverage for the skeleton's Roles/Permissions/ACL surface — the largest area of the codebase (per commit history: 'Permissions and Roles added') with zero automated tests today. Cover: (1) the Acl middleware's core enforcement (unauthenticated denied, authenticated-without-permission denied, authenticated-with-permission allowed), (2) the Roles and Permissions CRUD endpoints for an authorized caller, and (3) that granting/revoking a role's permissions and a user's roles actually changes what that user can do."

## User Scenarios & Testing *(mandatory)*

<!--
  The "user" of this feature is, as with the prior two features, a
  maintainer of the Larapi Barebone skeleton (and, by extension, any project
  forked from it). The value delivered is confidence that the ACL/RBAC
  mechanism — which every protected endpoint in this skeleton depends on —
  actually enforces what it claims to.
-->

### User Story 1 - Trust that access control actually blocks unauthorized requests (Priority: P1)

A maintainer changes anything touching authentication or authorization
(middleware order, the permission-name derivation logic, a role/permission
seed) and wants automated confirmation that protected endpoints still: reject
requests with no valid session, reject requests from an authenticated user
who lacks the specific permission the endpoint requires, and allow requests
from a user who has it.

**Why this priority**: This is the single mechanism every protected endpoint
in the entire API depends on (`Infrastructure\Http\Middleware\Acl`, running
after authentication on every `api-protected`/`api-owner` route). A silent
regression here would be a security incident affecting the whole API, not
one feature.

**Independent Test**: Can be fully tested by calling one representative
protected endpoint three ways — no token, a token for a user with no
matching permission, and a token for a user with the matching permission —
and checking the three different outcomes, independent of any specific
resource's CRUD logic.

**Acceptance Scenarios**:

1. **Given** no access token, **When** a protected endpoint is called,
   **Then** the response is `401 Unauthorized`.
2. **Given** a valid access token for an active user who has no role granting
   the permission that endpoint requires, **When** the endpoint is called,
   **Then** the response is `403 Forbidden` and the requested action does not
   happen.
3. **Given** a valid access token for an active user whose role grants
   exactly the permission that endpoint requires, **When** the endpoint is
   called, **Then** the request proceeds and succeeds.
4. **Given** a user with a role that grants some, but not all, of the
   permissions a multi-permission action requires, **When** that action is
   attempted, **Then** it is still denied (`403`) — partial permission is not
   sufficient.

---

### User Story 2 - Trust that Role and Permission management works (Priority: P2)

A maintainer changes Role or Permission CRUD logic (create, list, fetch,
update, delete) and wants automated confirmation that an authorized caller
can manage the catalog correctly, and that referencing a nonexistent role or
permission is reported accurately (not, for example, a role-related error
when the actual problem is an unknown permission).

**Why this priority**: Lower risk than User Story 1 (a CRUD bug here is
inconvenient, not a security hole), but this is the second-largest
untested surface and the prerequisite for User Story 3's assignment flows to
mean anything.

**Independent Test**: Can be fully tested by exercising `Role`/`Permission`
create → get → update → delete as an authorized caller, independent of any
specific user-assignment flow.

**Acceptance Scenarios**:

1. **Given** an authorized caller, **When** they create a Role (or
   Permission) with a valid name, **Then** it is persisted and returned.
2. **Given** an authorized caller, **When** they fetch, update, or delete a
   Role (or Permission) that exists, **Then** the operation succeeds and the
   change is reflected on a subsequent fetch (or the record is gone, for
   delete).
3. **Given** an authorized caller, **When** they fetch, update, or delete a
   Role (or Permission) id that does not exist, **Then** the response is
   `404 Not Found`.
4. **Given** an authorized caller managing a Role's permissions, **When**
   they attempt to attach a Permission id that does not exist, **Then** the
   response correctly reports the *permission* as not found (not a
   role-not-found error, which is today's actual, incorrect behavior).

---

### User Story 3 - Trust that granting/revoking access actually changes what a user can do (Priority: P3)

A maintainer wants confidence that the whole chain — a Permission attached to
a Role, a Role assigned to a User — actually governs that User's real access
to a protected endpoint, and that revoking either link removes that access
again.

**Why this priority**: This is the point of the whole RBAC system, but it
composes User Stories 1 and 2 rather than testing new low-level mechanics,
so it's the last piece to lock in.

**Independent Test**: Can be fully tested end-to-end: create a Role and a
Permission, attach the Permission to the Role, assign the Role to a User,
confirm that User can now call the endpoint that Permission gates; then
revoke and confirm access is denied again.

**Acceptance Scenarios**:

1. **Given** a User with no roles, **When** a Role granting permission `X` is
   assigned to them, **Then** they can immediately call the endpoint gated by
   permission `X`.
2. **Given** a User who currently has access via an assigned Role, **When**
   that Role is removed from the User (or the Permission is revoked from the
   Role), **Then** the User can no longer call the gated endpoint.
3. **Given** a User whose roles are replaced wholesale (set, not
   add/remove), **When** the replacement no longer includes a previously
   granted Role, **Then** access granted only by that Role is gone.

---

### Edge Cases

- What happens when a role name that already exists is created again? Follows
  the pre-existing unique-name constraint on `(name, guard_name)`; this
  feature tests that the resulting error is reported cleanly, not as a
  server error.
- What happens when a request tries to attach a permission id that belongs to
  a different guard than the role's? Out of scope — this skeleton uses a
  single guard (`api`) throughout; multi-guard behavior is not exercised.
- What happens when the same permission is attached to a role twice, or
  removed when it was never attached? Must not error; the end state (has it
  or doesn't) is what's asserted.
- What happens to a Role or Permission created under one Ecosystem when
  accessed from a request scoped to a different Ecosystem? Roles and
  Permissions are not Ecosystem-scoped in the current skeleton (spatie's
  "teams" feature is disabled — confirmed in `config/permission.php`); this
  feature tests and documents that existing behavior as-is, it does not
  change it. Scoping the RBAC catalog per Ecosystem would be a separate,
  larger feature.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: The test suite MUST verify that a protected endpoint rejects a
  request with no access token (`401`).
- **FR-002**: The test suite MUST verify that a protected endpoint rejects a
  request from an authenticated user who lacks the specific permission that
  endpoint requires (`403`), and that the underlying action does not occur.
- **FR-003**: The test suite MUST verify that a protected endpoint allows a
  request from an authenticated user who holds the exact permission it
  requires.
- **FR-004**: The test suite MUST verify Role CRUD (create, list, get,
  update, delete) for an authorized caller, including `404` for an unknown
  Role id.
- **FR-005**: The test suite MUST verify Permission CRUD (create, list, get,
  update, delete) for an authorized caller, including `404` for an unknown
  Permission id.
- **FR-006**: Attaching a nonexistent Permission id to a Role MUST report the
  failure as a permission-not-found condition, not a role-not-found
  condition; the underlying defect causing the current mislabeled error MUST
  be fixed as part of this feature (minimal fix, consistent with how the
  prior two features closed real defects found while writing their tests).
- **FR-007**: The test suite MUST verify that assigning a Role (that grants
  permission `X`) to a User grants that User access to an endpoint gated by
  permission `X`, and that removing the Role (or revoking `X` from the Role)
  removes that access.
- **FR-008**: The test suite MUST verify that replacing a User's roles
  wholesale (not just adding) correctly drops access granted only by a Role
  no longer present after the replacement.
- **FR-009**: None of the above tests may depend on manually seeded
  production data — all Roles, Permissions, and Users needed are created by
  the test itself via factories.

### Key Entities

- **Role**: A named collection of Permissions (`spatie/laravel-permission`),
  assignable to Users. Not Ecosystem-scoped in the current skeleton.
- **Permission**: A named, atomic grant (e.g. `roles.getAll`), attachable to
  Roles. Not Ecosystem-scoped in the current skeleton.
- **User**: Already covered by the multitenancy/auth feature; this feature
  adds coverage for its Role assignments specifically.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: 100% of the acceptance scenarios listed under User Stories 1-3
  are covered by an automated, passing test.
- **SC-002**: A maintainer can determine, within one test-suite run, whether
  a code change broke access control (either direction — over-permissive or
  over-restrictive) — no manual/exploratory testing needed.
- **SC-003**: Existing automated coverage from the prior two features
  continues to pass unmodified, confirming no regression.
- **SC-004**: The full test suite (existing plus this feature's additions)
  completes in under 2 minutes on a typical development machine.

## Assumptions

- Tests use the same PHPUnit/factory/in-memory-SQLite infrastructure
  established by `001-multitenancy-auth-tests`, extended with new `Role` and
  `Permission` factories following the same pattern as the existing
  `Ecosystem`/`User` factories.
- "Authorized caller" means a User whose Role grants exactly the permission
  name the target endpoint derives (per `Infrastructure\Http\Middleware\Acl`'s
  existing, unmodified derivation logic: `<uri-segments-camelCased>.<controller-method>`,
  e.g. `roles.getAll`, `rolesPermissions.addPermissions`,
  `usersRoles.addRoles`) — this feature tests against that existing
  derivation, it does not change it.
- Roles/Permissions being global rather than Ecosystem-scoped (per the Edge
  Cases section) is treated as existing, intentional-until-proven-otherwise
  behavior to test and document, not a defect to fix in this feature.
- FR-006's fix is scoped to exactly the one mislabeled exception; no broader
  refactor of `RoleService`/`PermissionService` is in scope.
