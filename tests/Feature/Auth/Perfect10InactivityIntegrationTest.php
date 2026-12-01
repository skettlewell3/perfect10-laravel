<?php

namespace Tests\Feature\Auth;

use App\Contracts\Auth\CurrentAuthIdentity;
use App\Http\Middleware\HandleInertiaRequests;
use App\Services\Auth\ElsewhereMembershipService;
use App\Services\Auth\SessionCurrentAuthIdentity;
use Illuminate\Http\Request;
use Mockery;
use Tests\TestCase;

class Perfect10InactivityIntegrationTest extends TestCase
{
    private const AUTH_ID = '11111111-1111-4111-8111-111111111111';

    private const ACTIVITY_KEY = 'perfect10_last_meaningful_activity_at';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('session.driver', 'array');
        config()->set('perfect10.inactivity_minutes', 4320);

        $this->withoutMiddleware(
            HandleInertiaRequests::class
        );

        $this->app->bind(
            CurrentAuthIdentity::class,
            SessionCurrentAuthIdentity::class
        );
    }

    private function mockMembership(string $result): void
    {
        $membership = Mockery::mock(
            ElsewhereMembershipService::class
        );

        $membership->shouldReceive('verify')
            ->once()
            ->with(Mockery::type(Request::class))
            ->andReturn($result);

        $this->app->instance(
            ElsewhereMembershipService::class,
            $membership
        );
    }

    private function authenticatedSession(
        ?int $lastActivity = null
    ): array {
        return [
            'elsewhere_auth_id' => self::AUTH_ID,
            self::ACTIVITY_KEY => $lastActivity
                ?? now()->timestamp,
        ];
    }

    public function test_active_member_can_check_session_status(): void
    {
        $this->mockMembership(
            ElsewhereMembershipService::ACTIVE
        );

        $this->withSession(
            $this->authenticatedSession()
        )
            ->getJson('/auth/activity/status')
            ->assertNoContent();
    }

    public function test_status_check_does_not_extend_activity(): void
    {
        $this->mockMembership(
            ElsewhereMembershipService::ACTIVE
        );

        $lastActivity = now()->subHours(71)->timestamp;

        $this->withSession(
            $this->authenticatedSession($lastActivity)
        )
            ->getJson('/auth/activity/status')
            ->assertNoContent()
            ->assertSessionHas(
                self::ACTIVITY_KEY,
                $lastActivity
            );
    }

    public function test_active_member_can_report_activity(): void
    {
        $this->mockMembership(
            ElsewhereMembershipService::ACTIVE
        );

        $lastActivity = now()->subHour()->timestamp;

        $this->withSession(
            $this->authenticatedSession($lastActivity)
        )
            ->postJson('/auth/activity')
            ->assertNoContent()
            ->assertSessionHas(
                self::ACTIVITY_KEY,
                now()->timestamp
            );
    }

    public function test_expired_session_cannot_report_activity(): void
    {
        $this->mockMembership(
            ElsewhereMembershipService::ACTIVE
        );

        $this->withSession(
            $this->authenticatedSession(
                now()->subHours(73)->timestamp
            )
        )
            ->postJson('/auth/activity')
            ->assertUnauthorized()
            ->assertSessionMissing(
                self::ACTIVITY_KEY
            )
            ->assertSessionMissing(
                'elsewhere_auth_id'
            );
    }

    public function test_expired_session_cannot_check_status(): void
    {
        $this->mockMembership(
            ElsewhereMembershipService::ACTIVE
        );

        $this->withSession(
            $this->authenticatedSession(
                now()->subHours(73)->timestamp
            )
        )
            ->getJson('/auth/activity/status')
            ->assertUnauthorized()
            ->assertSessionMissing(
                self::ACTIVITY_KEY
            )
            ->assertSessionMissing(
                'elsewhere_auth_id'
            );
    }

    public function test_expired_browser_request_redirects_to_oauth(): void
    {
        $this->mockMembership(
            ElsewhereMembershipService::ACTIVE
        );

        $this->withSession(
            $this->authenticatedSession(
                now()->subHours(73)->timestamp
            )
        )
            ->get('/auth/activity/status')
            ->assertRedirect(
                route('elsewhere.auth.redirect')
            )
            ->assertSessionMissing(
                'elsewhere_auth_id'
            );
    }

    public function test_guest_cannot_report_activity(): void
    {
        $membership = Mockery::mock(
            ElsewhereMembershipService::class
        );

        $membership->shouldNotReceive('verify');

        $this->app->instance(
            ElsewhereMembershipService::class,
            $membership
        );

        $this->postJson('/auth/activity')
            ->assertUnauthorized();
    }

    public function test_denied_member_cannot_report_activity(): void
    {
        $this->mockMembership(
            ElsewhereMembershipService::DENIED
        );

        $lastActivity = now()->subHour()->timestamp;

        $this->withSession(
            $this->authenticatedSession($lastActivity)
        )
            ->postJson('/auth/activity')
            ->assertForbidden()
            ->assertSessionMissing(
                'elsewhere_auth_id'
            )
            ->assertSessionMissing(
                self::ACTIVITY_KEY
            );
    }

    public function test_unavailable_elsewhere_does_not_clear_session(): void
    {
        $this->mockMembership(
            ElsewhereMembershipService::UNAVAILABLE
        );

        $lastActivity = now()->subHour()->timestamp;

        $this->withSession(
            $this->authenticatedSession($lastActivity)
        )
            ->getJson('/auth/activity/status')
            ->assertStatus(503)
            ->assertSessionHas(
                'elsewhere_auth_id',
                self::AUTH_ID
            )
            ->assertSessionHas(
                self::ACTIVITY_KEY,
                $lastActivity
            );
    }

    public function test_failed_membership_check_does_not_refresh_activity(): void
    {
        $this->mockMembership(
            ElsewhereMembershipService::DENIED
        );

        $this->withSession(
            $this->authenticatedSession()
        )
            ->postJson('/auth/activity')
            ->assertForbidden()
            ->assertSessionMissing(
                self::ACTIVITY_KEY
            );
    }
}
