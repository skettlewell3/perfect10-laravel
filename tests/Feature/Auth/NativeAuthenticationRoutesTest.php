<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class NativeAuthenticationRoutesTest extends TestCase
{
    public function test_native_authentication_routes_are_not_registered(): void
    {
        $unwantedRoutes = [
            'login',
            'login.store',
            'logout',
            'register',
            'register.store',
            'password.request',
            'password.email',
            'password.reset',
            'password.update',
            'password.confirm',
            'password.confirm.store',
            'password.confirmation',
            'verification.notice',
            'verification.verify',
            'verification.send',
            'two-factor.login',
            'two-factor.login.store',
            'two-factor.enable',
            'two-factor.disable',
            'two-factor.confirm',
            'two-factor.qr-code',
            'two-factor.secret-key',
            'two-factor.recovery-codes',
            'two-factor.regenerate-recovery-codes',
            'passkey.login',
            'passkey.login-options',
            'passkey.confirm',
            'passkey.confirm-options',
            'passkey.store',
            'passkey.registration-options',
            'passkey.destroy',
            'well-known.passkeys',
            'profile.edit',
            'profile.update',
            'profile.destroy',
            'security.edit',
            'user-password.update',
            'appearance.edit',
        ];

        foreach ($unwantedRoutes as $routeName) {
            $this->assertFalse(
                Route::has($routeName),
                "Native authentication route [{$routeName}] must not be registered."
            );
        }
    }

    public function test_native_authentication_endpoints_are_not_registered(): void
    {
        $unwantedPrefixes = [
            'login',
            'logout',
            'register',
            'forgot-password',
            'reset-password',
            'email/verify',
            'email/verification-notification',
            'two-factor-challenge',
            'passkeys',
            'user',
            'settings',
            '.well-known/passkey-endpoints',
        ];

        foreach (Route::getRoutes() as $route) {
            $uri = trim($route->uri(), '/');

            foreach ($unwantedPrefixes as $prefix) {
                $this->assertFalse(
                    $uri === $prefix
                        || str_starts_with($uri, $prefix.'/'),
                    "Native authentication endpoint [{$uri}] must not be registered."
                );
            }
        }
    }

    public function test_elsewhere_authentication_routes_remain_registered(): void
    {
        $requiredRoutes = [
            'elsewhere.auth.redirect',
            'elsewhere.auth.callback',
            'elsewhere.auth.logout',
        ];

        foreach ($requiredRoutes as $routeName) {
            $this->assertTrue(
                Route::has($routeName),
                "Elsewhere authentication route [{$routeName}] must remain registered."
            );
        }
    }

    public function test_perfect10_profile_routes_remain_registered(): void
    {
        $requiredRoutes = [
            'perfect10.profile',
            'perfect10.profile.update',
            'perfect10.profile.club.store',
        ];

        foreach ($requiredRoutes as $routeName) {
            $this->assertTrue(
                Route::has($routeName),
                "Perfect10 profile route [{$routeName}] must remain registered."
            );
        }
    }
}
