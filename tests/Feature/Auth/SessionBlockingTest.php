<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class SessionBlockingTest extends TestCase
{
    private const AUTH_ID = '11111111-1111-4111-8111-111111111111';

    private const ELSEWHERE_URL = 'http://127.0.0.1:8000';

    private const CLIENT_ID = '01a1dab6-3f2c-71e1-9bc4-36e5dd95e67d';

    private const ACTIVITY_KEY = 'perfect10_last_meaningful_activity_at';

    private bool $routeExecuted = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withCredentials();

        $this->withoutMiddleware(
            HandleInertiaRequests::class
        );

        config()->set([
            'elsewhere.url' => self::ELSEWHERE_URL,
            'elsewhere.client_id' => self::CLIENT_ID,
            'perfect10.inactivity_minutes' => 4320,
        ]);

        Http::preventStrayRequests();

        Route::middleware('web')->match(
            ['GET', 'POST'],
            '/test/session-blocking',
            function () {
                $this->routeExecuted = true;

                return response()->json([
                    'message' => 'Request completed.',
                ]);
            }
        );
    }

    public function test_global_session_blocking_is_enabled(): void
    {
        $manager = app('session');

        $this->assertTrue($manager->shouldBlock());

        $this->assertSame(
            'array',
            $manager->blockDriver()
        );

        $this->assertSame(
            120,
            $manager->defaultRouteBlockLockSeconds()
        );

        $this->assertSame(
            0,
            $manager->defaultRouteBlockWaitSeconds()
        );
    }

    public function test_request_proceeds_when_session_lock_is_available(): void
    {
        $sessionId = Str::random(40);

        $this->withCookie(config('session.cookie'), $sessionId)
            ->getJson('/test/session-blocking')
            ->assertOk()
            ->assertJson([
                'message' => 'Request completed.',
            ]);

        $this->assertTrue($this->routeExecuted);
    }

    public function test_occupied_session_lock_returns_json_service_unavailable(): void
    {
        $sessionId = Str::random(40);

        $lock = Cache::store('array')->lock(
            'session:'.$sessionId,
            120
        );

        $this->assertTrue($lock->get());

        try {
            $this->withCookie(config('session.cookie'), $sessionId)
                ->getJson('/test/session-blocking')
                ->assertStatus(503)
                ->assertHeader('Retry-After', '2')
                ->assertHeaderMissing('Location')
                ->assertJson([
                    'code' => 'lock_timeout',
                    'message' => 'Perfect10 is temporarily busy. Please try again shortly.',
                ]);

            $this->assertFalse($this->routeExecuted);
        } finally {
            $lock->release();
        }
    }

    public function test_occupied_session_lock_returns_browser_service_unavailable(): void
    {
        $sessionId = Str::random(40);

        $lock = Cache::store('array')->lock(
            'session:'.$sessionId,
            120
        );

        $this->assertTrue($lock->get());

        try {
            $this->withCookie(config('session.cookie'), $sessionId)
                ->get('/test/session-blocking')
                ->assertStatus(503)
                ->assertHeader('Retry-After', '2')
                ->assertHeaderMissing('Location')
                ->assertSee(
                    'Perfect10 is temporarily busy. Please try again shortly.'
                );

            $this->assertFalse($this->routeExecuted);
        } finally {
            $lock->release();
        }
    }

    public function test_different_session_is_not_blocked(): void
    {
        $lockedSessionId = Str::random(40);
        $otherSessionId = Str::random(40);

        $lock = Cache::store('array')->lock(
            'session:'.$lockedSessionId,
            120
        );

        $this->assertTrue($lock->get());

        try {
            $this->withCookie(
                config('session.cookie'),
                $otherSessionId
            )
                ->getJson('/test/session-blocking')
                ->assertOk();

            $this->assertTrue($this->routeExecuted);
        } finally {
            $lock->release();
        }
    }

    public function test_request_can_proceed_after_session_lock_is_released(): void
    {
        $sessionId = Str::random(40);

        $lock = Cache::store('array')->lock(
            'session:'.$sessionId,
            120
        );

        $this->assertTrue($lock->get());

        try {
            $this->withCookie(config('session.cookie'), $sessionId)
                ->getJson('/test/session-blocking')
                ->assertStatus(503);

            $this->assertFalse($this->routeExecuted);
        } finally {
            $lock->release();
        }

        $this->withCookie(config('session.cookie'), $sessionId)
            ->getJson('/test/session-blocking')
            ->assertOk();

        $this->assertTrue($this->routeExecuted);
    }

    public function test_occupied_session_lock_prevents_state_changing_request(): void
    {
        $sessionId = Str::random(40);

        $lock = Cache::store('array')->lock(
            'session:'.$sessionId,
            120
        );

        $this->assertTrue($lock->get());

        try {
            $this->withCookie(config('session.cookie'), $sessionId)
                ->postJson('/test/session-blocking')
                ->assertStatus(503)
                ->assertHeader('Retry-After', '2')
                ->assertJson([
                    'code' => 'lock_timeout',
                ]);

            $this->assertFalse($this->routeExecuted);
        } finally {
            $lock->release();
        }
    }

    public function test_lock_contention_preserves_authenticated_session(): void
    {
        Http::fake([
            self::ELSEWHERE_URL.'/api/auth/me' => Http::response([
                'auth_id' => self::AUTH_ID,
            ], 200),
        ]);

        $session = app('session')->driver();

        $sessionId = Str::random(40);

        $session->setId($sessionId);
        $session->start();

        $sessionData = [
            'elsewhere_auth_id' => self::AUTH_ID,
            'elsewhere_oauth_access_token' => Crypt::encryptString(
                'original-access-token'
            ),
            'elsewhere_oauth_refresh_token' => Crypt::encryptString(
                'original-refresh-token'
            ),
            'elsewhere_oauth_expires_at' => now()
                ->addHour()
                ->timestamp,
            'elsewhere_membership_verified_at' => null,
            self::ACTIVITY_KEY => now()
                ->subHour()
                ->timestamp,
        ];

        $session->put($sessionData);
        $session->save();

        $lock = Cache::store('array')->lock(
            'session:'.$sessionId,
            120
        );

        $this->assertTrue($lock->get());

        try {
            $this->withCookie(config('session.cookie'), $sessionId)
                ->getJson('/auth/activity/status')
                ->assertStatus(503)
                ->assertHeader('Retry-After', '2')
                ->assertHeaderMissing('Location')
                ->assertJson([
                    'code' => 'lock_timeout',
                ]);

            Http::assertNothingSent();
        } finally {
            $lock->release();
        }

        $this->withCookie(config('session.cookie'), $sessionId)
            ->getJson('/auth/activity/status')
            ->assertNoContent()
            ->assertSessionHas(
                'elsewhere_auth_id',
                self::AUTH_ID
            )
            ->assertSessionHas(
                'elsewhere_oauth_access_token',
                $sessionData['elsewhere_oauth_access_token']
            )
            ->assertSessionHas(
                'elsewhere_oauth_refresh_token',
                $sessionData['elsewhere_oauth_refresh_token']
            )
            ->assertSessionHas(
                'elsewhere_oauth_expires_at',
                $sessionData['elsewhere_oauth_expires_at']
            )
            ->assertSessionHas(
                self::ACTIVITY_KEY,
                $sessionData[self::ACTIVITY_KEY]
            );

        Http::assertSentCount(1);
    }
}
