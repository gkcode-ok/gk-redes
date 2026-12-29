<?php

namespace GKCode\Redes\Controllers;

use App\Http\Controllers\Controller;
use GKCode\Redes\Models\SocialConnection;
use GKCode\Redes\Services\MetaGraphService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class SocialOAuthController extends Controller
{
    private const REDES_OAUTH = ['facebook', 'instagram'];

    private function meta(): MetaGraphService
    {
        return app(MetaGraphService::class);
    }

    private function oauthErrorRedirect(string $red, string $msg)
    {
        return redirect($this->meta()->oauthRedirectHome() . '?oauth=error&red=' . $red . '&msg=' . $msg);
    }

    public function redirect(Request $request, string $red)
    {
        if (!in_array($red, self::REDES_OAUTH, true)) {
            abort(404);
        }

        if (!$request->user()) {
            abort(403, 'Usuario no autenticado.');
        }

        if ($red === 'instagram') {
            return $this->redirectToInstagram($request);
        }

        // Permite elegir una pagina concreta (ej. desde un selector del frontend):
        // se conserva en sesion porque el callback lo entrega Facebook sin este parametro.
        if ($request->filled('page_id')) {
            $request->session()->put('social_oauth.facebook.page_id', trim((string) $request->query('page_id')));
        }

        /** @var \Laravel\Socialite\Two\AbstractProvider $socialite */
        $socialite = Socialite::driver('facebook');
        $socialite->scopes($this->scopesForRed($red));
        $socialite->redirectUrl(route('RedesSociales.oauth.callback', ['red' => $red]));
        $socialite->with(['auth_type' => 'rerequest']);

        return $socialite->redirect();
    }

    public function callback(Request $request, string $red)
    {
        if (!in_array($red, self::REDES_OAUTH, true)) {
            abort(404);
        }

        if ($red === 'instagram') {
            return $this->handleInstagramCallback($request);
        }

        if (!$request->has('code')) {
            return $this->oauthErrorRedirect($red, 'missing_code');
        }

        $userId = optional($request->user())->id;
        if (!$userId) {
            abort(403, 'Usuario no autenticado.');
        }

        /** @var \Laravel\Socialite\Two\AbstractProvider $provider */
        $provider = Socialite::driver('facebook');
        $provider->redirectUrl(route('RedesSociales.oauth.callback', ['red' => $red]));
        try {
            $oauthUser = $provider->user();
        } catch (\Throwable $th) {
            Log::warning('Facebook OAuth token exchange failed', ['error' => $th->getMessage()]);

            return $this->oauthErrorRedirect($red, 'token_exchange');
        }

        // Registrar los permisos aprobados por Facebook ayuda a detectar consentimientos incompletos.
        Log::info('Meta OAuth approved scopes', [
            'red' => $red,
            'user_id' => $userId,
            'approved_scopes' => $oauthUser->approvedScopes ?? null,
            'requested_scopes' => $this->scopesForRed($red),
        ]);

        $longLivedToken = $oauthUser->token;
        $tokenExpiresAt = !empty($oauthUser->expiresIn) ? now()->addSeconds((int) $oauthUser->expiresIn) : null;

        $tokenExchange = $this->meta()->exchangeForLongLivedToken((string) $oauthUser->token);
        if (($tokenExchange['ok'] ?? false) === true) {
            $longLivedToken = $tokenExchange['access_token'];
            $tokenExpiresAt = !empty($tokenExchange['expires_in'])
                ? now()->addSeconds((int) $tokenExchange['expires_in'])
                : $tokenExpiresAt;
        }

        // Sigue "paging.next" para no perder paginas cuando la cuenta administra mas de 25.
        $pages = $this->meta()->fetchAllFacebookPages($longLivedToken);

        if (empty($pages)) {
            return $this->oauthErrorRedirect($red, 'no_pages');
        }

        // Si viene un "page_id" explicito (query o sesion) se prioriza esa pagina;
        // si no, se mantiene el comportamiento historico (primera pagina de la lista completa).
        $requestedPageId = trim((string) ($request->query('page_id') ?: $request->session()->pull('social_oauth.facebook.page_id', '')));
        $page = $requestedPageId !== ''
            ? collect($pages)->first(fn ($item) => (string) data_get($item, 'id') === $requestedPageId)
            : null;

        if (!$page) {
            $page = $pages[0];
        }

        $pageId = (string) ($page['id'] ?? '');
        $pageName = (string) ($page['name'] ?? 'Facebook Page');
        $pageToken = (string) ($page['access_token'] ?? '');
        $pageLink = $page['link'] ?? null;

        if ($pageToken === '' || $pageId === '') {
            return $this->oauthErrorRedirect($red, 'missing_page_token');
        }

        $this->upsertConnection([
            'user_id' => $userId,
            'red' => 'facebook',
            'nombre_conexion' => $pageName,
            'identificador' => $pageId,
            'access_token' => $pageToken,
            'user_access_token' => $longLivedToken,
            'oauth_provider' => 'facebook',
            'token_expires_at' => $tokenExpiresAt,
            'url_perfil' => $pageLink,
            'estado' => 1,
            'metadatos' => [
                // El page access token ya se guarda en access_token; no se duplica en metadatos.
                'page' => Arr::except($page, ['access_token']),
                'oauth_user_id' => $oauthUser->id,
                'oauth_user' => array_filter([
                    'id' => $oauthUser->getId(),
                    'name' => $oauthUser->getName(),
                    'email' => $oauthUser->getEmail(),
                ], fn ($value) => $value !== null && $value !== ''),
                'available_pages' => collect($pages)->pluck('name', 'id')->toArray(),
            ],
            'ultimo_sync_at' => now(),
        ]);

        return redirect($this->meta()->oauthRedirectHome());
    }

    private function redirectToInstagram(Request $request)
    {
        $credentials = $this->meta()->instagramCredentials();
        if ($credentials['client_id'] === '') {
            return $this->oauthErrorRedirect('instagram', 'missing_instagram_config');
        }

        $state = bin2hex(random_bytes(32));
        $request->session()->put('social_oauth.instagram.state', $state);

        $query = http_build_query([
            'client_id' => $credentials['client_id'],
            'redirect_uri' => $credentials['redirect'],
            'response_type' => 'code',
            'scope' => implode(',', $this->scopesForRed('instagram')),
            'state' => $state,
            'enable_fb_login' => 'false',
            'force_reauth' => 'true',
        ], '', '&', PHP_QUERY_RFC3986);

        return redirect('https://www.instagram.com/oauth/authorize?' . $query);
    }

    private function handleInstagramCallback(Request $request)
    {
        $userId = optional($request->user())->id;
        if (!$userId) {
            abort(403, 'Usuario no autenticado.');
        }

        $expectedState = (string) $request->session()->pull('social_oauth.instagram.state', '');
        $receivedState = (string) $request->query('state', '');
        if ($expectedState === '' || $receivedState === '' || !hash_equals($expectedState, $receivedState)) {
            return $this->oauthErrorRedirect('instagram', 'invalid_state');
        }

        if ($request->filled('error')) {
            return $this->oauthErrorRedirect('instagram', 'authorization_denied');
        }

        $code = trim((string) $request->query('code', ''));
        $code = (string) preg_replace('/#_$/', '', $code);
        if ($code === '') {
            return $this->oauthErrorRedirect('instagram', 'missing_code');
        }

        $credentials = $this->meta()->instagramCredentials();
        $clientId = $credentials['client_id'];
        $clientSecret = $credentials['client_secret'];
        if ($clientId === '' || $clientSecret === '') {
            return $this->oauthErrorRedirect('instagram', 'missing_instagram_config');
        }

        $timeout = $this->meta()->httpTimeout();

        $shortTokenResponse = Http::timeout($timeout)->asForm()->post('https://api.instagram.com/oauth/access_token', [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $credentials['redirect'],
            'code' => $code,
        ]);
        $shortTokenBody = $shortTokenResponse->json();
        $shortTokenData = data_get($shortTokenBody, 'data.0', $shortTokenBody);
        $shortLivedToken = (string) data_get($shortTokenData, 'access_token', '');

        if (!$shortTokenResponse->successful() || $shortLivedToken === '') {
            Log::warning('Instagram OAuth code exchange failed', [
                'http_status' => $shortTokenResponse->status(),
                'error' => data_get($shortTokenBody, 'error_message') ?? data_get($shortTokenBody, 'error.message'),
            ]);

            return $this->oauthErrorRedirect('instagram', 'token_exchange');
        }

        $longTokenResponse = Http::timeout($timeout)->get('https://graph.instagram.com/access_token', [
            'grant_type' => 'ig_exchange_token',
            'client_secret' => $clientSecret,
            'access_token' => $shortLivedToken,
        ]);
        $longTokenBody = $longTokenResponse->json();
        $accessToken = (string) data_get($longTokenBody, 'access_token', '');

        if (!$longTokenResponse->successful() || $accessToken === '') {
            Log::warning('Instagram long-lived token exchange failed', [
                'http_status' => $longTokenResponse->status(),
                'error' => data_get($longTokenBody, 'error.message') ?? data_get($longTokenBody, 'error.type'),
            ]);

            return $this->oauthErrorRedirect('instagram', 'token_exchange');
        }

        $profileResponse = Http::timeout($timeout)->get($this->meta()->instagramGraphBase() . '/me', [
            'fields' => 'user_id,username,name,account_type,profile_picture_url',
            'access_token' => $accessToken,
        ]);
        $profileBody = $profileResponse->json();
        $profile = data_get($profileBody, 'data.0', $profileBody);
        $instagramId = trim((string) (data_get($profile, 'user_id') ?: data_get($profile, 'id') ?: data_get($shortTokenData, 'user_id')));

        if (!$profileResponse->successful() || $instagramId === '') {
            Log::warning('Instagram profile lookup failed', [
                'http_status' => $profileResponse->status(),
                'response' => $profileBody,
            ]);

            return $this->oauthErrorRedirect('instagram', 'profile_lookup');
        }

        $username = trim((string) data_get($profile, 'username', ''));
        $expiresIn = data_get($longTokenBody, 'expires_in');
        $this->upsertConnection([
            'user_id' => $userId,
            'red' => 'instagram',
            'nombre_conexion' => $username !== '' ? $username : 'Instagram ' . $instagramId,
            'identificador' => $instagramId,
            'access_token' => $accessToken,
            'user_access_token' => $accessToken,
            'oauth_provider' => 'instagram',
            'token_expires_at' => $expiresIn ? now()->addSeconds((int) $expiresIn) : null,
            'url_perfil' => data_get($profile, 'profile_picture_url'),
            'estado' => 1,
            'metadatos' => [
                'instagram' => array_filter([
                    'id' => $instagramId,
                    'username' => $username,
                    'name' => data_get($profile, 'name'),
                    'account_type' => data_get($profile, 'account_type'),
                    'profile_picture_url' => data_get($profile, 'profile_picture_url'),
                ], fn ($value) => $value !== null && $value !== ''),
                'oauth_provider' => 'instagram',
                'permissions' => data_get($shortTokenData, 'permissions', []),
            ],
            'ultimo_sync_at' => now(),
        ]);

        return redirect($this->meta()->oauthRedirectHome());
    }

    private function scopesForRed(string $red): array
    {
        return match ($red) {
            'facebook' => [
                'public_profile',
                'pages_show_list',
                'pages_read_engagement',
                'pages_messaging',
                'pages_manage_engagement',
                'pages_manage_metadata',
                'pages_manage_posts',
                'business_management',
            ],
            'instagram' => [
                'instagram_business_basic',
                'instagram_business_content_publish',
                'instagram_business_manage_messages',
                'instagram_business_manage_comments',
            ],
            default => [],
        };
    }

    /**
     * Crea o actualiza la conexion respetando SoftDeletes y el indice unico
     * (user_id, red, nombre_conexion), para no fallar con SQLSTATE[23000]
     * al reconectar una cuenta eliminada o renombrada.
     */
    private function upsertConnection(array $data): SocialConnection
    {
        $existing = SocialConnection::withTrashed()
            ->where('user_id', $data['user_id'])
            ->where('red', $data['red'])
            ->where(function ($query) use ($data) {
                $query->where('identificador', $data['identificador'])
                    ->orWhere('nombre_conexion', $data['nombre_conexion']);
            })
            ->orderByRaw('identificador = ? desc', [$data['identificador']])
            ->first();

        if (!$existing) {
            return SocialConnection::create($data);
        }

        if ($existing->trashed()) {
            $existing->restore();
        }

        $existing->update($data);

        return $existing->fresh();
    }
}
