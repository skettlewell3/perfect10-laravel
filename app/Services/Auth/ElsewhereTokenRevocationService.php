<?php

namespace App\Services\Auth;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ElsewhereTokenRevocationService
{
    public function revoke(Request $request): void
    {
        $encryptedToken = $request->session()->get(
            'elsewhere_oauth_refresh_token'
        );

        if ($encryptedToken === null) {
            return;
        }

        if (
            ! is_string($encryptedToken) ||
            $encryptedToken === ''
        ) {
            Log::warning(
                'Elsewhere token revocation skipped: invalid stored credential.'
            );

            return;
        }

        try {
            $refreshToken = Crypt::decryptString(
                $encryptedToken
            );
        } catch (DecryptException) {
            Log::warning(
                'Elsewhere token revocation skipped: credential decryption failed.'
            );

            return;
        }

        $baseUrl = config('elsewhere.url');
        $clientId = config('elsewhere.client_id');

        if (
            ! is_string($baseUrl) ||
            ! filter_var($baseUrl, FILTER_VALIDATE_URL) ||
            ! in_array(
                parse_url($baseUrl, PHP_URL_SCHEME),
                ['http', 'https'],
                true
            ) ||
            parse_url($baseUrl, PHP_URL_USER) !== null ||
            parse_url($baseUrl, PHP_URL_PASS) !== null ||
            ! is_string($clientId) ||
            ! Str::isUuid($clientId) ||
            $refreshToken === ''
        ) {
            Log::warning(
                'Elsewhere token revocation skipped: invalid configuration or credential.'
            );

            return;
        }

        try {
            $response = Http::asForm()
                ->acceptJson()
                ->connectTimeout(2)
                ->timeout(3)
                ->withoutRedirecting()
                ->post(
                    rtrim($baseUrl, '/').'/api/auth/revoke',
                    [
                        'client_id' => $clientId,
                        'token' => $refreshToken,
                        'token_type_hint' => 'refresh_token',
                    ]
                );
        } catch (ConnectionException) {
            Log::warning(
                'Elsewhere token revocation unavailable: connection failed.'
            );

            return;
        }

        if ($response->status() !== 200) {
            Log::warning(
                'Elsewhere token revocation request failed.',
                [
                    'status' => $response->status(),
                ]
            );
        }
    }
}
