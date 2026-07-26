<?php

namespace Api\Permissions\Tests;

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
 * Covers spec.md (003) User Story 2, Permission half: full CRUD lifecycle
 * for an authorized caller and 404 on unknown ids. See
 * specs/003-roles-permissions-acl-tests/contracts/acl-and-rbac-endpoints.md.
 */
class PermissionManagementTest extends TestCase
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
            'permissions.getAll',
            'permissions.getById',
            'permissions.create',
            'permissions.update',
            'permissions.delete',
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
    public function test_authorized_caller_can_manage_the_full_permission_lifecycle(): void
    {
        $create = $this->postJson('/api/permissions', [
            'name' => 'permission-lifecycle',
            'guard_name' => 'api',
        ], $this->authHeaders());
        $create->assertCreated();
        $permissionId = $create->json('id');
        $this->assertNotNull($permissionId);

        $list = $this->getJson('/api/permissions', $this->authHeaders());
        $list->assertOk();

        $get = $this->getJson("/api/permissions/{$permissionId}", $this->authHeaders());
        $get->assertOk();
        $get->assertJsonPath('name', 'permission-lifecycle');

        $update = $this->patchJson("/api/permissions/{$permissionId}", ['name' => 'permission-lifecycle-renamed'], $this->authHeaders());
        $update->assertOk();

        $getAfterUpdate = $this->getJson("/api/permissions/{$permissionId}", $this->authHeaders());
        $getAfterUpdate->assertJsonPath('name', 'permission-lifecycle-renamed');

        $delete = $this->deleteJson("/api/permissions/{$permissionId}", [], $this->authHeaders());
        $delete->assertOk();

        $this->assertDatabaseMissing('permissions', ['id' => $permissionId]);
    }

    /**
     * Acceptance Scenario US2-3: unknown permission id.
     */
    public function test_get_update_delete_on_unknown_permission_is_not_found(): void
    {
        $this->getJson('/api/permissions/999999', $this->authHeaders())->assertNotFound();
        $this->patchJson('/api/permissions/999999', ['name' => 'irrelevant'], $this->authHeaders())->assertNotFound();
        $this->deleteJson('/api/permissions/999999', [], $this->authHeaders())->assertNotFound();
    }
}
