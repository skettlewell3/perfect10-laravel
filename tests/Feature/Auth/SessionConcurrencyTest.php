<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class SessionConcurrencyTest extends TestCase
{
    private string $directory;

    private string $sessionId;

    private string $appKey;

    /**
     * @var array<int, Process>
     */
    private array $processes = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir()
            .DIRECTORY_SEPARATOR
            .'perfect10-concurrency-'
            .Str::random(20);

        $this->sessionId = Str::random(40);

        $this->appKey = 'base64:'.base64_encode(
            random_bytes(32)
        );

        File::ensureDirectoryExists(
            $this->directory.'/sessions'
        );

        File::ensureDirectoryExists(
            $this->directory.'/cache'
        );
    }

    protected function tearDown(): void
    {
        try {
            foreach ($this->processes as $process) {
                if ($process->isRunning()) {
                    $process->stop(1);
                }
            }

            if (isset($this->directory)) {
                File::deleteDirectory($this->directory);
            }
        } finally {
            parent::tearDown();
        }
    }

    private function worker(string $mode): Process
    {
        $process = new Process(
            [
                PHP_BINARY,
                base_path(
                    'tests/Support/SessionConcurrencyWorker.php'
                ),
                $mode,
                $this->directory,
                $this->sessionId,
            ],
            base_path(),
            [
                'APP_ENV' => 'testing',
                'APP_KEY' => $this->appKey,
                'APP_DEBUG' => 'false',
                'DB_CONNECTION' => 'sqlite',
                'DB_DATABASE' => ':memory:',
                'DB_URL' => '',
                'CACHE_STORE' => 'array',
                'SESSION_DRIVER' => 'file',
                'SESSION_BLOCK' => 'true',
                'SESSION_BLOCK_STORE' => 'file',
                'SESSION_BLOCK_LOCK_SECONDS' => '120',
                'SESSION_BLOCK_WAIT_SECONDS' => '15',
                'QUEUE_CONNECTION' => 'sync',
                'MAIL_MAILER' => 'array',
            ]
        );

        $process->setTimeout(45);

        $this->processes[] = $process;

        return $process;
    }

    private function waitForMarker(
        string $marker,
        Process $process
    ): void {
        $path = $this->directory.'/'.$marker;

        $deadline = microtime(true) + 15;

        while (! is_file($path)) {
            if (! $process->isRunning()) {
                $this->fail(
                    'Worker exited before creating marker: '
                    .$marker.PHP_EOL
                    .$process->getOutput().PHP_EOL
                    .$process->getErrorOutput()
                );
            }

            if (microtime(true) >= $deadline) {
                $this->fail(
                    'Timed out waiting for marker: '.$marker
                );
            }

            usleep(50_000);
        }
    }

    private function workerResult(Process $process): array
    {
        $this->assertTrue(
            $process->isSuccessful(),
            $process->getOutput().PHP_EOL
            .$process->getErrorOutput()
        );

        $result = json_decode(
            trim($process->getOutput()),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $this->assertIsArray($result);

        return $result;
    }

    public function test_concurrent_requests_refresh_oauth_credentials_only_once(): void
    {
        /*
         * Persist an expired authenticated session.
         */
        $seed = $this->worker('seed');

        $seed->run();

        $this->assertTrue(
            $this->workerResult($seed)['seeded']
        );

        /*
         * Start the first request and wait until it
         * reaches the fake OAuth refresh endpoint.
         */
        $first = $this->worker('first');

        $first->start();

        $this->waitForMarker(
            'refresh-started',
            $first
        );

        /*
         * Start a genuinely independent process while
         * the first process still holds the session lock.
         */
        $second = $this->worker('second');

        $second->start();

        $this->waitForMarker(
            'second-contending',
            $second
        );

        $first->wait();
        $second->wait();

        $firstResult = $this->workerResult($first);
        $secondResult = $this->workerResult($second);

        foreach (
            [$firstResult, $secondResult] as $result
        ) {
            $this->assertSame(
                200,
                $result['status'],
                json_encode($result)
            );

            $this->assertTrue(
                $result['body']['identity_preserved']
            );

            $this->assertTrue(
                $result['body']['access_token_replaced']
            );

            $this->assertTrue(
                $result['body']['refresh_token_replaced']
            );
        }

        /*
         * Only the first process should refresh the
         * credentials and verify membership remotely.
         */
        $this->assertSame(
            'first',
            trim(File::get(
                $this->directory.'/refresh.log'
            ))
        );

        $this->assertSame(
            'first',
            trim(File::get(
                $this->directory.'/membership.log'
            ))
        );

        /*
         * Independently reload the persisted session
         * after both requests have finished.
         */
        $inspect = $this->worker('inspect');

        $inspect->run();

        $persisted = $this->workerResult($inspect);

        $this->assertTrue(
            $persisted['identity_preserved']
        );

        $this->assertTrue(
            $persisted['access_token_replaced']
        );

        $this->assertTrue(
            $persisted['refresh_token_replaced']
        );

        $this->assertTrue(
            $persisted['token_not_expired']
        );
    }
}
