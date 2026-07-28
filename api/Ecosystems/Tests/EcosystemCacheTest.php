<?php

namespace Api\Ecosystems\Tests;

use Api\Ecosystems\Models\Ecosystem;
use Api\Permissions\Models\Permission;
use Api\Roles\Models\Role;
use Api\Users\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Infrastructure\Context\RequestContext;
use Infrastructure\Testing\Concerns\SetsUpPassportOAuthClient;
use Infrastructure\Testing\TestCase;
use Spatie\Permission\PermissionRegistrar;

/**
 * Covers spec.md (006) User Story 3: Ecosystem resolution is cached and
 * correctly invalidated on mutation. See
 * specs/006-ecosystem-caching/contracts/ecosystem-cache-behavior.md.
 *
 * POST /api/login is used as the resolution probe (same convention as
 * 002-ecosystem-resolution-validation's EcosystemResolutionTest) — it's a
 * public route that still passes through ecosystem resolution.
 */
class EcosystemCacheTest extends TestCase
{
    use RefreshDatabase;
    use SetsUpPassportOAuthClient;

    protected function setUp(): void
    {
        parent::setUp();
        // Every probe here goes through POST /api/login, which always needs
        // Passport's keys/OAuth client to process the request at all — even
        // one that will fail on bad credentials — not just the tests that
        // expect a successful login. Locally this was masked by
        // storage/oauth-*.key already existing from prior local runs; a
        // clean CI checkout caught it (see quickstart.md's "no .env, no
        // pre-generated keys" premise, same class of gap 005 exists to
        // catch).
        $this->setUpPassportOAuthClient();
    }

    protected function tearDown(): void
    {
        RequestContext::clear();
        parent::tearDown();
    }

    private function probeById(int $ecosystemId)
    {
        return $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'irrelevant',
        ], [
            'x-testapp-ecosystem-id' => (string) $ecosystemId,
        ]);
    }

    private function probeByName(string $name)
    {
        return $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'irrelevant',
        ], [
            'x-testapp-ecosystem-name' => $name,
        ]);
    }

    /** A resolvable probe returns 401 (ecosystem OK, credentials aren't); an unresolvable one returns 400/404. */
    private function assertResolved($response): void
    {
        $response->assertStatus(401);
    }

    private function assertUnresolved($response): void
    {
        $this->assertContains($response->getStatusCode(), [400, 404]);
    }

    private function createAuthorizedCallerToken(Ecosystem $ecosystem, array $permissionNames): string
    {
        RequestContext::setEcosystemId($ecosystem->id);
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
        ], ['x-testapp-ecosystem-id' => (string) $ecosystem->id]);
        $login->assertOk();

        return $login->json('access_token');
    }

    /**
     * Acceptance Scenario US3-1: a repeat resolution is served from cache,
     * not a fresh database query. Proven by deleting the row directly
     * (bypassing the service/events, so no invalidation fires) and
     * confirming resolution still succeeds — it can only be doing that via
     * the cache.
     */
    public function test_repeat_resolution_is_served_from_cache(): void
    {
        $ecosystem = Ecosystem::factory()->create(['name' => 'cache-hit-ecosystem']);

        $this->probeById($ecosystem->id)->assertStatus(401);
        $this->probeByName('cache-hit-ecosystem')->assertStatus(401);

        DB::table('ecosystems')->where('id', $ecosystem->id)->delete();

        $this->probeById($ecosystem->id)->assertStatus(401);
        $this->probeByName('cache-hit-ecosystem')->assertStatus(401);
    }

    /**
     * Acceptance Scenario US3-2: renaming invalidates both the old and new
     * name's cache entries, and the id's entry, immediately.
     */
    public function test_rename_invalidates_old_and_new_name_immediately(): void
    {
        $ecosystem = Ecosystem::factory()->create(['name' => 'before-rename']);
        $token = $this->createAuthorizedCallerToken($ecosystem, ['ecosystems.update']);

        // Warm the cache for the old name and the id.
        $this->assertResolved($this->probeByName('before-rename'));
        $this->assertResolved($this->probeById($ecosystem->id));

        $this->app['auth']->forgetGuards();
        $rename = $this->patchJson("/api/ecosystems/{$ecosystem->id}", [
            'name' => 'after-rename',
        ], [
            'Authorization' => "Bearer {$token}",
            'x-testapp-ecosystem-id' => (string) $ecosystem->id,
        ]);
        $rename->assertOk();

        $this->assertUnresolved($this->probeByName('before-rename'));
        $this->assertResolved($this->probeByName('after-rename'));
        $this->assertResolved($this->probeById($ecosystem->id));
    }

    /**
     * Acceptance Scenario US3-3: deleting invalidates the cache; the next
     * resolution behaves as "unknown ecosystem" per 002's contract, not a
     * stale hit returning deleted data.
     */
    public function test_delete_invalidates_cache_immediately(): void
    {
        $ecosystem = Ecosystem::factory()->create(['name' => 'to-be-deleted']);

        // The admin lives in a separate ecosystem — the target ecosystem
        // must have no Users in it, or deleting it violates the (correctly
        // uncascaded) users.ecosystem_id foreign key constraint.
        $adminEcosystem = Ecosystem::factory()->create();
        $token = $this->createAuthorizedCallerToken($adminEcosystem, ['ecosystems.delete']);

        // Warm the cache.
        $this->assertResolved($this->probeById($ecosystem->id));
        $this->assertResolved($this->probeByName('to-be-deleted'));

        $this->app['auth']->forgetGuards();
        $delete = $this->deleteJson("/api/ecosystems/{$ecosystem->id}", [], [
            'Authorization' => "Bearer {$token}",
            'x-testapp-ecosystem-id' => (string) $adminEcosystem->id,
        ]);
        $delete->assertOk();

        $this->assertUnresolved($this->probeById($ecosystem->id));
        $this->assertUnresolved($this->probeByName('to-be-deleted'));
    }

    /**
     * Acceptance Scenario US3-4: an unresolvable identifier is not falsely
     * cached as valid — a subsequently created Ecosystem with that name
     * resolves correctly on the very next attempt.
     */
    public function test_unresolvable_identifier_is_not_negatively_cached(): void
    {
        $this->assertUnresolved($this->probeByName('not-created-yet'));
        $this->assertUnresolved($this->probeByName('not-created-yet'));

        Ecosystem::factory()->create(['name' => 'not-created-yet']);

        $this->assertResolved($this->probeByName('not-created-yet'));
    }
}
