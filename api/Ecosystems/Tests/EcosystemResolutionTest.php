<?php

namespace Api\Ecosystems\Tests;

use Api\Ecosystems\Models\Ecosystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Infrastructure\Context\RequestContext;
use Infrastructure\Testing\TestCase;

/**
 * Covers spec.md User Story 1 (P1) rejection paths: a tenant-scoped request
 * with no ecosystem, or an unresolvable one, must be rejected rather than
 * silently proceed unscoped. See
 * specs/001-multitenancy-auth-tests/contracts/ecosystem-scoping.md.
 *
 * POST /api/login is used as the target endpoint because it's a public route
 * that still passes through the set.ecosystem middleware (api-base group),
 * so it exercises ecosystem resolution without needing an access token.
 */
class EcosystemResolutionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        RequestContext::clear();
        parent::tearDown();
    }

    /**
     * Acceptance Scenario US1-3: no ecosystem header/id/name at all.
     */
    public function test_request_without_any_ecosystem_header_is_rejected(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'irrelevant',
        ]);

        $response->assertNotFound();
    }

    /**
     * Acceptance Scenario US1-4: ecosystem-id header present but matches no
     * Ecosystem row.
     */
    public function test_request_with_nonexistent_ecosystem_id_is_rejected(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'irrelevant',
        ], [
            'x-testapp-ecosystem-id' => '999999',
        ]);

        $response->assertNotFound();
    }

    /**
     * Acceptance Scenario US1-4: ecosystem-name header present but matches
     * no Ecosystem row.
     */
    public function test_request_with_nonexistent_ecosystem_name_is_rejected(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'irrelevant',
        ], [
            'x-testapp-ecosystem-name' => 'does-not-exist',
        ]);

        $response->assertNotFound();
    }

    /**
     * Edge Case: a non-numeric ecosystem-id header value must not resolve to
     * an arbitrary/wrong row and must not crash with a 500 — it must be
     * rejected the same way an unknown id is.
     */
    public function test_request_with_non_numeric_ecosystem_id_is_rejected(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'irrelevant',
        ], [
            'x-testapp-ecosystem-id' => 'not-a-number',
        ]);

        $response->assertNotFound();
    }

    /**
     * Sanity/regression check: a valid, existing ecosystem id still resolves
     * normally (this test suite is about rejection paths, so it doesn't
     * otherwise verify the happy path — see EcosystemIsolationTest and
     * api/Users/Tests/LoginTest.php for that).
     */
    public function test_request_with_valid_ecosystem_id_is_not_rejected(): void
    {
        $ecosystem = Ecosystem::factory()->create();

        $response = $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'irrelevant',
        ], [
            'x-testapp-ecosystem-id' => (string) $ecosystem->id,
        ]);

        $response->assertStatus(401);
    }
}
