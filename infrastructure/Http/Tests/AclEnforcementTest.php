<?php

namespace Infrastructure\Http\Tests;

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
 * Covers spec.md (003) User Story 1: Infrastructure\Http\Middleware\Acl's
 * core enforcement, using GET /api/roles (permission "roles.getAll", per
 * research.md R1 — verified by executing the real derivation logic) as the
 * representative protected endpoint. See
 * specs/003-roles-permissions-acl-tests/contracts/acl-and-rbac-endpoints.md.
 */
class AclEnforcementTest extends TestCase
{
    use RefreshDatabase;
    use SetsUpPassportOAuthClient;

    private Ecosystem $ecosystem;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPassportOAuthClient();
        $this->ecosystem = Ecosystem::factory()->create();
    }

    protected function tearDown(): void
    {
        RequestContext::clear();
        parent::tearDown();
    }

    private function loginAndGetAccessToken(User $user): string
    {
        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => UserFactory::DEFAULT_PASSWORD,
        ], [
            'x-testapp-ecosystem-id' => (string) $this->ecosystem->id,
        ]);

        $response->assertOk();

        return $response->json('access_token');
    }

    private function createUserWithPermission(?string $permissionName): User
    {
        RequestContext::setEcosystemId($this->ecosystem->id);
        $user = User::factory()->create();
        RequestContext::clear();

        if ($permissionName !== null) {
            $permission = Permission::factory()->create(['name' => $permissionName]);
            $role = Role::factory()->create();
            $role->givePermissionTo($permission);
            $user->assignRole($role);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }

    private function callProtectedEndpoint(?string $accessToken): \Illuminate\Testing\TestResponse
    {
        $headers = ['x-testapp-ecosystem-id' => (string) $this->ecosystem->id];
        if ($accessToken !== null) {
            $headers['Authorization'] = "Bearer {$accessToken}";
        }

        return $this->getJson('/api/roles', $headers);
    }

    /**
     * Acceptance Scenario US1-1: no access token at all.
     */
    public function test_request_without_a_token_is_unauthorized(): void
    {
        $response = $this->callProtectedEndpoint(null);

        $response->assertStatus(401);
    }

    /**
     * Acceptance Scenario US1-2: authenticated, but the user's role grants
     * no permission at all.
     */
    public function test_authenticated_user_with_no_permission_is_forbidden(): void
    {
        $user = $this->createUserWithPermission(null);
        $token = $this->loginAndGetAccessToken($user);

        $response = $this->callProtectedEndpoint($token);

        $response->assertStatus(403);
    }

    /**
     * Acceptance Scenario US1-4 (adapted — no endpoint in this codebase
     * currently requires more than one permission, so "partial" is tested
     * as "holds an unrelated permission, not the required one"): having *a*
     * permission is not the same as having *the* required permission.
     */
    public function test_authenticated_user_with_an_unrelated_permission_is_forbidden(): void
    {
        $user = $this->createUserWithPermission('some.unrelated.permission');
        $token = $this->loginAndGetAccessToken($user);

        $response = $this->callProtectedEndpoint($token);

        $response->assertStatus(403);
    }

    /**
     * Acceptance Scenario US1-3: the user's role grants exactly the
     * required permission.
     */
    public function test_authenticated_user_with_the_required_permission_is_allowed(): void
    {
        $user = $this->createUserWithPermission('roles.getAll');
        $token = $this->loginAndGetAccessToken($user);

        $response = $this->callProtectedEndpoint($token);

        $response->assertOk();
    }
}
