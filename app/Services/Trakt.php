<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Trakt API client. The owner connects once with the device flow (php artisan trakt:connect); the tokens are
 * kept encrypted in settings and refreshed when they run out.
 */
class Trakt
{
    public const TOKEN_KEY = 'trakt.token';

    public function configured(): bool
    {
        return filled(config('services.trakt.client_id')) && filled(config('services.trakt.client_secret'));
    }

    public function connected(): bool
    {
        return $this->configured() && Setting::get(self::TOKEN_KEY) !== null;
    }

    /** @return array{device_code: string, user_code: string, verification_url: string, expires_in: int, interval: int} */
    public function startDeviceLogin(): array
    {
        return $this->http()->post('/oauth/device/code', ['client_id' => config('services.trakt.client_id')])->throw()->json();
    }

    /**
     * One poll of the device login: the token once the owner has entered the code, null while still waiting.
     * Throws when the code was refused or ran out.
     */
    public function pollDeviceLogin(string $deviceCode): ?array
    {
        $response = $this->http()->post('/oauth/device/token', [
            'code' => $deviceCode,
            'client_id' => config('services.trakt.client_id'),
            'client_secret' => config('services.trakt.client_secret'),
        ]);

        if ($response->status() === 400 || $response->status() === 429) {
            return null; // still waiting, or polling too fast
        }

        if (! $response->successful()) {
            throw new RuntimeException("Trakt refused the login (HTTP {$response->status()}).");
        }

        $this->storeToken($response->json());

        return $response->json();
    }

    /** GET an endpoint as the connected owner; null for 204 No Content. */
    public function get(string $path, array $query = []): ?array
    {
        $response = $this->authed()->get($path, $query);

        if ($response->status() === 401) {
            $this->refresh();
            $response = $this->authed()->get($path, $query);
        }

        $response->throw();

        return $response->status() === 204 ? null : $response->json();
    }

    /** Every page of a paginated endpoint. */
    public function all(string $path, array $query = [], int $maxPages = 50): array
    {
        $items = [];

        for ($page = 1; $page <= $maxPages; $page++) {
            $response = $this->authed()->get($path, [...$query, 'page' => $page, 'limit' => 100]);

            if ($response->status() === 401 && $page === 1) {
                $this->refresh();
                $response = $this->authed()->get($path, [...$query, 'page' => $page, 'limit' => 100]);
            }

            $response->throw();
            $items = array_merge($items, $response->json() ?? []);

            if ($page >= (int) ($response->header('X-Pagination-Page-Count') ?: 1)) {
                break;
            }
        }

        return $items;
    }

    public function disconnect(): void
    {
        Setting::forget(self::TOKEN_KEY);
    }

    private function refresh(): void
    {
        $token = Setting::get(self::TOKEN_KEY) ?? throw new RuntimeException('Trakt is not connected.');

        $response = $this->http()->post('/oauth/token', [
            'refresh_token' => $token['refresh_token'],
            'client_id' => config('services.trakt.client_id'),
            'client_secret' => config('services.trakt.client_secret'),
            'redirect_uri' => 'urn:ietf:wg:oauth:2.0:oob',
            'grant_type' => 'refresh_token',
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Trakt could not refresh the login; run php artisan trakt:connect again.');
        }

        $this->storeToken($response->json());
    }

    private function storeToken(array $token): void
    {
        Setting::put(self::TOKEN_KEY, [
            'access_token' => $token['access_token'],
            'refresh_token' => $token['refresh_token'],
            'expires_at' => now()->addSeconds((int) ($token['expires_in'] ?? 0))->toIso8601String(),
        ]);
    }

    private function authed(): PendingRequest
    {
        $token = Setting::get(self::TOKEN_KEY) ?? throw new RuntimeException('Trakt is not connected.');

        if (isset($token['expires_at']) && now()->greaterThan($token['expires_at'])) {
            $this->refresh();
            $token = Setting::get(self::TOKEN_KEY);
        }

        return $this->http()->withToken($token['access_token']);
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(config('services.trakt.base_url'))
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->withHeaders([
                'trakt-api-version' => '2',
                'trakt-api-key' => (string) config('services.trakt.client_id'),
                'User-Agent' => 'getafixx-site/1.0',
            ]);
    }
}
