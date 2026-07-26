<?php

namespace Api\Users\Tests;

use Api\Ecosystems\Models\Ecosystem;
use Api\Permissions\Models\Permission;
use Api\Roles\Models\Role;
use Api\Users\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Infrastructure\Context\RequestContext;
use Infrastructure\Testing\Concerns\SetsUpPassportOAuthClient;
use Infrastructure\Testing\TestCase;
use Spatie\Permission\PermissionRegistrar;

/**
 * Covers spec.md (003) User Story 3: assigning/revoking a Role (that grants
 * a Permission) via POST/PATCH/DELETE /api/users/{id}/roles actually
 * changes what that User can do. See
 * specs/003-roles-permissions-acl-tests/contracts/acl-and-rbac-endpoints.md
 * and research.md R1 for the exact permission names
 * ("usersRoles.addRoles" etc.) this feature verified by execution.
 */
class RoleAssignmentTest extends TestCase
{
    use RefreshDatabase;
    use SetsUpPassportOAuthClient;

    private Ecosystem $ecosystem;
    /** The caller authorized to manage user<->role assignments. */
    private string $adminToken;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPassportOAuthClient();
        $this->ecosystem = Ecosystem::factory()->create();
        $this->adminToken = $this->createUserWithPermissions([
            'usersRoles.addRoles',
            'usersRoles.setRoles',
            'usersRoles.removeRoles',
        ])['token'];
    }

    protected function tearDown(): void
    {
        RequestContext::clear();
        parent::tearDown();
    }

    private function createUserWithPermissions(array $permissionNames): array
    {
        RequestContext::setEcosystemId($this->ecosystem->id);
        $user = User::factory()->create();
        RequestContext::clear();

        if ($permissionNames) {
            $role = Role::factory()->create();
            foreach ($permissionNames as $permissionName) {
                $permission = Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'api']);
                $role->givePermissionTo($permission);
            }
            $user->assignRole($role);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $login = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => UserFactory::DEFAULT_PASSWORD,
        ], [
            'x-testapp-ecosystem-id' => (string) $this->ecosystem->id,
        ]);
        $login->assertOk();

        return ['user' => $user, 'token' => $login->json('access_token')];
    }

    /**
     * Every authenticated call in this test goes through this helper, which
     * always forgets auth guards first. Laravel\Passport\Guards\TokenGuard
     * caches the resolved user for the guard instance's lifetime, which
     * spans every simulated request within one test method (same root
     * cause documented in api/Users/Tests/TokenLifecycleTest.php) — without
     * this, switching between two different tokens (e.g. target then admin)
     * within a single test would silently keep resolving the *first*
     * token's user for every subsequent call, regardless of which token is
     * actually sent.
     */
    private function requestAs(string $token, string $method, string $url, array $data = []): TestResponse
    {
        $this->app['auth']->forgetGuards();

        $headers = [
            'Authorization' => "Bearer {$token}",
            'x-testapp-ecosystem-id' => (string) $this->ecosystem->id,
        ];

        return $this->json($method, $url, $data, $headers);
    }

    private function callGatedEndpoint(string $token): TestResponse
    {
        return $this->requestAs($token, 'GET', '/api/roles');
    }

    /**
     * Acceptance Scenario US3-1: assigning a role that grants "roles.getAll"
     * grants access to the endpoint that permission gates.
     */
    public function test_assigning_a_role_grants_access_to_the_endpoint_it_gates(): void
    {
        $target = $this->createUserWithPermissions([]);
        $this->callGatedEndpoint($target['token'])->assertStatus(403);

        $gatingPermission = Permission::firstOrCreate(['name' => 'roles.getAll', 'guard_name' => 'api']);
        $grantingRole = Role::factory()->create();
        $grantingRole->givePermissionTo($gatingPermission);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $addResponse = $this->requestAs(
            $this->adminToken,
            'POST',
            "/api/users/{$target['user']->id}/roles",
            [$grantingRole->id]
        );
        $addResponse->assertOk();

        $this->callGatedEndpoint($target['token'])->assertOk();
    }

    /**
     * Acceptance Scenario US3-2: removing the role revokes access again.
     */
    public function test_removing_a_role_revokes_access_to_the_endpoint_it_gated(): void
    {
        $gatingPermission = Permission::firstOrCreate(['name' => 'roles.getAll', 'guard_name' => 'api']);
        $grantingRole = Role::factory()->create();
        $grantingRole->givePermissionTo($gatingPermission);

        $target = $this->createUserWithPermissions([]);
        $target['user']->assignRole($grantingRole);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->callGatedEndpoint($target['token'])->assertOk();

        $removeResponse = $this->requestAs(
            $this->adminToken,
            'DELETE',
            "/api/users/{$target['user']->id}/roles",
            [$grantingRole->id]
        );
        $removeResponse->assertOk();

        $this->callGatedEndpoint($target['token'])->assertStatus(403);
    }

    /**
     * Acceptance Scenario US3-2 (alternate path): revoking the permission
     * from the role also revokes access, without touching the user<->role
     * link itself.
     */
    public function test_revoking_the_permission_from_the_role_revokes_access(): void
    {
        $gatingPermission = Permission::firstOrCreate(['name' => 'roles.getAll', 'guard_name' => 'api']);
        $grantingRole = Role::factory()->create();
        $grantingRole->givePermissionTo($gatingPermission);

        $target = $this->createUserWithPermissions([]);
        $target['user']->assignRole($grantingRole);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->callGatedEndpoint($target['token'])->assertOk();

        $grantingRole->revokePermissionTo($gatingPermission);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->callGatedEndpoint($target['token'])->assertStatus(403);
    }

    /**
     * Acceptance Scenario US3-3: wholesale role replacement (setRoles) drops
     * access granted only by a role no longer included.
     */
    public function test_replacing_roles_wholesale_drops_access_from_the_dropped_role(): void
    {
        $gatingPermission = Permission::firstOrCreate(['name' => 'roles.getAll', 'guard_name' => 'api']);
        $grantingRole = Role::factory()->create();
        $grantingRole->givePermissionTo($gatingPermission);

        $keptPermission = Permission::firstOrCreate(['name' => 'permissions.getAll', 'guard_name' => 'api']);
        $keptRole = Role::factory()->create();
        $keptRole->givePermissionTo($keptPermission);

        $target = $this->createUserWithPermissions([]);
        $target['user']->assignRole($grantingRole);
        $target['user']->assignRole($keptRole);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->callGatedEndpoint($target['token'])->assertOk();

        // Replace with only $keptRole — $grantingRole is dropped.
        $setResponse = $this->requestAs(
            $this->adminToken,
            'PATCH',
            "/api/users/{$target['user']->id}/roles",
            [$keptRole->id]
        );
        $setResponse->assertOk();

        $this->callGatedEndpoint($target['token'])->assertStatus(403);

        // The kept role's own permission is still honored.
        $this->requestAs($target['token'], 'GET', '/api/permissions')->assertOk();
    }
}
