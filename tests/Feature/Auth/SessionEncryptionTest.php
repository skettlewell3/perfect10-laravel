<?php

namespace Tests\Feature\Auth;

use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\EncryptedStore;
use Illuminate\Session\Store;
use Illuminate\Support\Str;
use Tests\TestCase;

class SessionEncryptionTest extends TestCase
{
    private const ACCESS_TOKEN = 'test-sensitive-access-token';

    private const REFRESH_TOKEN = 'test-sensitive-refresh-token';

    private const IDENTITY = '11111111-1111-4111-8111-111111111111';

    private function makeEncryptedStore(
        ArraySessionHandler $handler,
        string $sessionId
    ): EncryptedStore {
        return new EncryptedStore(
            'encryption_test_session',
            $handler,
            app('encrypter'),
            $sessionId,
            'json'
        );
    }

    private function makeSessionHandler(): ArraySessionHandler
    {
        return new ArraySessionHandler(120);
    }

    public function test_application_uses_encrypted_session_store(): void
    {
        $this->assertTrue(config('session.encrypt'));

        $this->assertSame(
            'json',
            config('session.serialization')
        );

        $this->assertInstanceOf(
            EncryptedStore::class,
            app('session')->driver()
        );
    }

    public function test_persisted_session_payload_does_not_expose_credentials(): void
    {
        $handler = $this->makeSessionHandler();

        $sessionId = Str::random(40);

        $session = $this->makeEncryptedStore(
            $handler,
            $sessionId
        );

        $session->start();

        $session->put([
            'access_token' => self::ACCESS_TOKEN,
            'refresh_token' => self::REFRESH_TOKEN,
            'auth_id' => self::IDENTITY,
        ]);

        $session->save();

        $payload = $handler->read($sessionId);

        $this->assertNotEmpty($payload);

        $this->assertStringNotContainsString(
            self::ACCESS_TOKEN,
            $payload
        );

        $this->assertStringNotContainsString(
            self::REFRESH_TOKEN,
            $payload
        );

        $this->assertStringNotContainsString(
            self::IDENTITY,
            $payload
        );

        $decoded = base64_decode($payload, true);

        $this->assertNotFalse($decoded);

        $this->assertStringNotContainsString(
            self::ACCESS_TOKEN,
            $decoded
        );

        $this->assertStringNotContainsString(
            self::REFRESH_TOKEN,
            $decoded
        );

        $this->assertStringNotContainsString(
            self::IDENTITY,
            $decoded
        );

        $decrypted = app('encrypter')->decrypt($payload);

        $attributes = json_decode(
            $decrypted,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $this->assertSame(
            self::ACCESS_TOKEN,
            $attributes['access_token']
        );

        $this->assertSame(
            self::REFRESH_TOKEN,
            $attributes['refresh_token']
        );

        $this->assertSame(
            self::IDENTITY,
            $attributes['auth_id']
        );
    }

    public function test_encrypted_session_can_be_restored(): void
    {
        $handler = $this->makeSessionHandler();

        $sessionId = Str::random(40);

        $session = $this->makeEncryptedStore(
            $handler,
            $sessionId
        );

        $session->start();

        $attributes = [
            'access_token' => self::ACCESS_TOKEN,
            'refresh_token' => self::REFRESH_TOKEN,
            'auth_id' => self::IDENTITY,
            'expires_at' => now()->addHour()->timestamp,
            'preferences' => [
                'theme' => 'dark',
            ],
        ];

        $session->put($attributes);

        $session->save();

        $restored = $this->makeEncryptedStore(
            $handler,
            $sessionId
        );

        $restored->start();

        foreach ($attributes as $key => $value) {
            $this->assertSame(
                $value,
                $restored->get($key)
            );
        }
    }

    public function test_encrypted_session_preserves_updated_credentials(): void
    {
        $handler = $this->makeSessionHandler();

        $sessionId = Str::random(40);

        $session = $this->makeEncryptedStore(
            $handler,
            $sessionId
        );

        $session->start();

        $session->put([
            'access_token' => self::ACCESS_TOKEN,
            'refresh_token' => self::REFRESH_TOKEN,
            'auth_id' => self::IDENTITY,
        ]);

        $session->save();

        $restored = $this->makeEncryptedStore(
            $handler,
            $sessionId
        );

        $restored->start();

        $restored->put([
            'access_token' => 'replacement-access-token',
            'refresh_token' => 'replacement-refresh-token',
        ]);

        $restored->save();

        $updated = $this->makeEncryptedStore(
            $handler,
            $sessionId
        );

        $updated->start();

        $this->assertSame(
            'replacement-access-token',
            $updated->get('access_token')
        );

        $this->assertSame(
            'replacement-refresh-token',
            $updated->get('refresh_token')
        );

        $this->assertSame(
            self::IDENTITY,
            $updated->get('auth_id')
        );
    }

    public function test_legacy_unencrypted_session_is_not_authenticated(): void
    {
        $handler = $this->makeSessionHandler();

        $sessionId = Str::random(40);

        $legacy = new Store(
            'encryption_test_session',
            $handler,
            $sessionId,
            'json'
        );

        $legacy->start();

        $legacy->put([
            'access_token' => self::ACCESS_TOKEN,
            'refresh_token' => self::REFRESH_TOKEN,
            'auth_id' => self::IDENTITY,
        ]);

        $legacy->save();

        $encrypted = $this->makeEncryptedStore(
            $handler,
            $sessionId
        );

        $encrypted->start();

        $this->assertFalse(
            $encrypted->has('access_token')
        );

        $this->assertFalse(
            $encrypted->has('refresh_token')
        );

        $this->assertFalse(
            $encrypted->has('auth_id')
        );

        $this->assertNotEmpty(
            $encrypted->token()
        );

        $encrypted->save();

        $restored = $this->makeEncryptedStore(
            $handler,
            $sessionId
        );

        $restored->start();

        $this->assertSame(
            $encrypted->token(),
            $restored->token()
        );
    }

    public function test_corrupted_encrypted_session_is_discarded(): void
    {
        $handler = $this->makeSessionHandler();

        $sessionId = Str::random(40);

        $session = $this->makeEncryptedStore(
            $handler,
            $sessionId
        );

        $session->start();

        $session->put([
            'access_token' => self::ACCESS_TOKEN,
            'refresh_token' => self::REFRESH_TOKEN,
            'auth_id' => self::IDENTITY,
        ]);

        $session->save();

        $payload = json_decode(
            base64_decode($handler->read($sessionId), true),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $payload['value'][0] = $payload['value'][0] === 'A'
            ? 'B'
            : 'A';

        $handler->write(
            $sessionId,
            base64_encode(
                json_encode($payload, JSON_THROW_ON_ERROR)
            )
        );

        $restored = $this->makeEncryptedStore(
            $handler,
            $sessionId
        );

        $restored->start();

        $this->assertFalse(
            $restored->has('access_token')
        );

        $this->assertFalse(
            $restored->has('refresh_token')
        );

        $this->assertFalse(
            $restored->has('auth_id')
        );

        $this->assertNotEmpty(
            $restored->token()
        );
    }

    public function test_invalidating_encrypted_session_removes_old_payload(): void
    {
        $handler = $this->makeSessionHandler();

        $sessionId = Str::random(40);

        $session = $this->makeEncryptedStore(
            $handler,
            $sessionId
        );

        $session->start();

        $session->put([
            'access_token' => self::ACCESS_TOKEN,
            'refresh_token' => self::REFRESH_TOKEN,
            'auth_id' => self::IDENTITY,
        ]);

        $session->save();

        $this->assertNotEmpty(
            $handler->read($sessionId)
        );

        $session->invalidate();

        $session->regenerateToken();

        $session->save();

        $this->assertNotSame(
            $sessionId,
            $session->getId()
        );

        $this->assertEmpty(
            $handler->read($sessionId)
        );

        $restored = $this->makeEncryptedStore(
            $handler,
            $session->getId()
        );

        $restored->start();

        $this->assertFalse(
            $restored->has('access_token')
        );

        $this->assertFalse(
            $restored->has('refresh_token')
        );

        $this->assertFalse(
            $restored->has('auth_id')
        );

        $this->assertNotEmpty(
            $restored->token()
        );
    }
}
