# Research: Automated Tests for Roles, Permissions, and ACL

## R1. Exact permission names derived per endpoint

- **Decision**: Verified by actually executing
  `Infrastructure\Http\Middleware\Acl::getPermissionName()`'s algorithm
  against every real registered route (via a one-off script booting the app
  and iterating `Router::getRoutes()`), not by reading the algorithm and
  guessing. Results (method, uri → permission):
  - `GET /api/roles` → `roles.getAll`
  - `GET /api/roles/{id}` → `roles.getById`
  - `POST /api/roles` → `roles.create`
  - `PATCH /api/roles/{id}` → `roles.update`
  - `DELETE /api/roles/{id}` → `roles.delete`
  - `POST /api/roles/{id}/permissions` → `rolesPermissions.addPermissions`
  - `DELETE /api/roles/{id}/permissions` → `rolesPermissions.removePermissions`
  - `GET /api/permissions` → `permissions.getAll`
  - `GET /api/permissions/{id}` → `permissions.getById`
  - `POST /api/permissions` → `permissions.create`
  - `PATCH /api/permissions/{id}` → `permissions.update`
  - `DELETE /api/permissions/{id}` → `permissions.delete`
  - `POST /api/users/{id}/roles` → `usersRoles.addRoles`
  - `PATCH /api/users/{id}/roles` → `usersRoles.setRoles`
  - `DELETE /api/users/{id}/roles` → `usersRoles.removeRoles`
- **Rationale**: `getPermissionName()` is private and derives its result from
  `\Route::current()->uri` and the controller action string via string
  manipulation (strip the `api` prefix, strip route params, camelCase the
  remaining segments, append `.` + method name, lowercase the first
  character). Getting this wrong in a test would make the test assert
  against a permission name that never actually gates anything, silently
  testing nothing. Confirmed empirically instead of by inspection alone.

## R2. Middleware chain confirms Acl always runs after auth, before controller

- **Decision**: No change needed; documented as ground truth for test design.
- **Rationale**: `infrastructure/Http/Kernel.php`'s `api-protected` and
  `api-owner` groups are both `['api-base', 'auth', 'acl']` — identical.
  `GET/PATCH /api/users/{id}` (nominally "owner" routes) go through the exact
  same Acl permission-derivation and role/permission check as
  "protected" routes; there is no special-cased "owner can always access
  their own record" bypass in the current code. This feature's tests treat
  `api-owner` and `api-protected` identically — verified, not assumed.

## R3. The `RoleService::checkValidityOfPermissions()` defect

- **Decision**: Fix it as part of this feature (FR-006), changing the thrown
  exception from `Api\Roles\Exceptions\RoleNotFoundException` to the
  already-existing `Api\Permissions\Exceptions\PermissionNotFoundException`.
- **Rationale**: Read `api/Roles/Services/RoleService.php`:
  ```php
  private function checkValidityOfPermissions(array $permissionIds = [])
  {
      $permissions = $this->permissionRepository->getWhereIn('id', $permissionIds);
      if (count($permissionIds) !== $permissions->count()) {
          $missing = array_diff($permissionIds, $permissions->pluck('id')->toArray());
          throw new RoleNotFoundException($missing[0]);
      }
      return $permissions;
  }
  ```
  `RoleNotFoundException`'s constructor takes zero parameters (confirmed by
  reading `api/Roles/Exceptions/RoleNotFoundException.php`), so
  `$missing[0]` is silently discarded by PHP (extra call-site arguments to a
  method that doesn't declare them are not an error) — the caller gets a 404
  with the message "The role was not found," when the actual problem is an
  unknown *permission* id. The correct sibling exception,
  `PermissionNotFoundException`, already exists and is already used
  correctly by `PermissionService`. For comparison,
  `Api\Users\Services\UserService::checkValidityOfRoles()` gets this right
  today (throws `Api\Users\Exceptions\InvalidRoleException` for an unknown
  role id) — this feature brings `RoleService` in line with that
  already-correct sibling pattern.
- **Alternatives considered**: Leave it and just document it — rejected;
  User Story 2 / FR-006 explicitly need to assert the correct, honest error,
  and Constitution Principle VI's precedent (features 001/002 both fixed the
  concrete defect their tests exposed rather than working around it).

## R4. Factory design for `Role` and `Permission`

- **Decision**: `database/factories/RoleFactory.php` and
  `database/factories/PermissionFactory.php`, following the exact pattern of
  `EcosystemFactory`/`UserFactory` from `001-multitenancy-auth-tests`
  (`protected $model`, `HasFactory` + `newFactory()` added to
  `Api\Roles\Models\Role` / `Api\Permissions\Models\Permission`). Both
  default `guard_name` to `'api'`, matching `Infrastructure\Auth\User`'s
  `$guard_name = 'api'` and what `Acl::handle()`'s
  `Spatie\Permission\Models\Role::findByName($roleName)` resolves against
  (spatie resolves by name **and** the currently configured default guard
  when none is given explicitly to `findByName`).
- **Rationale**: Unique `(name, guard_name)` constraint on both tables
  (confirmed in `2025_09_01_143953_create_permission_tables.php`) means
  factory-generated names must be unique per test run — use
  `$this->faker->unique()->word() . '-' . $this->faker->unique()->randomNumber(5)`,
  the same safe-Faker-method choice validated in `001`'s research.md R2
  (avoiding `fzaninotto/faker`'s broken `slug()`/`sentence()` on PHP 8.4).

## R5. Cache invalidation for role/permission changes within a test

- **Decision**: Reuse the pattern already established in
  `api/Users/Tests/TokenLifecycleTest.php`'s `grantLogoutPermission()`:
  call `app(Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions()`
  immediately before/after any role↔permission or user↔role mutation that a
  subsequent HTTP call in the same test depends on.
- **Rationale**: `spatie/laravel-permission` caches its role/permission maps
  process-wide; within a single test method (single PHP process, single app
  instance across multiple simulated HTTP calls — same caveat documented in
  `001`'s `TokenLifecycleTest`), a stale cache would make a just-granted
  permission appear not to exist yet, producing a false 403.
- **Alternatives considered**: Disable the permission cache entirely via
  config for tests — rejected; it would test a code path (uncached) that
  never runs in production, weakening confidence versus explicitly
  invalidating at the same points a real request-response cycle would
  (`PermissionController`/`RoleController`'s create/update/delete actions
  already call `app()['cache']->forget('spatie.permission.cache')`
  themselves in production code — tests reproduce the same invalidation
  point for mutations the controllers don't already cover, i.e. role↔user
  and role↔permission assignment, which don't call it today).

## R6. Auth-guard staleness across multiple requests in one test

- **Decision**: Every authenticated HTTP call in `RoleAssignmentTest.php`
  goes through one `requestAs(string $token, ...)` helper that calls
  `$this->app['auth']->forgetGuards()` *before every single call*, not just
  before the last one.
- **Rationale**: Identical root cause already diagnosed and fixed in `001`
  (`Laravel\Passport\Guards\TokenGuard` caches the resolved user for the
  guard instance's lifetime, spanning every simulated request in a single
  test method) — but this feature surfaced a sharper version of it: the
  cached guard is keyed by **guard name** ("api"), not by which token was
  presented. A test that calls guard-cached endpoint A with the *target*
  user's token, then endpoint B with the *admin* user's token, then endpoint
  A again with the target's token, must forget the guard **between each
  call**, not only before the final one — otherwise the second call
  (nominally "as admin") silently keeps resolving as whichever user was
  cached from the first call, regardless of the token actually sent. This
  was caught empirically: three of `RoleAssignmentTest`'s four tests failed
  until every call was routed through the same forget-first helper, even
  though `TokenLifecycleTest`'s narrower "forget once at the end" pattern
  was sufficient there (it only ever alternates within a single user's own
  token, never switches between two different users mid-test).

## R7. A second real defect found while writing User Story 1's tests: `Acl` 500s instead of 403 when the required permission was never created

- **Decision**: Wrap `$role->hasPermissionTo($permissionName)` in
  `infrastructure/Http/Middleware/Acl.php`'s enforcement loop in a
  `try`/`catch (Spatie\Permission\Exceptions\PermissionDoesNotExist)`,
  treating that case the same as "this role doesn't have the permission"
  (`false`), not fixed at planning time — discovered empirically while
  writing `test_authenticated_user_with_an_unrelated_permission_is_forbidden`.
- **Rationale**: `spatie/laravel-permission`'s `Role::hasPermissionTo()`
  throws `PermissionDoesNotExist` (extends `InvalidArgumentException`, not
  an `HttpException`) when the *permission being checked* has never been
  created in the `permissions` table — regardless of whether the requesting
  user's role has anything to do with it. Since `Acl::handle()` always
  calls `hasPermissionTo()` for the permission the *endpoint* requires
  (auto-derived, not user input), any endpoint whose required permission
  hasn't yet been seeded/created via `POST /api/permissions` would 500 for
  every authenticated caller — including ones who should cleanly get 403 —
  instead of the correct, safe-by-default 403. Confirmed by reproducing it:
  the test failed with an uncaught `PermissionDoesNotExist` before this fix.
- **Alternatives considered**: Pre-check permission existence via
  `Permission::where('name', ...)->exists()` before calling
  `hasPermissionTo()` — rejected as an extra, redundant query; catching the
  specific exception spatie already throws for exactly this case is more
  direct and minimal.
