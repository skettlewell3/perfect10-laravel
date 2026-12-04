<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Testing\TestCase;

class ElsewhereLogoutTest extends TestCase
{
    private const AUTH_ID = '11111111-1111-4111-8111-111111111111';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('session.driver', 'array');

        config()->set(
            'elsewhere.url',
            'http://127.0.0.1:8000'
        );

        $this->withoutMiddleware(
            HandleInertiaRequests::class
        );
    }

    public function test_logout_clears_session_and_redirects_to_elsewhere(): void
    {
        $response = $this
            ->withSession([
                'elsewhere_auth_id' => self::AUTH_ID,
                'perfect10.last_flavour' => 'WC',
            ])
            ->withHeader('X-Inertia', 'true')
            ->post(route('elsewhere.auth.logout'));

        $response->assertStatus(409);

        $response->assertHeader(
            'X-Inertia-Location',
            'http://127.0.0.1:8000/auth/logout/perfect10'
        );

        $response->assertSessionMissing(
            'elsewhere_auth_id'
        );

        $response->assertSessionMissing(
            'perfect10.last_flavour'
        );
    }

    public function test_guest_can_clear_session_and_reach_elsewhere_logout(): void
    {
        $response = $this
            ->withSession([
                'perfect10.last_flavour' => 'EPL',
            ])
            ->withHeader('X-Inertia', 'true')
            ->post(route('elsewhere.auth.logout'));

        $response->assertStatus(409);

        $response->assertHeader(
            'X-Inertia-Location',
            'http://127.0.0.1:8000/auth/logout/perfect10'
        );

        $response->assertSessionMissing(
            'perfect10.last_flavour'
        );
    }

    public function test_logout_destroys_previous_authenticated_session(): void
    {
        $session = app('session')->driver();

        $session->start();

        $session->put([
            'elsewhere_auth_id' => self::AUTH_ID,
            'elsewhere_oauth_access_token' => 'test-access-token',
            'elsewhere_oauth_refresh_token' => 'test-refresh-token',
            'perfect10_last_meaningful_activity_at' => now()->timestamp,
        ]);

        $session->save();

        $previousSessionId = $session->getId();
        $previousCsrfToken = $session->token();
        $handler = $session->getHandler();

        $this->assertNotEmpty(
            $handler->read($previousSessionId)
        );

        $response = $this
            ->withCookie(
                config('session.cookie'),
                $previousSessionId
            )
            ->withHeader('X-Inertia', 'true')
            ->post(route('elsewhere.auth.logout'));

        $response->assertStatus(409);

        $response->assertHeader(
            'X-Inertia-Location',
            'http://127.0.0.1:8000/auth/logout/perfect10'
        );

        $this->assertNotSame(
            $previousSessionId,
            $session->getId()
        );

        $this->assertNotSame(
            $previousCsrfToken,
            $session->token()
        );

        $this->assertEmpty(
            $handler->read($previousSessionId)
        );

        $response->assertSessionMissing(
            'elsewhere_auth_id'
        );

        $response->assertSessionMissing(
            'elsewhere_oauth_access_token'
        );

        $response->assertSessionMissing(
            'elsewhere_oauth_refresh_token'
        );

        $response->assertSessionMissing(
            'perfect10_last_meaningful_activity_at'
        );
    }
}
