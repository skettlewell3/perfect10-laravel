<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\HandleInertiaRequests;
use App\Services\Auth\ElsewhereTokenRevocationService;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Testing\TestResponse;
use RuntimeException;

class ElsewhereLogoutTest extends TestCase
{
    private const AUTH_ID =
        '11111111-1111-4111-8111-111111111111';

    private const CLIENT_ID =
        '22222222-2222-4222-8222-222222222222';

    private const ELSEWHERE_URL =
        'http://127.0.0.1:8000';

    private const ACCESS_TOKEN =
        'test-access-token';

    private const REFRESH_TOKEN =
        'test-refresh-token';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set([
            'session.driver' => 'array',
            'elsewhere.url' => self::ELSEWHERE_URL,
            'elsewhere.client_id' => self::CLIENT_ID,
        ]);

        $this->withoutMiddleware(
            HandleInertiaRequests::class
        );

        Http::preventStrayRequests();
    }

    private function revocationUrl(): string
    {
        return self::ELSEWHERE_URL.'/api/auth/revoke';
    }

    private function authenticatedSession(): array
    {
        return [
            'elsewhere_auth_id' => self::AUTH_ID,
            'elsewhere_oauth_access_token' => Crypt::encryptString(
                self::ACCESS_TOKEN
            ),
            'elsewhere_oauth_refresh_token' => Crypt::encryptString(
                self::REFRESH_TOKEN
            ),
            'elsewhere_oauth_expires_at' => now()->addMinutes(15)->timestamp,
            'perfect10_last_meaningful_activity_at' => now()->timestamp,
            'perfect10.last_flavour' => 'WC',
        ];
    }

    private function performLogout(): TestResponse
    {
        return $this
            ->withHeader('X-Inertia', 'true')
            ->post(route('elsewhere.auth.logout'));
    }

    private function assertSuccessfulLogout(
        TestResponse $response
    ): void {
        $response->assertStatus(409);

        $response->assertHeader(
            'X-Inertia-Location',
            self::ELSEWHERE_URL.'/auth/logout/perfect10'
        );

        foreach ([
            'elsewhere_auth_id',
            'elsewhere_oauth_access_token',
            'elsewhere_oauth_refresh_token',
            'elsewhere_oauth_expires_at',
            'perfect10_last_meaningful_activity_at',
            'perfect10.last_flavour',
        ] as $key) {
            $response->assertSessionMissing($key);
        }
    }

    private function fakeSuccessfulRevocation(): void
    {
        Http::fake([
            $this->revocationUrl() => Http::response(
                null,
                200
            ),
        ]);
    }

    public function test_logout_clears_session_and_redirects_to_elsewhere(): void
    {
        $this->fakeSuccessfulRevocation();

        $this->withSession(
            $this->authenticatedSession()
        );

        $response = $this->performLogout();

        $this->assertSuccessfulLogout($response);

        Http::assertSentCount(1);
    }

    public function test_guest_can_clear_session_and_reach_elsewhere_logout(): void
    {
        $this->withSession([
            'perfect10.last_flavour' => 'EPL',
        ]);

        $response = $this->performLogout();

        $this->assertSuccessfulLogout($response);

        Http::assertNothingSent();
    }

    public function test_logout_destroys_previous_authenticated_session(): void
    {
        $this->fakeSuccessfulRevocation();

        $session = app('session')->driver();

        $session->start();

        $session->put(
            $this->authenticatedSession()
        );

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

        $this->assertSuccessfulLogout($response);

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

        Http::assertSentCount(1);
    }

    public function test_logout_submits_current_refresh_credential(): void
    {
        $this->fakeSuccessfulRevocation();

        $this->withSession(
            $this->authenticatedSession()
        );

        $response = $this->performLogout();

        $this->assertSuccessfulLogout($response);

        Http::assertSentCount(1);

        Http::assertSent(
            fn (ClientRequest $request): bool => $request->url() === $this->revocationUrl()
                && $request->method() === 'POST'
                && $request['client_id'] === self::CLIENT_ID
                && $request['token'] === self::REFRESH_TOKEN
                && $request['token_type_hint'] === 'refresh_token'
                && ! $request->hasHeader('Authorization')
                && ! str_contains(
                    $request->body(),
                    self::ACCESS_TOKEN
                )
        );
    }

    public function test_logout_uses_latest_rotated_refresh_credential(): void
    {
        $this->fakeSuccessfulRevocation();

        $rotatedToken = 'rotated-refresh-token';

        $session = $this->authenticatedSession();

        $session['elsewhere_oauth_refresh_token'] =
            Crypt::encryptString($rotatedToken);

        $this->withSession($session);

        $response = $this->performLogout();

        $this->assertSuccessfulLogout($response);

        Http::assertSentCount(1);

        Http::assertSent(
            fn (ClientRequest $request): bool => $request->url() === $this->revocationUrl()
                && $request['token'] === $rotatedToken
        );
    }

    public function test_expired_access_token_does_not_prevent_revocation(): void
    {
        $this->fakeSuccessfulRevocation();

        $session = $this->authenticatedSession();

        $session['elsewhere_oauth_expires_at'] =
            now()->subHour()->timestamp;

        $this->withSession($session);

        $response = $this->performLogout();

        $this->assertSuccessfulLogout($response);

        Http::assertSentCount(1);

        Http::assertSent(
            fn (ClientRequest $request): bool => $request->url() === $this->revocationUrl()
                && $request['token'] === self::REFRESH_TOKEN
        );
    }

    public function test_missing_access_token_does_not_prevent_revocation(): void
    {
        $this->fakeSuccessfulRevocation();

        $session = $this->authenticatedSession();

        unset($session['elsewhere_oauth_access_token']);

        $this->withSession($session);

        $response = $this->performLogout();

        $this->assertSuccessfulLogout($response);

        Http::assertSentCount(1);
    }

    public function test_remote_server_error_does_not_prevent_logout(): void
    {
        Log::spy();

        Http::fake([
            $this->revocationUrl() => Http::response([
                'message' => self::REFRESH_TOKEN,
            ], 500),
        ]);

        $this->withSession(
            $this->authenticatedSession()
        );

        $response = $this->performLogout();

        $this->assertSuccessfulLogout($response);

        Http::assertSentCount(1);

        Log::shouldHaveReceived('warning')
            ->once()
            ->with(
                'Elsewhere token revocation request failed.',
                ['status' => 500]
            );
    }

    public function test_remote_rate_limit_does_not_prevent_logout(): void
    {
        Log::spy();

        Http::fake([
            $this->revocationUrl() => Http::response(
                null,
                429
            ),
        ]);

        $this->withSession(
            $this->authenticatedSession()
        );

        $response = $this->performLogout();

        $this->assertSuccessfulLogout($response);

        Http::assertSentCount(1);

        Log::shouldHaveReceived('warning')
            ->once()
            ->with(
                'Elsewhere token revocation request failed.',
                ['status' => 429]
            );
    }

    public function test_connection_failure_does_not_prevent_logout(): void
    {
        Log::spy();

        $attempts = 0;

        Http::fake([
            $this->revocationUrl() => function () use (&$attempts) {
                $attempts++;

                throw new ConnectionException(
                    'Synthetic connection failure'
                );
            },
        ]);

        $this->withSession(
            $this->authenticatedSession()
        );

        $response = $this->performLogout();

        $this->assertSuccessfulLogout($response);

        $this->assertSame(1, $attempts);

        Log::shouldHaveReceived('warning')
            ->once()
            ->with(
                'Elsewhere token revocation unavailable: connection failed.'
            );
    }

    public function test_remote_redirect_does_not_prevent_logout(): void
    {
        Log::spy();

        Http::fake([
            $this->revocationUrl() => Http::response(
                null,
                307,
                [
                    'Location' => 'https://untrusted.example/revoke',
                ]
            ),
        ]);

        $this->withSession(
            $this->authenticatedSession()
        );

        $response = $this->performLogout();

        $this->assertSuccessfulLogout($response);

        Http::assertSentCount(1);

        Http::assertNotSent(
            fn (ClientRequest $request): bool => $request->url() === 'https://untrusted.example/revoke'
        );

        Log::shouldHaveReceived('warning')
            ->once()
            ->with(
                'Elsewhere token revocation request failed.',
                ['status' => 307]
            );
    }

    public function test_corrupted_refresh_credential_does_not_prevent_logout(): void
    {
        Log::spy();

        $session = $this->authenticatedSession();

        $session['elsewhere_oauth_refresh_token'] =
            'corrupted-encrypted-credential';

        $this->withSession($session);

        $response = $this->performLogout();

        $this->assertSuccessfulLogout($response);

        Http::assertNothingSent();

        Log::shouldHaveReceived('warning')
            ->once()
            ->with(
                'Elsewhere token revocation skipped: credential decryption failed.'
            );
    }

    public function test_invalid_stored_refresh_credential_does_not_prevent_logout(): void
    {
        Log::spy();

        $session = $this->authenticatedSession();

        $session['elsewhere_oauth_refresh_token'] = [];

        $this->withSession($session);

        $response = $this->performLogout();

        $this->assertSuccessfulLogout($response);

        Http::assertNothingSent();

        Log::shouldHaveReceived('warning')
            ->once()
            ->with(
                'Elsewhere token revocation skipped: invalid stored credential.'
            );
    }

    public function test_missing_refresh_credential_does_not_prevent_logout(): void
    {
        $session = $this->authenticatedSession();

        unset($session['elsewhere_oauth_refresh_token']);

        $this->withSession($session);

        $response = $this->performLogout();

        $this->assertSuccessfulLogout($response);

        Http::assertNothingSent();
    }

    public function test_invalid_client_configuration_prevents_remote_request(): void
    {
        Log::spy();

        config()->set(
            'elsewhere.client_id',
            'invalid-client-id'
        );

        $this->withSession(
            $this->authenticatedSession()
        );

        $response = $this->performLogout();

        $this->assertSuccessfulLogout($response);

        Http::assertNothingSent();

        Log::shouldHaveReceived('warning')
            ->once()
            ->with(
                'Elsewhere token revocation skipped: invalid configuration or credential.'
            );
    }

    public function test_unexpected_revocation_exception_does_not_prevent_logout(): void
    {
        Log::spy();

        $this->mock(
            ElsewhereTokenRevocationService::class,
            function ($mock): void {
                $mock->shouldReceive('revoke')
                    ->once()
                    ->andThrow(
                        new RuntimeException(
                            self::REFRESH_TOKEN
                        )
                    );
            }
        );

        $this->withSession(
            $this->authenticatedSession()
        );

        $response = $this->performLogout();

        $this->assertSuccessfulLogout($response);

        Http::assertNothingSent();

        Log::shouldHaveReceived('warning')
            ->once()
            ->with(
                'Elsewhere token revocation failed unexpectedly.'
            );
    }
}
