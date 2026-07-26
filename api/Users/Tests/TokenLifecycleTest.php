<?php

namespace Api\Users\Tests;

use Api\Ecosystems\Models\Ecosystem;
use Api\Users\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Infrastructure\Context\RequestContext;
use Infrastructure\Testing\Concerns\SetsUpPassportOAuthClient;
use Infrastructure\Testing\TestCase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Covers spec.md User Story 2 (P2), refresh + logout half: POST
 * /api/login/refresh and POST /api/logout. See
 * specs/001-multitenancy-auth-tests/contracts/auth-endpoints.md.
 */
class TokenLifecycleTest extends TestCase
{
    use RefreshDatabase;
    use SetsUpPassportOAuthClient;

    private Ecosystem $ecosystem;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPassportOAuthClient();
    }

    protected function tearDown(): void
    {
        RequestContext::clear();
        parent::tearDown();
    }

    /**
     * POST /api/logout is behind the api-protected group's 'acl' middleware
     * (Infrastructure\Http\Middleware\Acl), which requires a
     * spatie/laravel-permission permission auto-derived from the route as
     * "logout.logout" (uri "api/logout" + LoginController@logout). This
     * grants it so logout tests exercise token revocation itself rather than
     * failing on an unrelated missing-permission 403.
     */
    private function grantLogoutPermission(User $user): void
    {
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::firstOrCreate(['name' => 'logout.logout', 'guard_name' => 'api']);
        $role = Role::firstOrCreate(['name' => 'test-role', 'guard_name' => 'api']);
        $role->givePermissionTo($permission);
        $user->assignRole($role);
    }

    /**
     * Laravel\Passport\Guards\TokenGuard caches the resolved user on
     * `$this->user` for as long as the guard instance lives, and
     * Illuminate\Auth\AuthManager caches guard instances for the lifetime of
     * the container — which, in a single test method, spans every simulated
     * request made via postJson()/etc. Without this, a second request in the
     * same test would keep "seeing" the user authenticated via a token that
     * was just revoked, even though a real second HTTP request (fresh
     * process) never would. This forces re-resolution so each simulated
     * request in a test genuinely re-checks the token's current state.
     */
    private function forgetAuthGuards(): void
    {
        $this->app['auth']->forgetGuards();
    }

    private function loginAndGetTokens(): array
    {
        $this->ecosystem = Ecosystem::factory()->create();

        RequestContext::setEcosystemId($this->ecosystem->id);
        $user = User::factory()->create();
        $this->grantLogoutPermission($user);
        RequestContext::clear();

        $login = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => UserFactory::DEFAULT_PASSWORD,
        ], [
            'x-testapp-ecosystem-id' => (string) $this->ecosystem->id,
        ]);

        $login->assertOk();

        return [
            'access_token' => $login->json('access_token'),
            // getCookie() returns the *decrypted* plaintext value; passing
            // that to withCookie() below lets Laravel's test harness
            // re-encrypt it for the next request, exactly mirroring a real
            // browser cookie round trip.
            'refresh_cookie' => $login->getCookie('refreshToken')->getValue(),
        ];
    }

    /**
     * Acceptance Scenario US2-3: a valid refresh token produces a new access
     * token.
     */
    public function test_valid_refresh_token_returns_a_new_access_token(): void
    {
        $tokens = $this->loginAndGetTokens();

        $response = $this
            ->withCredentials()
            ->withCookie('refreshToken', $tokens['refresh_cookie'])
            ->postJson('/api/login/refresh', [], [
                'x-testapp-ecosystem-id' => (string) $this->ecosystem->id,
            ]);

        $response->assertOk();
        $response->assertJsonStructure(['token_type', 'access_token', 'refresh_token', 'expires_in', 'ecosystem_id']);
        $this->assertNotSame($tokens['access_token'], $response->json('access_token'));
    }

    /**
     * Acceptance Scenario US2-4: no refresh cookie at all is rejected, no new
     * token issued.
     */
    public function test_refresh_without_a_cookie_is_rejected(): void
    {
        $this->ecosystem = Ecosystem::factory()->create();

        $response = $this->postJson('/api/login/refresh', [], [
            'x-testapp-ecosystem-id' => (string) $this->ecosystem->id,
        ]);

        $response->assertStatus(401);
        $this->assertArrayNotHasKey('access_token', $response->json());
    }

    /**
     * Acceptance Scenario US2-4: an invalid refresh token is rejected.
     */
    public function test_invalid_refresh_token_is_rejected(): void
    {
        $response = $this
            ->withCredentials()
            ->withCookie('refreshToken', 'not-a-real-refresh-token')
            ->postJson('/api/login/refresh', [], [
                'x-testapp-ecosystem-id' => (string) Ecosystem::factory()->create()->id,
            ]);
        $response->assertStatus(401);
    }

    /**
     * NOTE on the "expired" sub-case of Acceptance Scenario US2-4: refresh
     * token expiry is embedded, at issuance time, inside the encrypted
     * refresh token payload by league/oauth2-server using the real system
     * clock (DateTimeImmutable), not Carbon — so Laravel's $this->travel()
     * time-travel helper does not affect it (verified empirically: traveling
     * 11 days past the configured 10-day TTL still returned 200). Genuinely
     * exercising real-time expiry would require either waiting 10 real days
     * or mocking league/oauth2-server's internal clock, both out of
     * proportion for this feature. The "missing" and "already-used" sub-cases
     * below cover the same rejection contract (no new access token issued)
     * through paths that are actually testable here.
     */

    /**
     * Edge Case (replay): a refresh token that has already been consumed
     * once must not issue a new access token a second time.
     */
    public function test_replayed_refresh_token_is_rejected(): void
    {
        $tokens = $this->loginAndGetTokens();

        $first = $this
            ->withCredentials()
            ->withCookie('refreshToken', $tokens['refresh_cookie'])
            ->postJson('/api/login/refresh', [], [
                'x-testapp-ecosystem-id' => (string) $this->ecosystem->id,
            ]);
        $first->assertOk();

        $replay = $this
            ->withCredentials()
            ->withCookie('refreshToken', $tokens['refresh_cookie'])
            ->postJson('/api/login/refresh', [], [
                'x-testapp-ecosystem-id' => (string) $this->ecosystem->id,
            ]);
        $replay->assertStatus(401);
    }

    /**
     * Acceptance Scenario US2-5: logout revokes the access token and its
     * refresh token; both are provably unusable afterward.
     */
    public function test_logout_revokes_access_and_refresh_tokens(): void
    {
        $tokens = $this->loginAndGetTokens();

        $logout = $this->postJson('/api/logout', [], [
            'Authorization' => "Bearer {$tokens['access_token']}",
            'x-testapp-ecosystem-id' => (string) $this->ecosystem->id,
        ]);
        $logout->assertNoContent();

        // The access token no longer authenticates.
        $this->forgetAuthGuards();
        $followUp = $this->postJson('/api/logout', [], [
            'Authorization' => "Bearer {$tokens['access_token']}",
            'x-testapp-ecosystem-id' => (string) $this->ecosystem->id,
        ]);
        $followUp->assertStatus(401);

        // The refresh token no longer issues new access tokens.
        $refreshAttempt = $this
            ->withCredentials()
            ->withCookie('refreshToken', $tokens['refresh_cookie'])
            ->postJson('/api/login/refresh', [], [
                'x-testapp-ecosystem-id' => (string) $this->ecosystem->id,
            ]);
        $refreshAttempt->assertStatus(401);
    }

    /**
     * Edge Case: logging out twice does not produce an unexpected 5xx error
     * — the second call simply fails authentication like any other reuse of
     * a revoked token.
     */
    public function test_logging_out_twice_does_not_error_unexpectedly(): void
    {
        $tokens = $this->loginAndGetTokens();

        $this->postJson('/api/logout', [], [
            'Authorization' => "Bearer {$tokens['access_token']}",
            'x-testapp-ecosystem-id' => (string) $this->ecosystem->id,
        ])->assertNoContent();

        $this->forgetAuthGuards();
        $second = $this->postJson('/api/logout', [], [
            'Authorization' => "Bearer {$tokens['access_token']}",
            'x-testapp-ecosystem-id' => (string) $this->ecosystem->id,
        ]);

        $second->assertStatus(401);
    }
}
