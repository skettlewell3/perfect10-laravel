<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\EnforcePerfect10Inactivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class Perfect10InactivityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('session.driver', 'array');
        config()->set('perfect10.inactivity_minutes', 4320);

        Route::middleware([
            'web',
            EnforcePerfect10Inactivity::class,
        ])->group(function (): void {
            Route::get('/_test/inactivity', function () {
                return response('Allowed');
            });

            Route::get('/_test/inactivity-json', function () {
                return response()->json([
                    'message' => 'Allowed',
                ]);
            });

            Route::post('/_test/inactivity-activity', function (
                Request $request
            ) {
                $request->session()->put(
                    'perfect10_last_meaningful_activity_at',
                    now()->timestamp
                );

                return response()->noContent();
            });
        });
    }

    public function test_new_session_initialises_activity(): void
    {
        $this->get('/_test/inactivity')
            ->assertOk()
            ->assertSessionHas(
                'perfect10_last_meaningful_activity_at',
                now()->timestamp
            );
    }

    public function test_recent_activity_allows_access(): void
    {
        $lastActivity = now()->subHours(71)->timestamp;

        $this->withSession([
            'perfect10_last_meaningful_activity_at' => $lastActivity,
        ])->get('/_test/inactivity')
            ->assertOk()
            ->assertSessionHas(
                'perfect10_last_meaningful_activity_at',
                $lastActivity
            );
    }

    public function test_expired_session_is_invalidated(): void
    {
        $this->withSession([
            'perfect10_last_meaningful_activity_at' => now()->subHours(73)->timestamp,
        ])->get('/_test/inactivity')
            ->assertRedirect(
                route('elsewhere.auth.redirect')
            )
            ->assertSessionMissing(
                'perfect10_last_meaningful_activity_at'
            );
    }

    public function test_exactly_seventy_two_hours_is_expired(): void
    {
        $this->withSession([
            'perfect10_last_meaningful_activity_at' => now()->subHours(72)->timestamp,
        ])->getJson('/_test/inactivity-json')
            ->assertUnauthorized()
            ->assertSessionMissing(
                'perfect10_last_meaningful_activity_at'
            );
    }

    public function test_background_get_does_not_extend_activity(): void
    {
        $lastActivity = now()->subHour()->timestamp;

        $this->withSession([
            'perfect10_last_meaningful_activity_at' => $lastActivity,
        ])->get('/_test/inactivity')
            ->assertOk()
            ->assertSessionHas(
                'perfect10_last_meaningful_activity_at',
                $lastActivity
            );
    }

    public function test_activity_endpoint_updates_timestamp(): void
    {
        $this->withSession([
            'perfect10_last_meaningful_activity_at' => now()->subHour()->timestamp,
        ])->post('/_test/inactivity-activity')
            ->assertNoContent()
            ->assertSessionHas(
                'perfect10_last_meaningful_activity_at',
                now()->timestamp
            );
    }

    public function test_expired_session_cannot_refresh_activity(): void
    {
        $this->withSession([
            'perfect10_last_meaningful_activity_at' => now()->subHours(73)->timestamp,
        ])->postJson('/_test/inactivity-activity')
            ->assertUnauthorized()
            ->assertSessionMissing(
                'perfect10_last_meaningful_activity_at'
            );
    }
}
