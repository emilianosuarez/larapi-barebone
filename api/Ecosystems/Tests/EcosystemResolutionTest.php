<?php

namespace Api\Ecosystems\Tests;

use Api\Ecosystems\Models\Ecosystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Infrastructure\Context\RequestContext;
use Infrastructure\Testing\TestCase;

/**
 * Covers spec.md (001) User Story 1 rejection paths and spec.md (002) User
 * Stories 1-2: a tenant-scoped request with no ecosystem, or an unresolvable
 * or malformed one, must be rejected rather than silently proceed unscoped
 * — with the correct 400-vs-404 semantics. See
 * specs/002-ecosystem-resolution-validation/contracts/ecosystem-resolution-errors.md.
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
     * (002) Acceptance Scenario US1-1: no ecosystem header/id/name at all
     * is a client-side omission, not a reference to a missing resource.
     */
    public function test_request_without_any_ecosystem_header_is_rejected(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'irrelevant',
        ]);

        $response->assertStatus(400);
    }

    /**
     * (002) FR-004: an empty ecosystem-id header value is treated the same
     * as the header being entirely absent, not as a malformed value.
     */
    public function test_request_with_empty_ecosystem_id_header_is_treated_as_missing(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'irrelevant',
        ], [
            'x-testapp-ecosystem-id' => '',
        ]);

        $response->assertStatus(400);
    }

    /**
     * (002) Acceptance Scenario US1-2: ecosystem-id header present but
     * matches no Ecosystem row is a reference to a nonexistent resource.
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
     * (002) Acceptance Scenario US1-2: ecosystem-name header present but
     * matches no Ecosystem row is a reference to a nonexistent resource.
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
     * (002) Acceptance Scenario US2-1: a non-numeric ecosystem-id is
     * rejected as a 400 input-validation failure, deterministically —
     * not as an incidental side effect of how the configured database
     * engine happens to compare a string to an integer primary key.
     */
    public function test_request_with_non_numeric_ecosystem_id_is_rejected(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'irrelevant',
        ], [
            'x-testapp-ecosystem-id' => 'not-a-number',
        ]);

        // TEMP: deliberately wrong assertion to verify CI catches a red run
        // (specs/005-continuous-integration T005). Reverted immediately after.
        $response->assertStatus(999);
    }

    /**
     * (002) Acceptance Scenario US2-1: negative and decimal values are also
     * malformed, not merely "unknown."
     */
    public function test_request_with_negative_or_decimal_ecosystem_id_is_rejected(): void
    {
        foreach (['-1', '1.5'] as $malformedId) {
            $response = $this->postJson('/api/login', [
                'email' => 'nobody@example.com',
                'password' => 'irrelevant',
            ], [
                'x-testapp-ecosystem-id' => $malformedId,
            ]);

            $response->assertStatus(400);
        }
    }

    /**
     * (002) Acceptance Scenario US2-2 / Edge Case: a large-but-well-formed
     * numeric ecosystem-id that matches no row is "unknown" (404), not
     * "malformed" (400).
     */
    public function test_request_with_large_numeric_ecosystem_id_is_not_treated_as_malformed(): void
    {
        $response = $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'irrelevant',
        ], [
            'x-testapp-ecosystem-id' => '999999999',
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
