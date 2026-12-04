<?php

use App\Http\Middleware\EnsureElsewhereAuthenticated;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$mode = $argv[1];
$directory = $argv[2];
$sessionId = $argv[3];

$authId = '11111111-1111-4111-8111-111111111111';
$clientId = '22222222-2222-4222-8222-222222222222';
$elsewhereUrl = 'https://elsewhere.example.test';

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';

$kernel = $app->make(Kernel::class);

$kernel->bootstrap();

config()->set([
    'session.driver' => 'file',
    'session.files' => $directory.'/sessions',
    'session.cookie' => 'concurrency_test_session',
    'session.lifetime' => 4320,
    'session.encrypt' => false,
    'session.lottery' => [0, 100],
    'session.block' => true,
    'session.block_store' => 'file',
    'session.block_lock_seconds' => 120,
    'session.block_wait_seconds' => 15,

    'cache.default' => 'array',
    'cache.stores.file.path' => $directory.'/cache',
    'cache.stores.file.lock_path' => $directory.'/cache',

    'elsewhere.url' => $elsewhereUrl,
    'elsewhere.client_id' => $clientId,

    'database.default' => 'sqlite',
    'database.connections.sqlite.database' => ':memory:',
    'database.connections.sqlite.url' => null,
]);

Http::preventStrayRequests();

if ($mode === 'seed') {
    $session = app('session')->driver();

    $session->setId($sessionId);
    $session->start();

    $session->put([
        'elsewhere_auth_id' => $authId,
        'elsewhere_oauth_access_token' => Crypt::encryptString(
            'original-access-token'
        ),
        'elsewhere_oauth_refresh_token' => Crypt::encryptString(
            'original-refresh-token'
        ),
        'elsewhere_oauth_expires_at' => now()
            ->subMinute()
            ->timestamp,
        'elsewhere_membership_verified_at' => null,
        'perfect10_last_meaningful_activity_at' => now()
            ->timestamp,
    ]);

    $session->save();

    echo json_encode([
        'seeded' => true,
    ], JSON_THROW_ON_ERROR);

    exit(0);
}

if ($mode === 'inspect') {
    $session = app('session')->driver();

    $session->setId($sessionId);
    $session->start();

    echo json_encode([
        'identity_preserved' => $session->get(
            'elsewhere_auth_id'
        ) === $authId,
        'access_token_replaced' => Crypt::decryptString(
            $session->get('elsewhere_oauth_access_token')
        ) === 'replacement-access-token',
        'refresh_token_replaced' => Crypt::decryptString(
            $session->get('elsewhere_oauth_refresh_token')
        ) === 'replacement-refresh-token',
        'token_not_expired' => $session->get(
            'elsewhere_oauth_expires_at'
        ) > now()->timestamp,
    ], JSON_THROW_ON_ERROR);

    exit(0);
}

Http::fake([
    $elsewhereUrl.'/oauth/token' => function ($request) use (
        $directory,
        $mode
    ) {
        file_put_contents(
            $directory.'/refresh.log',
            $mode.PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        if (
            $mode !== 'first' ||
            $request['refresh_token'] !== 'original-refresh-token'
        ) {
            return Http::response([
                'error' => 'invalid_grant',
            ], 400);
        }

        touch($directory.'/refresh-started');

        $deadline = microtime(true) + 20;

        while (! is_file($directory.'/second-contending')) {
            if (microtime(true) >= $deadline) {
                throw new RuntimeException(
                    'Second process did not reach session contention.'
                );
            }

            usleep(50_000);
        }

        /*
         * Give the second process an opportunity to enter
         * Laravel's session lock acquisition loop.
         */
        usleep(500_000);

        return Http::response([
            'access_token' => 'replacement-access-token',
            'refresh_token' => 'replacement-refresh-token',
            'expires_in' => 3600,
            'token_type' => 'Bearer',
        ], 200);
    },

    $elsewhereUrl.'/api/auth/me' => function ($request) use (
        $authId,
        $directory,
        $mode
    ) {
        file_put_contents(
            $directory.'/membership.log',
            $mode.PHP_EOL,
            FILE_APPEND | LOCK_EX
        );

        if (! $request->hasHeader(
            'Authorization',
            'Bearer replacement-access-token'
        )) {
            return Http::response([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        return Http::response([
            'auth_id' => $authId,
        ], 200);
    },
]);

Route::get(
    '/__test/session-concurrency',
    function (Request $request) use ($authId) {
        $session = $request->session();

        return response()->json([
            'identity_preserved' => $session->get(
                'elsewhere_auth_id'
            ) === $authId,

            'access_token_replaced' => Crypt::decryptString(
                $session->get('elsewhere_oauth_access_token')
            ) === 'replacement-access-token',

            'refresh_token_replaced' => Crypt::decryptString(
                $session->get('elsewhere_oauth_refresh_token')
            ) === 'replacement-refresh-token',
        ]);
    }
)->middleware([
    StartSession::class,
    EnsureElsewhereAuthenticated::class,
]);

if ($mode === 'second') {
    $probe = Cache::store('file')->lock(
        'session:'.$sessionId,
        120
    );

    if ($probe->get()) {
        $probe->release();

        throw new RuntimeException(
            'Expected the first process to hold the session lock.'
        );
    }

    touch($directory.'/second-contending');
}

$request = Request::create(
    '/__test/session-concurrency',
    'GET',
    [],
    [
        'concurrency_test_session' => $sessionId,
    ],
    [],
    [
        'HTTP_ACCEPT' => 'application/json',
    ]
);

$startedAt = microtime(true);

$response = $kernel->handle($request);

$kernel->terminate($request, $response);

echo json_encode([
    'status' => $response->getStatusCode(),
    'body' => json_decode($response->getContent(), true),
    'elapsed_ms' => (int) round(
        (microtime(true) - $startedAt) * 1000
    ),
], JSON_THROW_ON_ERROR);
