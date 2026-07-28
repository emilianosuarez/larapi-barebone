<?php

namespace Infrastructure\Auth\Tests;

use Api\Ecosystems\Models\Ecosystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Infrastructure\Testing\TestCase;

/**
 * Covers spec.md (007) User Stories 1-3: dedicated, stricter rate limits on
 * POST /api/login, POST /api/password/forgot, and POST /api/password/reset,
 * stacked on top of the unchanged general 'api' limiter. See
 * specs/007-auth-rate-limiting/contracts/auth-rate-limits.md.
 */
class AuthRateLimitingTest extends TestCase
{
    use RefreshDatabase;

    private Ecosystem $ecosystem;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ecosystem = Ecosystem::factory()->create();
    }

    private function attemptLogin(string $email): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/login', [
            'email' => $email,
            'password' => 'wrong-password',
        ], ['x-testapp-ecosystem-id' => (string) $this->ecosystem->id]);
    }

    private function attemptForgot(string $identifier): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/password/forgot', [
            'identifier' => $identifier,
        ], ['x-testapp-ecosystem-id' => (string) $this->ecosystem->id]);
    }

    private function attemptReset(): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/password/reset', [
            'user_id' => 999999,
            'token' => 'not-a-real-token',
            'password' => 'irrelevant',
            'password_confirmation' => 'irrelevant',
        ], ['x-testapp-ecosystem-id' => (string) $this->ecosystem->id]);
    }

    /**
     * Acceptance Scenarios US1-1, US1-2: the per-(source, email) tier cuts
     * login off well before the general 60/min allowance, and the
     * rejection is distinguishable (429) from a normal bad-credentials
     * rejection (401).
     */
    public function test_login_is_throttled_per_email_before_the_general_limit(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->attemptLogin('victim@example.com')->assertStatus(401);
        }

        $this->attemptLogin('victim@example.com')->assertStatus(429);
    }

    /**
     * Acceptance Scenario US1-3: spraying many different emails from the
     * same source still hits a broader per-source cap.
     */
    public function test_login_is_also_throttled_per_source_across_different_emails(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->attemptLogin("user{$i}@example.com")->assertStatus(401);
        }

        $this->attemptLogin('user21@example.com')->assertStatus(429);
    }

    /**
     * Acceptance Scenario US1-4: the limit is a rolling window, not a
     * permanent lockout.
     */
    public function test_login_throttle_window_expires(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->attemptLogin('victim@example.com')->assertStatus(401);
        }
        $this->attemptLogin('victim@example.com')->assertStatus(429);

        $this->travel(61)->seconds();

        $this->attemptLogin('victim@example.com')->assertStatus(401);
    }

    /**
     * Acceptance Scenario US2-1: forgot-password is throttled per (source,
     * identifier) more strictly than the general limit.
     */
    public function test_forgot_password_is_throttled_per_identifier(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->attemptForgot('victim@example.com')->assertOk();
        }

        $this->attemptForgot('victim@example.com')->assertStatus(429);
    }

    /**
     * Acceptance Scenario US2-2: spraying different identifiers still hits
     * a broader per-source cap.
     */
    public function test_forgot_password_is_also_throttled_per_source(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->attemptForgot("user{$i}@example.com")->assertOk();
        }

        $this->attemptForgot('user11@example.com')->assertStatus(429);
    }

    /**
     * Acceptance Scenario US3-1: reset is throttled per source.
     */
    public function test_password_reset_is_throttled_per_source(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->attemptReset()->assertStatus(404);
        }

        $this->attemptReset()->assertStatus(429);
    }
}
