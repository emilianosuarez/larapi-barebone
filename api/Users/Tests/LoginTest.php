<?php

namespace Api\Users\Tests;

use Api\Ecosystems\Models\Ecosystem;
use Api\Users\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Infrastructure\Context\RequestContext;
use Infrastructure\Testing\Concerns\SetsUpPassportOAuthClient;
use Infrastructure\Testing\TestCase;

/**
 * Covers spec.md User Story 2 (P2), login half: POST /api/login. See
 * specs/001-multitenancy-auth-tests/contracts/auth-endpoints.md.
 */
class LoginTest extends TestCase
{
    use RefreshDatabase;
    use SetsUpPassportOAuthClient;

    protected function tearDown(): void
    {
        RequestContext::clear();
        parent::tearDown();
    }

    /**
     * Acceptance Scenario US2-1: valid credentials + valid ecosystem header
     * return a usable access token scoped to that ecosystem, plus a refresh
     * cookie.
     */
    public function test_valid_credentials_return_an_access_token_scoped_to_the_ecosystem(): void
    {
        $this->setUpPassportOAuthClient();

        $ecosystem = Ecosystem::factory()->create();

        RequestContext::setEcosystemId($ecosystem->id);
        $user = User::factory()->create();
        RequestContext::clear();

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => UserFactory::DEFAULT_PASSWORD,
        ], [
            'x-testapp-ecosystem-id' => (string) $ecosystem->id,
        ]);

        $response->assertOk();
        $response->assertJsonStructure(['token_type', 'access_token', 'refresh_token', 'expires_in', 'ecosystem_id']);
        $response->assertJsonPath('token_type', 'Bearer');
        $response->assertJsonPath('ecosystem_id', $ecosystem->id);
        $response->assertCookie('refreshToken');
    }

    /**
     * Acceptance Scenario US2-2: an unknown email returns 401 with no token.
     */
    public function test_unknown_email_is_rejected(): void
    {
        $this->setUpPassportOAuthClient();

        $ecosystem = Ecosystem::factory()->create();

        $response = $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => UserFactory::DEFAULT_PASSWORD,
        ], [
            'x-testapp-ecosystem-id' => (string) $ecosystem->id,
        ]);

        $response->assertStatus(401);
        $this->assertArrayNotHasKey('access_token', $response->json());
    }

    /**
     * Acceptance Scenario US2-2: a wrong password for a real user returns
     * 401 with no token.
     */
    public function test_wrong_password_is_rejected(): void
    {
        $this->setUpPassportOAuthClient();

        $ecosystem = Ecosystem::factory()->create();

        RequestContext::setEcosystemId($ecosystem->id);
        $user = User::factory()->create();
        RequestContext::clear();

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'definitely-wrong',
        ], [
            'x-testapp-ecosystem-id' => (string) $ecosystem->id,
        ]);

        $response->assertStatus(401);
        $this->assertArrayNotHasKey('access_token', $response->json());
    }

    /**
     * Edge Case (shared guard with api/Ecosystems/Tests/EcosystemResolutionTest.php):
     * login must not proceed at all without a resolvable ecosystem — asserted
     * here too because it's part of this endpoint's documented contract.
     * Status is 400 (client omitted required information), not 404 — see
     * specs/002-ecosystem-resolution-validation/contracts/ecosystem-resolution-errors.md.
     */
    public function test_login_without_a_resolvable_ecosystem_is_rejected(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'irrelevant',
        ]);

        $response->assertStatus(400);
    }
}
