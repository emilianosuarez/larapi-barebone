<?php

namespace Api\Roles\Tests;

use Api\Ecosystems\Models\Ecosystem;
use Api\Permissions\Models\Permission;
use Api\Roles\Models\Role;
use Api\Users\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Infrastructure\Context\RequestContext;
use Infrastructure\Testing\Concerns\SetsUpPassportOAuthClient;
use Infrastructure\Testing\TestCase;
use Spatie\Permission\PermissionRegistrar;

/**
 * Covers spec.md (003) User Story 2, Role half: full CRUD lifecycle for an
 * authorized caller, 404 on unknown ids, and the FR-006 regression (an
 * unknown permission id attached to a role must report "permission not
 * found," not "role not found"). See
 * specs/003-roles-permissions-acl-tests/contracts/acl-and-rbac-endpoints.md.
 */
class RoleManagementTest extends TestCase
{
    use RefreshDatabase;
    use SetsUpPassportOAuthClient;

    private Ecosystem $ecosystem;
    private string $accessToken;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPassportOAuthClient();
        $this->ecosystem = Ecosystem::factory()->create();
        $this->accessToken = $this->createAuthorizedCallerToken([
            'roles.getAll',
            'roles.getById',
            'roles.create',
            'roles.update',
            'roles.delete',
            'rolesPermissions.addPermissions',
            'rolesPermissions.removePermissions',
        ]);
    }

    protected function tearDown(): void
    {
        RequestContext::clear();
        parent::tearDown();
    }

    private function createAuthorizedCallerToken(array $permissionNames): string
    {
        RequestContext::setEcosystemId($this->ecosystem->id);
        $user = User::factory()->create();
        RequestContext::clear();

        $role = Role::factory()->create();
        foreach ($permissionNames as $permissionName) {
            $permission = Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'api']);
            $role->givePermissionTo($permission);
        }
        $user->assignRole($role);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $login = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => UserFactory::DEFAULT_PASSWORD,
        ], [
            'x-testapp-ecosystem-id' => (string) $this->ecosystem->id,
        ]);
        $login->assertOk();

        return $login->json('access_token');
    }

    private function authHeaders(): array
    {
        return [
            'Authorization' => "Bearer {$this->accessToken}",
            'x-testapp-ecosystem-id' => (string) $this->ecosystem->id,
        ];
    }

    /**
     * Acceptance Scenarios US2-1, US2-2: create, list, get, update, delete.
     */
    public function test_authorized_caller_can_manage_the_full_role_lifecycle(): void
    {
        $create = $this->postJson('/api/roles', ['name' => 'role-lifecycle'], $this->authHeaders());
        $create->assertCreated();
        $roleId = $create->json('id');
        $this->assertNotNull($roleId);

        $list = $this->getJson('/api/roles', $this->authHeaders());
        $list->assertOk();

        $get = $this->getJson("/api/roles/{$roleId}", $this->authHeaders());
        $get->assertOk();
        $get->assertJsonPath('name', 'role-lifecycle');

        $update = $this->patchJson("/api/roles/{$roleId}", ['name' => 'role-lifecycle-renamed'], $this->authHeaders());
        $update->assertOk();

        $getAfterUpdate = $this->getJson("/api/roles/{$roleId}", $this->authHeaders());
        $getAfterUpdate->assertJsonPath('name', 'role-lifecycle-renamed');

        $delete = $this->deleteJson("/api/roles/{$roleId}", [], $this->authHeaders());
        $delete->assertOk();

        $this->assertDatabaseMissing('roles', ['id' => $roleId]);
    }

    /**
     * Acceptance Scenario US2-3: unknown role id.
     */
    public function test_get_update_delete_on_unknown_role_is_not_found(): void
    {
        $this->getJson('/api/roles/999999', $this->authHeaders())->assertNotFound();
        $this->patchJson('/api/roles/999999', ['name' => 'irrelevant'], $this->authHeaders())->assertNotFound();
        $this->deleteJson('/api/roles/999999', [], $this->authHeaders())->assertNotFound();
    }

    /**
     * Acceptance Scenario US2-4 / FR-006: attaching an unknown permission id
     * must report the *permission* as not found.
     */
    public function test_attaching_an_unknown_permission_id_reports_permission_not_found(): void
    {
        $role = Role::factory()->create();

        $response = $this->postJson("/api/roles/{$role->id}/permissions", [999999], $this->authHeaders());

        $response->assertNotFound();
        $response->assertSee('permission', false);
    }

    /**
     * Supporting assertion for FR-006/US2-4: attaching a *valid* permission
     * id works normally (contrast case for the test above).
     */
    public function test_attaching_a_valid_permission_id_succeeds(): void
    {
        $role = Role::factory()->create();
        $permission = Permission::factory()->create();

        $response = $this->postJson("/api/roles/{$role->id}/permissions", [$permission->id], $this->authHeaders());

        $response->assertOk();
        $this->assertTrue($role->fresh()->hasPermissionTo($permission));
    }
}
