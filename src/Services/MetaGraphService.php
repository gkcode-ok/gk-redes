<?php

namespace GKCode\Redes\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Centraliza configuración, versiones de Graph API, timeouts y llamadas
 * compartidas por los controladores del paquete.
 */
class MetaGraphService
{
    public function facebookGraphVersion(): string
    {
        return trim((string) (config('redes.facebook.graph_version') ?: config('services.facebook.graph_version', 'v25.0'))) ?: 'v25.0';
    }

    public function instagramGraphVersion(): string
    {
        return trim((string) (config('redes.instagram.graph_version') ?: config('services.instagram.graph_version', 'v25.0'))) ?: 'v25.0';
    }

    public function facebookGraphBase(): string
    {
        return 'https://graph.facebook.com/' . $this->facebookGraphVersion();
    }

    public function instagramGraphBase(): string
    {
        return 'https://graph.instagram.com/' . $this->instagramGraphVersion();
    }

    public function httpTimeout(): int
    {
        return max(5, (int) config('redes.http_timeout', 15));
    }

    public function oauthRedirectHome(): string
    {
        return (string) config('redes.oauth_redirect_home', '/home');
    }

    public function facebookCredentials(): array
    {
        return [
            'client_id' => (string) (config('services.facebook.client_id') ?: config('redes.facebook.client_id', '')),
            'client_secret' => (string) (config('services.facebook.client_secret') ?: config('redes.facebook.client_secret', '')),
        ];
    }

    public function instagramCredentials(): array
    {
        $redirect = (string) (config('services.instagram.redirect') ?: config('redes.instagram.redirect', ''));
        if ($redirect === '') {
            $redirect = route('RedesSociales.oauth.callback', ['red' => 'instagram']);
        }

        return [
            'client_id' => (string) (config('services.instagram.client_id') ?: config('redes.instagram.client_id', '')),
            'client_secret' => (string) (config('services.instagram.client_secret') ?: config('redes.instagram.client_secret', '')),
            'redirect' => $redirect,
        ];
    }

    /**
     * Lista todas las páginas administradas por el usuario siguiendo "paging.next".
     */
    public function fetchAllFacebookPages(string $accessToken): array
    {
        $pages = [];
        $url = $this->facebookGraphBase() . '/me/accounts';
        $query = [
            'fields' => 'id,name,access_token,link,connected_instagram_account{id,username}',
            'access_token' => $accessToken,
            'limit' => 100,
        ];

        do {
            $response = Http::timeout($this->httpTimeout())->get($url, $query);
            $body = $response->json();

            if (!$response->successful()) {
                Log::warning('Fallo al listar paginas de Facebook', [
                    'http_status' => $response->status(),
                    'raw' => $body,
                ]);
                break;
            }

            $pages = array_merge($pages, $body['data'] ?? []);

            $next = $body['paging']['next'] ?? null;
            if ($next) {
                $url = $next;
                $query = []; // la URL "next" ya trae todos los parametros necesarios
            }
        } while ($next);

        return $pages;
    }

    public function exchangeForLongLivedToken(string $shortLivedToken): array
    {
        $credentials = $this->facebookCredentials();

        if ($credentials['client_id'] === '' || $credentials['client_secret'] === '') {
            return [
                'ok' => false,
                'descripcion' => 'Faltan credenciales de Facebook en services.php.',
            ];
        }

        $response = Http::timeout($this->httpTimeout())->get($this->facebookGraphBase() . '/oauth/access_token', [
            'grant_type' => 'fb_exchange_token',
            'client_id' => $credentials['client_id'],
            'client_secret' => $credentials['client_secret'],
            'fb_exchange_token' => $shortLivedToken,
        ]);

        $body = $response->json();

        if (!$response->successful() || empty($body['access_token'])) {
            return [
                'ok' => false,
                'descripcion' => $body['error']['message'] ?? 'No se pudo obtener un token de larga duración.',
                'raw' => $body,
            ];
        }

        return [
            'ok' => true,
            'access_token' => (string) $body['access_token'],
            'expires_in' => $body['expires_in'] ?? null,
        ];
    }

    public function refreshInstagramLongLivedToken(string $accessToken): array
    {
        $response = Http::timeout($this->httpTimeout())->get('https://graph.instagram.com/refresh_access_token', [
            'grant_type' => 'ig_refresh_token',
            'access_token' => $accessToken,
        ]);

        $body = $response->json();
        if (!$response->successful() || empty($body['access_token'])) {
            return [
                'ok' => false,
                'descripcion' => $body['error']['message'] ?? 'No se pudo refrescar el token de Instagram.',
                'raw' => $body,
            ];
        }

        return [
            'ok' => true,
            'access_token' => (string) $body['access_token'],
            'expires_in' => $body['expires_in'] ?? null,
        ];
    }

    public function debugMetaToken(string $accessToken): array
    {
        $credentials = $this->facebookCredentials();

        if ($credentials['client_id'] === '' || $credentials['client_secret'] === '') {
            return [
                'ok' => false,
                'descripcion' => 'Faltan credenciales de Facebook en services.php para armar el app access token.',
            ];
        }

        $response = Http::timeout($this->httpTimeout())->get($this->facebookGraphBase() . '/debug_token', [
            'input_token' => $accessToken,
            'access_token' => $credentials['client_id'] . '|' . $credentials['client_secret'],
        ]);

        $body = $response->json();
        if (!$response->successful()) {
            return [
                'ok' => false,
                'descripcion' => 'Meta rechazo la consulta de debug_token.',
                'http_status' => $response->status(),
                'raw' => $body,
            ];
        }

        $tokenData = $body['data'] ?? [];

        return [
            'ok' => true,
            'is_valid' => $tokenData['is_valid'] ?? null,
            'expires_at' => $tokenData['expires_at'] ?? null,
            'scopes' => $tokenData['scopes'] ?? [],
            'granular_scopes' => $tokenData['granular_scopes'] ?? [],
            'type' => $tokenData['type'] ?? null,
            'application' => $tokenData['application'] ?? null,
            'app_id' => $tokenData['app_id'] ?? null,
            'raw' => $tokenData,
        ];
    }
}
