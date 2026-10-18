<?php

namespace GKCode\Redes\Controllers;

use GKCode\Redes\Models\SocialConnection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;
use App\Http\Controllers\Controller;

class SocialOAuthController extends Controller
{
    private const REDES_OAUTH = ['facebook', 'instagram', 'linkedin'];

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

        $driver = $red === 'linkedin' ? 'linkedin-openid' : 'facebook';

        /** @var \Laravel\Socialite\Two\AbstractProvider $socialite */
        $socialite = Socialite::driver($driver);
        $socialite->scopes($this->scopesForRed($red));
        $socialite->redirectUrl(route('RedesSociales.oauth.callback', ['red' => $red]));

        if ($red === 'facebook') {
            $socialite->with(['auth_type' => 'rerequest']);
        }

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
            return redirect('/home?oauth=error&red=' . $red . '&msg=missing_code');
        }

        $userId = optional($request->user())->id;
        if (!$userId) {
            abort(403, 'Usuario no autenticado.');
        }

        $driver = $red === 'linkedin' ? 'linkedin-openid' : 'facebook';

        /** @var \Laravel\Socialite\Two\AbstractProvider $provider */
        $provider = Socialite::driver($driver);
        $provider->redirectUrl(route('RedesSociales.oauth.callback', ['red' => $red]));
        try {
            $oauthUser = $provider->user();
        } catch (\Throwable $th) {
            return redirect('/home?oauth=error&red=' . $red . '&msg=token_exchange');
        }

        // Registrar los permisos aprobados por Facebook ayuda a detectar consentimientos incompletos.
        if ($red === 'facebook') {
            $approvedScopes = $oauthUser->approvedScopes ?? null;
            Log::info('Meta OAuth approved scopes', [
                'red' => $red,
                'user_id' => $userId,
                'approved_scopes' => $approvedScopes,
                'requested_scopes' => $this->scopesForRed($red),
            ]);
        }

        $longLivedToken = $oauthUser->token;
        $tokenExpiresAt = !empty($oauthUser->expiresIn) ? now()->addSeconds((int) $oauthUser->expiresIn) : null;

        if ($red === 'facebook') {
            $tokenExchange = $this->exchangeForLongLivedToken((string) $oauthUser->token);
            if (($tokenExchange['ok'] ?? false) === true) {
                $longLivedToken = $tokenExchange['access_token'];
                $tokenExpiresAt = !empty($tokenExchange['expires_in'])
                    ? now()->addSeconds((int) $tokenExchange['expires_in'])
                    : $tokenExpiresAt;
            }
        }

        if ($red === 'linkedin') {
            $linkedinId = (string) ($oauthUser->id ?? '');
            $nombre = $oauthUser->name ?: ($oauthUser->nickname ?: 'LinkedIn');
            $urn = str_starts_with($linkedinId, 'urn:li:person:') ? $linkedinId : 'urn:li:person:' . $linkedinId;

            $this->upsertConnection([
                'user_id' => $userId,
                'red' => 'linkedin',
                'nombre_conexion' => $nombre,
                'identificador' => $urn,
                'access_token' => $oauthUser->token,
                'refresh_token' => $oauthUser->refreshToken,
                'oauth_provider' => 'linkedin-openid',
                'token_expires_at' => !empty($oauthUser->expiresIn) ? now()->addSeconds((int) $oauthUser->expiresIn) : null,
                'url_perfil' => $oauthUser->user['profilePicture'] ?? null,
                'estado' => 1,
                'metadatos' => [
                    'oauth_user' => $oauthUser->user,
                ],
                'ultimo_sync_at' => now(),
            ]);

            return redirect('/home');
        }

        // FIX: antes se pedía una sola página vía Http::get() sin seguir "paging.next".
        // Si el usuario administra más de 25 páginas y la página vinculada a Instagram
        // no está en el primer lote, el flujo fallaba con "no_business_account" aunque
        // la cuenta estuviera bien vinculada. fetchAllFacebookPages() sigue la paginación.
        $pages = $this->fetchAllFacebookPages($longLivedToken);

        if (empty($pages)) {
            return redirect('/home?oauth=error&red=' . $red . '&msg=no_pages');
        }

        // FIX: antes se tomaba siempre $pages[0] sin ningún criterio. Si el usuario
        // administra más de una Página, esto podía conectar la página equivocada de
        // forma silenciosa. Como paso mínimo, si viene un "page_id" explícito en la
        // request (por ejemplo desde un selector en el frontend) se prioriza esa
        // página; si no, se mantiene el comportamiento anterior (primera página) pero
        // ahora sobre la lista COMPLETA y paginada de páginas.
        $requestedPageId = trim((string) $request->query('page_id', ''));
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

        if (empty($pageToken) || empty($pageId)) {
            return redirect('/home');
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
                'page' => $page,
                'oauth_user_id' => $oauthUser->id,
                'available_pages' => collect($pages)->pluck('name', 'id'),
            ],
            'ultimo_sync_at' => now(),
        ]);

        return redirect('/home');
    }

    private function redirectToInstagram(Request $request)
    {
        $clientId = (string) config('services.instagram.client_id');
        if ($clientId === '') {
            return redirect('/home?oauth=error&red=instagram&msg=missing_instagram_config');
        }

        $state = bin2hex(random_bytes(32));
        $request->session()->put('social_oauth.instagram.state', $state);

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => (string) config('services.instagram.redirect'),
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
            return redirect('/home?oauth=error&red=instagram&msg=invalid_state');
        }

        if ($request->filled('error')) {
            return redirect('/home?oauth=error&red=instagram&msg=authorization_denied');
        }

        $code = trim((string) $request->query('code', ''));
        $code = preg_replace('/#_$/', '', $code);
        if ($code === '') {
            return redirect('/home?oauth=error&red=instagram&msg=missing_code');
        }

        $clientId = (string) config('services.instagram.client_id');
        $clientSecret = (string) config('services.instagram.client_secret');
        if ($clientId === '' || $clientSecret === '') {
            return redirect('/home?oauth=error&red=instagram&msg=missing_instagram_config');
        }

        $redirectUri = (string) config('services.instagram.redirect');
        $shortTokenResponse = Http::asForm()->post('https://api.instagram.com/oauth/access_token', [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'grant_type' => 'authorization_code',
            'redirect_uri' => $redirectUri,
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

            return redirect('/home?oauth=error&red=instagram&msg=token_exchange');
        }

        $longTokenResponse = Http::get('https://graph.instagram.com/access_token', [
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

            return redirect('/home?oauth=error&red=instagram&msg=token_exchange');
        }

        $version = (string) config('services.instagram.graph_version', 'v25.0');
        $profileResponse = Http::get("https://graph.instagram.com/{$version}/me", [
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

            return redirect('/home?oauth=error&red=instagram&msg=profile_lookup');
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

        return redirect('/home');
    }

    /**
     * FIX: helper nuevo que reemplaza el Http::get('/me/accounts') suelto.
     * Sigue "paging.next" hasta agotar los resultados, para no perder páginas
     * cuando la cuenta administra más de 25 (límite por defecto de la Graph API).
     */
    private function fetchAllFacebookPages(string $accessToken): array
    {
        $pages = [];
        $url = 'https://graph.facebook.com/v25.0/me/accounts';
        $query = [
            'fields' => 'id,name,access_token,link,connected_instagram_account{id,username}',
            'access_token' => $accessToken,
            'limit' => 100,
        ];

        do {
            $response = Http::get($url, $query);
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
            } else {
                $next = null;
            }
        } while ($next);

        return $pages;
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
            'linkedin' => [
                'openid',
                'profile',
                'email',
                'w_member_social',
            ],
            default => [],
        };
    }

    // NOTA: se eliminaron handleInstagramCallback(), instagramIsConfigured(),
    // instagramAuthorizeUrl(), exchangeInstagramCodeForToken() y
    // exchangeInstagramLongLivedToken(). Ese bloque de código nunca se llamaba
    // (callback() siempre resuelve 'instagram' con el driver 'facebook'), y
    // apuntaba a la Instagram Basic Display API (api.instagram.com/oauth/authorize
    // con scopes user_profile,user_media), que Meta deprecó en diciembre 2024.
    // Si en el futuro necesitan el flujo "Business Login for Instagram" (sin
    // Página de Facebook), hay que reescribirlo con los scopes vigentes:
    // instagram_business_basic, instagram_business_manage_messages, etc.

    private function upsertConnection(array $data): SocialConnection
    {
        $match = [
            'user_id' => $data['user_id'],
            'red' => $data['red'],
            'identificador' => $data['identificador'],
        ];

        return SocialConnection::updateOrCreate($match, $data);
    }

    private function exchangeForLongLivedToken(string $shortLivedToken): array
    {
        $clientId = (string) config('services.facebook.client_id');
        $clientSecret = (string) config('services.facebook.client_secret');

        if ($clientId === '' || $clientSecret === '') {
            return [
                'ok' => false,
                'descripcion' => 'Faltan credenciales de Facebook en services.php.',
            ];
        }

        $response = Http::get('https://graph.facebook.com/v25.0/oauth/access_token', [
            'grant_type' => 'fb_exchange_token',
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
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
}
