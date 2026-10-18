<?php

namespace GKCode\Redes\Controllers;

use GKCode\Redes\Models\SocialConnection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Intervention\Image\Laravel\Facades\Image as InterventionImage;
use App\Http\Controllers\BaseController;
use Illuminate\Validation\Rule;

class SocialConnectionController extends BaseController
{
    protected $modelo = 'Conexion de red social';
    protected $mainModel = SocialConnection::class;

    public function index()
    {
        $campo = request()->all();
        $obj = $this->queryByUser(request());

        $obj = self::orderby($obj, $campo, 'id', 'DESC');
        $obj = self::filtro($obj, $campo);
        $obj = self::paginate($obj, $campo);

        return [
            'status' => 0,
            'descripcion' => 'Listado de conexiones sociales',
            'data' => $obj,
            'generalConfig' => SocialConnection::generalConfig('Conexiones Redes Sociales', 'mdi-share-variant'),
        ];
    }

    public static function filtro(object $obj, array $campo): object
    {
        $obj->where(function ($query) use ($campo) {
            if (!empty($campo['red'])) {
                $query->where('red', 'like', '%' . $campo['red'] . '%');
            }

            if (!empty($campo['nombre_conexion'])) {
                $query->where('nombre_conexion', 'like', '%' . $campo['nombre_conexion'] . '%');
            }

            if (!empty($campo['identificador'])) {
                $query->where('identificador', 'like', '%' . $campo['identificador'] . '%');
            }

            if (isset($campo['estado']) && $campo['estado'] !== '' && $campo['estado'] !== null) {
                $query->where('estado', (int) $campo['estado']);
            }
        });

        return $obj;
    }

    public function store(Request $request)
    {
        $payload = $this->normalizePayload($request->all());
        $userId = $this->currentUserId($request);

        $campos = Validator::make($payload, [
            'red' => ['required', 'string', Rule::in(['facebook', 'instagram', 'tiktok', 'linkedin'])],
            'nombre_conexion' => ['required', 'string', 'max:120'],
            'identificador' => [
                'nullable',
                'string',
                'max:150',
                Rule::requiredIf(($payload['red'] ?? null) === 'facebook'),
            ],
            'app_id' => ['nullable', 'string', 'max:200'],
            'app_secret' => ['nullable', 'string'],
            'access_token' => ['nullable', 'string'],
            'refresh_token' => ['nullable', 'string'],
            'webhook_url' => ['nullable', 'url', 'max:255'],
            'url_perfil' => ['nullable', 'url', 'max:255'],
            'tipo_accion_publicar' => ['required', Rule::in(['button', 'link', 'icon'])],
            'texto_accion_publicar' => ['nullable', 'string', 'max:120'],
            'enlace_accion_publicar' => ['nullable', 'url', 'max:255'],
            'estado' => ['required', 'boolean'],
            'metadatos' => ['nullable', 'array'],
            'ultimo_sync_at' => ['nullable', 'date'],
        ])->validate();

        if (($campos['red'] ?? null) === 'facebook') {
            $pageId = trim((string) ($campos['identificador'] ?? ''));
            if ($pageId === '' || strtolower($pageId) === 'me') {
                return [
                    'status' => -1,
                    'descripcion' => 'Para Facebook, identificador debe ser el PAGE_ID y no puede ser "me".',
                ];
            }
        }

        $campos['user_id'] = $userId;
        $obj = SocialConnection::create($campos);

        return [
            'status' => 0,
            'descripcion' => 'Conexion creada correctamente',
            'data' => $obj,
        ];
    }

    public function show(Request $request, string $id)
    {
        $obj = $this->queryByUser($request)->findOrFail($id);

        return [
            'status' => 0,
            'descripcion' => 'Detalle de conexion social',
            'data' => $obj,
        ];
    }

    public function update(Request $request, string $id)
    {
        $obj = $this->queryByUser($request)->findOrFail($id);

        $payload = $this->normalizePayload($request->all());

        $campos = Validator::make($payload, [
            'red' => ['required', 'string', Rule::in(['facebook', 'instagram', 'tiktok', 'linkedin'])],
            'nombre_conexion' => ['required', 'string', 'max:120'],
            'identificador' => [
                'nullable',
                'string',
                'max:150',
                Rule::requiredIf(($payload['red'] ?? null) === 'facebook'),
            ],
            'app_id' => ['nullable', 'string', 'max:200'],
            'app_secret' => ['nullable', 'string'],
            'access_token' => ['nullable', 'string'],
            'refresh_token' => ['nullable', 'string'],
            'webhook_url' => ['nullable', 'url', 'max:255'],
            'url_perfil' => ['nullable', 'url', 'max:255'],
            'tipo_accion_publicar' => ['required', Rule::in(['button', 'link', 'icon'])],
            'texto_accion_publicar' => ['nullable', 'string', 'max:120'],
            'enlace_accion_publicar' => ['nullable', 'url', 'max:255'],
            'estado' => ['required', 'boolean'],
            'metadatos' => ['nullable', 'array'],
            'ultimo_sync_at' => ['nullable', 'date'],
        ])->validate();

        if (($campos['red'] ?? null) === 'facebook') {
            $pageId = trim((string) ($campos['identificador'] ?? ''));
            if ($pageId === '' || strtolower($pageId) === 'me') {
                return [
                    'status' => -1,
                    'descripcion' => 'Para Facebook, identificador debe ser el PAGE_ID y no puede ser "me".',
                ];
            }
        }

        $obj->update($campos);

        return [
            'status' => 0,
            'descripcion' => 'Conexion actualizada correctamente',
            'data' => $obj,
        ];
    }

    public function destroy(Request $request, string $id)
    {
        $obj = $this->queryByUser($request)->findOrFail($id);
        $obj->delete();

        return [
            'status' => 0,
            'descripcion' => 'Conexion eliminada correctamente',
            'data' => $obj,
        ];
    }

    public function combo()
    {
        $data = $this->queryByUser(request())
            ->where('estado', true)
            ->orderBy('red')
            ->orderBy('nombre_conexion')
            ->get(['id', 'red', 'nombre_conexion', 'tipo_accion_publicar', 'enlace_accion_publicar']);

        return [
            'status' => 0,
            'descripcion' => 'Listado de conexiones activas',
            'data' => $data,
        ];
    }

    public function instagramMessages(Request $request): array
    {
        $conexionId = $request->query('conexion_id');

        $conexion = $this->queryByUser($request)
            ->where('red', 'instagram')
            ->where('estado', 1)
            ->when(!empty($conexionId), function ($query) use ($conexionId) {
                $query->where('id', (int) $conexionId);
            })
            ->orderByDesc('id')
            ->first();

        if (!$conexion) {
            return [
                'status' => 0,
                'descripcion' => 'Sin conexion activa de Instagram Business.',
                'data' => [],
                'meta' => [
                    'connected' => false,
                ],
            ];
        }

        $meta = $conexion->metadatos ?? [];
        $instagram = $meta['instagram'] ?? [];
        $instagramId = trim((string) ($instagram['id'] ?? $conexion->identificador));
        $pageId = trim((string) data_get($meta, 'page.id', ''));

        $conexionRefresh = $this->ensureFreshMetaConnection($conexion);
        if (($conexionRefresh['ok'] ?? false) !== true) {
            return [
                'status' => -1,
                'descripcion' => $conexionRefresh['descripcion'] ?? 'No se pudo validar la conexion de Instagram Business.',
                'data' => [],
                'meta' => [
                    'connected' => true,
                    'connection_id' => $conexion->id,
                    'instagram_id' => $instagramId,
                    'instagram_username' => $instagram['username'] ?? $conexion->nombre_conexion,
                ],
                'error' => $conexionRefresh['data'] ?? $conexionRefresh['raw'] ?? null,
            ];
        }

        $conexion = $conexionRefresh['conexion'];
        $meta = $conexion->metadatos ?? [];
        $instagram = $meta['instagram'] ?? [];
        $instagramId = trim((string) ($instagram['id'] ?? $conexion->identificador));
        $pageId = trim((string) data_get($meta, 'page.id', ''));
        // Instagram Messaging se consulta sobre el ID de la Página vinculada.
        // El token guardado en access_token es el PAGE ACCESS TOKEN obtenido de
        // /me/accounts; user_access_token se reserva para renovar la conexión.
        if ($pageId === '') {
            return [
                'status' => -1,
                'descripcion' => $conexion->oauth_provider === 'instagram'
                    ? 'La bandeja actual de GK usa Messenger Platform con PAGE_ID; para esta cuenta Instagram Login se debe integrar el endpoint de conversaciones de Instagram.'
                    : 'La conexion de Instagram no tiene configurado el PAGE_ID de Facebook.',
                'data' => [],
                'meta' => [
                    'connected' => true,
                    'connection_id' => $conexion->id,
                    'instagram_id' => $instagramId,
                ],
            ];
        }

        $response = Http::get(
            "https://graph.facebook.com/v25.0/{$pageId}/conversations",
            [
                'platform' => 'instagram',
                'fields' => 'id,updated_time,participants{id,name,username},messages{id,message,created_time,from,to}',
                'access_token' => $conexion->access_token,
            ]
        );

        $body = $response->json();

        if (!$response->successful()) {
            $errorCode = (int) data_get($body, 'error.code', 0);
            $diagnostics = $this->probeInstagramMessagingCapability((string) $instagramId, (string) $conexion->access_token, $pageId);
            $tokenDebug = $this->debugMetaToken((string) $conexion->access_token);

            return [
                'status' => -1,
                'descripcion' => $errorCode === 3
                    ? 'Meta rechazo la consulta de conversaciones de Instagram: la app no tiene capability para Instagram Messaging API (requiere App Review/Advanced Access).'
                    : 'Meta rechazo la consulta de conversaciones de Instagram.',
                'data' => [
                    'http_status' => $response->status(),
                    'error_code' => $errorCode,
                    'raw' => $body,
                    'diagnostics' => $diagnostics,
                    'token_debug' => $tokenDebug,
                ],
                'meta' => [
                    'connected' => true,
                    'connection_id' => $conexion->id,
                    'page_id' => $pageId,
                    'instagram_id' => $instagramId,
                    'instagram_username' => $instagram['username'] ?? $conexion->nombre_conexion,
                    'scope_expected' => 'pages_show_list,pages_read_engagement,pages_manage_metadata,pages_manage_posts,instagram_manage_messages',
                ],
            ];
        }

        $conversations = $this->enrichParticipantsWithProfilePic($body['data'] ?? [], (string) $conexion->access_token);

        return [
            'status' => 0,
            'descripcion' => 'Conversaciones de Instagram obtenidas correctamente.',
            'data' => $conversations,
            'paging' => $body['paging'] ?? null,
            'meta' => [
                'connected' => true,
                'connection_id' => $conexion->id,
                'page_id' => $pageId,
                'instagram_id' => $instagramId,
                'instagram_username' => $instagram['username'] ?? $conexion->nombre_conexion,
                'scope_expected' => 'pages_show_list,pages_read_engagement,pages_manage_metadata,pages_manage_posts,instagram_manage_messages',
            ],
        ];
    }

    
    private function enrichParticipantsWithProfilePic(array $conversations, string $accessToken): array
    {
        $cache = [];

        foreach ($conversations as &$conversation) {
            $participants = $conversation['participants']['data'] ?? [];

            foreach ($participants as &$participant) {
                $igsid = (string) ($participant['id'] ?? '');
                if ($igsid === '') {
                    continue;
                }

                if (!array_key_exists($igsid, $cache)) {
                    $profileResponse = Http::get("https://graph.facebook.com/v25.0/{$igsid}", [
                        'fields' => 'profile_pic',
                        'access_token' => $accessToken,
                    ]);

                    $cache[$igsid] = $profileResponse->successful()
                        ? $profileResponse->json('profile_pic')
                        : null;
                }

                $participant['profile_pic'] = $cache[$igsid];
            }
            unset($participant);

            $conversation['participants']['data'] = $participants;
        }
        unset($conversation);

        return $conversations;
    }

    public function facebookMessages(Request $request): array
    {
        $conexionId = $request->query('conexion_id');
        $conexion = $this->queryByUser($request)
            ->where('red', 'facebook')
            ->where('estado', 1)
            ->when(!empty($conexionId), fn ($query) => $query->where('id', (int) $conexionId))
            ->orderByDesc('id')
            ->first();

        if (!$conexion) {
            return [
                'status' => 0,
                'descripcion' => 'Sin conexion activa de Facebook.',
                'data' => [],
                'meta' => ['connected' => false],
            ];
        }

        $conexionRefresh = $this->ensureFreshMetaConnection($conexion);
        if (($conexionRefresh['ok'] ?? false) !== true) {
            return [
                'status' => -1,
                'descripcion' => $conexionRefresh['descripcion'] ?? 'No se pudo validar la conexion de Facebook.',
                'data' => [],
                'meta' => ['connected' => true, 'connection_id' => $conexion->id],
                'error' => $conexionRefresh['data'] ?? $conexionRefresh['raw'] ?? null,
            ];
        }

        $conexion = $conexionRefresh['conexion'];
        $pageId = trim((string) $conexion->identificador);
        if ($pageId === '' || strtolower($pageId) === 'me' || empty($conexion->access_token)) {
            return [
                'status' => -1,
                'descripcion' => 'La conexion de Facebook necesita PAGE_ID y PAGE ACCESS TOKEN.',
                'data' => [],
                'meta' => ['connected' => true, 'connection_id' => $conexion->id, 'page_id' => $pageId],
            ];
        }

        $response = Http::get("https://graph.facebook.com/v25.0/{$pageId}/conversations", [
            // FIX: profile_picture/picture{url} tampoco son subcampos válidos
            // de participants acá; se resuelven aparte igual que en Instagram
            // (mismo User Profile API, el PSID responde al mismo patrón).
            'fields' => 'id,updated_time,participants{id,name,username},messages{id,message,created_time,from,to}',
            'access_token' => $conexion->access_token,
        ]);
        $body = $response->json();

        if (!$response->successful()) {
            return [
                'status' => -1,
                'descripcion' => 'Meta rechazo la consulta de conversaciones de Facebook.',
                'data' => [
                    'http_status' => $response->status(),
                    'error_code' => (int) data_get($body, 'error.code', 0),
                    'raw' => $body,
                ],
                'meta' => ['connected' => true, 'connection_id' => $conexion->id, 'page_id' => $pageId],
            ];
        }

        return [
            'status' => 0,
            'descripcion' => 'Conversaciones de Facebook obtenidas correctamente.',
            'data' => $this->enrichParticipantsWithProfilePic($body['data'] ?? [], (string) $conexion->access_token),
            'paging' => $body['paging'] ?? null,
            'meta' => ['connected' => true, 'connection_id' => $conexion->id, 'page_id' => $pageId],
        ];
    }

    public function sendFacebookMessage(Request $request): array
    {
        return $this->sendSocialMessage($request, 'facebook');
    }

    public function sendInstagramMessage(Request $request): array
    {
        return $this->sendSocialMessage($request, 'instagram');
    }

    private function sendSocialMessage(Request $request, string $red): array
    {
        $campos = Validator::make($request->all(), [
            'conexion_id' => ['nullable', 'integer'],
            'recipient_id' => ['required', 'string', 'max:255'],
            'text' => ['required', 'string', 'max:2000'],
        ])->validate();

        $conexion = $this->queryByUser($request)
            ->where('red', $red)
            ->where('estado', 1)
            ->when(!empty($campos['conexion_id']), fn ($query) => $query->where('id', (int) $campos['conexion_id']))
            ->orderByDesc('id')
            ->first();

        if (!$conexion) {
            return [
                'status' => -1,
                'descripcion' => "No existe una conexion activa de {$red}.",
            ];
        }

        $conexionRefresh = $this->ensureFreshMetaConnection($conexion);
        if (($conexionRefresh['ok'] ?? false) !== true) {
            return [
                'status' => -1,
                'descripcion' => $conexionRefresh['descripcion'] ?? 'No se pudo validar la conexion social.',
                'error' => $conexionRefresh['data'] ?? $conexionRefresh['raw'] ?? null,
            ];
        }

        $conexion = $conexionRefresh['conexion'];
        $meta = $conexion->metadatos ?? [];
        $pageId = $red === 'facebook'
            ? trim((string) $conexion->identificador)
            : trim((string) data_get($meta, 'page.id', ''));
        $sendTargetId = $pageId;

        if ($sendTargetId === '' || strtolower($sendTargetId) === 'me' || empty($conexion->access_token)) {
            return [
                'status' => -1,
                'descripcion' => 'La conexion social necesita PAGE_ID y PAGE ACCESS TOKEN para enviar mensajes.',
            ];
        }

        $endpoint = "https://graph.facebook.com/v25.0/{$sendTargetId}/messages";

        $response = Http::asForm()->post($endpoint, [
            'recipient' => json_encode(['id' => $campos['recipient_id']], JSON_THROW_ON_ERROR),
            'message' => json_encode(['text' => trim($campos['text'])], JSON_THROW_ON_ERROR),
            'access_token' => $conexion->access_token,
        ]);

        $body = $response->json();
        if (!$response->successful() || !empty(data_get($body, 'error'))) {
            return [
                'status' => -1,
                'descripcion' => "Meta rechazo el envio del mensaje de {$red}.",
                'data' => [
                    'http_status' => $response->status(),
                    'error_code' => (int) data_get($body, 'error.code', 0),
                    'raw' => $body,
                ],
            ];
        }

        return [
            'status' => 0,
            'descripcion' => 'Mensaje enviado correctamente.',
            'data' => $body,
        ];
    }

    private function probeInstagramMessagingCapability(string $instagramId, string $accessToken, string $pageId = ''): array
    {
        try {
            $identityResponse = Http::get("https://graph.facebook.com/v25.0/{$instagramId}", [
                'fields' => 'id,username',
                'access_token' => $accessToken,
            ]);
            $identityBody = $identityResponse->json();

            $pageProbe = null;
            if ($pageId !== '') {
                $pageResponse = Http::get("https://graph.facebook.com/v25.0/{$pageId}", [
                    'fields' => 'id,name,connected_instagram_account{id,username},instagram_business_account{id,username}',
                    'access_token' => $accessToken,
                ]);

                $pageProbe = [
                    'http_status' => $pageResponse->status(),
                    'raw' => $pageResponse->json(),
                ];
            }

            return [
                'ok' => true,
                'ig_identity_probe' => [
                    'http_status' => $identityResponse->status(),
                    'raw' => $identityBody,
                ],
                'page_link_probe' => $pageProbe,
            ];
        } catch (\Throwable $th) {
            return [
                'ok' => false,
                'descripcion' => 'No se pudo ejecutar la verificacion de capacidad de mensajeria en Meta.',
                'error' => $th->getMessage(),
            ];
        }
    }

   
    public function diagnosticoToken(Request $request): array
    {
        $conexionId = $request->query('conexion_id');

        $conexion = $this->queryByUser($request)
            ->when(!empty($conexionId), function ($query) use ($conexionId) {
                $query->where('id', (int) $conexionId);
            })
            ->orderByDesc('id')
            ->first();

        if (!$conexion || empty($conexion->access_token)) {
            return [
                'status' => -1,
                'descripcion' => 'No hay una conexion con access_token para diagnosticar.',
            ];
        }

        if ($conexion->red === 'instagram' && $conexion->oauth_provider === 'instagram') {
            $version = (string) config('services.instagram.graph_version', 'v25.0');
            $profileResponse = Http::get("https://graph.instagram.com/{$version}/me", [
                'fields' => 'user_id,username',
                'access_token' => $conexion->access_token,
            ]);
            $profile = $profileResponse->json();

            if (!$profileResponse->successful()) {
                return [
                    'status' => -1,
                    'descripcion' => 'Instagram rechazo la validacion del token.',
                    'data' => [
                        'http_status' => $profileResponse->status(),
                        'raw' => $profile,
                    ],
                ];
            }

            return [
                'status' => 0,
                'descripcion' => 'Diagnostico de token de Instagram obtenido correctamente.',
                'data' => [
                    'conexion_id' => $conexion->id,
                    'red' => $conexion->red,
                    'is_valid' => true,
                    'expires_at' => $conexion->token_expires_at,
                    'scopes' => data_get($conexion->metadatos, 'permissions', []),
                    'type' => 'instagram_user',
                    'application' => null,
                    'app_id' => config('services.instagram.client_id'),
                    'raw' => $profile,
                ],
            ];
        }

        $debug = $this->debugMetaToken((string) $conexion->access_token);
        if (($debug['ok'] ?? false) !== true) {
            return [
                'status' => -1,
                'descripcion' => $debug['descripcion'] ?? 'No se pudo diagnosticar el token en Meta.',
                'data' => [
                    'http_status' => $debug['http_status'] ?? null,
                    'raw' => $debug['raw'] ?? null,
                ],
            ];
        }

        return [
            'status' => 0,
            'descripcion' => 'Diagnostico de token obtenido correctamente.',
            'data' => [
                'conexion_id' => $conexion->id,
                'red' => $conexion->red,
                'is_valid' => $debug['is_valid'] ?? null,
                'expires_at' => $debug['expires_at'] ?? null,
                'scopes' => $debug['scopes'] ?? [],
                'granular_scopes' => $debug['granular_scopes'] ?? [],
                'type' => $debug['type'] ?? null,
                'application' => $debug['application'] ?? null,
                'app_id' => $debug['app_id'] ?? null,
                'raw' => $debug['raw'] ?? null,
            ],
        ];
    }

    private function debugMetaToken(string $accessToken): array
    {
        $appId = (string) config('services.facebook.client_id');
        $appSecret = (string) config('services.facebook.client_secret');

        if ($appId === '' || $appSecret === '') {
            return [
                'ok' => false,
                'descripcion' => 'Faltan credenciales de Facebook en services.php para armar el app access token.',
            ];
        }

        $response = Http::get('https://graph.facebook.com/v25.0/debug_token', [
            'input_token' => $accessToken,
            'access_token' => $appId . '|' . $appSecret,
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

    public function publicarPrueba(Request $request)
    {
        $campos = Validator::make($request->all(), [
            'red' => ['required', Rule::in(['facebook', 'instagram', 'linkedin'])],
            'conexion_id' => ['nullable', 'integer', 'exists:social_connections,id'],
            'mensaje' => ['required', 'string', 'max:1500'],
            'enlace' => ['nullable', 'url', 'max:255'],
            'imagen_url' => ['nullable', 'url', 'max:1024'],
            'imagenes_urls' => ['nullable', 'array', 'max:10'],
            'imagenes_urls.*' => ['url', 'max:1024'],
        ])->validate();

        if ($campos['red'] === 'facebook') {
            return $this->publicarPruebaFacebook($request);
        }

        if ($campos['red'] === 'linkedin') {
            return $this->publicarPruebaLinkedIn($request, $campos);
        }

        return $this->publicarPruebaInstagram($campos);
    }

    public function publicarPruebaFacebook(Request $request)
    {
        $campos = Validator::make($request->all(), [
            'conexion_id' => ['nullable', 'integer', 'exists:social_connections,id'],
            'mensaje' => ['required', 'string', 'max:1500'],
            'enlace' => ['nullable', 'url', 'max:255'],
            'imagen_url' => ['nullable', 'url', 'max:1024'],
            'imagenes_urls' => ['nullable', 'array', 'max:10'],
            'imagenes_urls.*' => ['url', 'max:1024'],
        ])->validate();

        $conexion = $this->queryByUser($request)
            ->where('red', 'facebook')
            ->where('estado', 1)
            ->when(!empty($campos['conexion_id']), function ($query) use ($campos) {
                $query->where('id', (int) $campos['conexion_id']);
            })
            ->orderByDesc('id')
            ->first();

        if (!$conexion) {
            return [
                'status' => -1,
                'descripcion' => 'No hay una conexion activa de Facebook para publicar.',
            ];
        }

        $conexionRefresh = $this->ensureFreshMetaConnection($conexion);
        if (($conexionRefresh['ok'] ?? false) !== true) {
            return [
                'status' => -1,
                'descripcion' => $conexionRefresh['descripcion'] ?? 'No se pudo renovar la conexion de Facebook.',
                'data' => $conexionRefresh['data'] ?? null,
            ];
        }

        $conexion = $conexionRefresh['conexion'];

        if (empty($conexion->access_token)) {
            return [
                'status' => -1,
                'descripcion' => 'La conexion de Facebook no tiene access token configurado.',
                'data' => ['conexion_id' => $conexion->id],
            ];
        }

        $target = trim((string) $conexion->identificador);
        if ($target === '' || strtolower($target) === 'me') {
            return [
                'status' => -1,
                'descripcion' => 'La conexion de Facebook debe tener el PAGE_ID en identificador. El valor "me" no esta permitido.',
                'data' => ['conexion_id' => $conexion->id],
            ];
        }

        // El token guardado es un Page Access Token; no debe usarse contra /me/accounts.
        $debugResponse = Http::get(sprintf('https://graph.facebook.com/v25.0/%s', $target), [
            'fields' => 'id,name',
            'access_token' => $conexion->access_token,
        ]);
        $debugBody = $debugResponse->json();

        if (!$debugResponse->successful()) {
            return [
                'status' => -1,
                'descripcion' => 'El PAGE ACCESS TOKEN de Facebook no es valido para la pagina configurada.',
                'data' => [
                    'conexion_id' => $conexion->id,
                    'target' => $target,
                    'http_status' => $debugResponse->status(),
                    'error' => $debugBody['error']['message'] ?? 'Error desconocido',
                    'raw' => $debugBody,
                ],
            ];
        }

        $imagenesUrls = collect($campos['imagenes_urls'] ?? [])
            ->map(fn ($url) => trim((string) $url))
            ->filter()
            ->values()
            ->all();

        if (!$imagenesUrls && !empty($campos['imagen_url'])) {
            $imagenesUrls = [trim((string) $campos['imagen_url'])];
        }

        if ($imagenesUrls) {
            $photoEndpoint = sprintf('https://graph.facebook.com/v25.0/%s/photos', $target);
            $attachedMedia = [];

            foreach ($imagenesUrls as $imagenUrl) {
                $photoResponse = Http::asForm()->post($photoEndpoint, [
                    'url' => $imagenUrl,
                    'published' => 'false',
                    'access_token' => $conexion->access_token,
                ]);
                $photoBody = $photoResponse->json();

                if (!$photoResponse->successful() || empty($photoBody['id'])) {
                    return [
                        'status' => -1,
                        'descripcion' => 'Facebook rechazo una de las imagenes de la publicacion.',
                        'data' => [
                            'conexion_id' => $conexion->id,
                            'target' => $target,
                            'http_status' => $photoResponse->status(),
                            'error' => $photoBody['error']['message'] ?? 'Error desconocido',
                            'raw' => $photoBody,
                        ],
                    ];
                }

                $attachedMedia[] = ['media_fbid' => $photoBody['id']];
            }

            $endpoint = sprintf('https://graph.facebook.com/v25.0/%s/feed', $target);
            $payload = [
                'message' => $campos['mensaje'],
                'access_token' => $conexion->access_token,
            ];

            foreach ($attachedMedia as $index => $media) {
                $payload["attached_media[{$index}]"] = json_encode($media);
            }

            if (!empty($campos['enlace'])) {
                $payload['link'] = $campos['enlace'];
            }

            $response = Http::asForm()->post($endpoint, $payload);
            $body = $response->json();

            if (!$response->successful()) {
                return [
                    'status' => -1,
                    'descripcion' => 'Facebook rechazo la publicacion de prueba con imagenes.',
                    'data' => [
                        'conexion_id' => $conexion->id,
                        'target' => $target,
                        'http_status' => $response->status(),
                        'error' => $body['error']['message'] ?? 'Error desconocido',
                        'raw' => $body,
                    ],
                ];
            }

            return [
                'status' => 0,
                'descripcion' => 'Publicacion de prueba enviada a Facebook con imagenes.',
                'data' => [
                    'conexion_id' => $conexion->id,
                    'target' => $target,
                    'facebook_post_id' => $body['id'] ?? null,
                    'raw' => $body,
                ],
            ];
        }

        $endpoint = sprintf('https://graph.facebook.com/v25.0/%s/feed', $target);

        $payload = [
            'message' => $campos['mensaje'],
            'access_token' => $conexion->access_token,
        ];

        if (!empty($campos['enlace'])) {
            $payload['link'] = $campos['enlace'];
        }

        $response = Http::asForm()->post($endpoint, $payload);

        $body = $response->json();

        if (!$response->successful()) {
            return [
                'status' => -1,
                'descripcion' => 'Facebook rechazo la publicacion de prueba.',
                'data' => [
                    'conexion_id' => $conexion->id,
                    'target' => $target,
                    'http_status' => $response->status(),
                    'error' => $body['error']['message'] ?? 'Error desconocido',
                    'raw' => $body,
                ],
            ];
        }

        return [
            'status' => 0,
            'descripcion' => 'Publicacion de prueba enviada a Facebook.',
            'data' => [
                'conexion_id' => $conexion->id,
                'target' => $target,
                'facebook_post_id' => $body['id'] ?? null,
                'raw' => $body,
            ],
        ];
    }

    private function publicarPruebaInstagram(array $campos): array
    {
        $conexion = $this->queryByUser(request())
            ->where('red', 'instagram')
            ->where('estado', 1)
            ->when(!empty($campos['conexion_id']), function ($query) use ($campos) {
                $query->where('id', (int) $campos['conexion_id']);
            })
            ->orderByDesc('id')
            ->first();

        if (!$conexion) {
            $conexion = $this->queryByUser(request())
                ->where('red', 'facebook')
                ->where('estado', 1)
                ->when(!empty($campos['conexion_id']), function ($query) use ($campos) {
                    $query->where('id', (int) $campos['conexion_id']);
                })
                ->orderByDesc('id')
                ->first();
        }

        if (!$conexion) {
            return [
                'status' => -1,
                'descripcion' => 'No hay una conexion activa de Instagram para publicar.',
            ];
        }

        $conexionRefresh = $this->ensureFreshMetaConnection($conexion);
        if (($conexionRefresh['ok'] ?? false) !== true) {
            return [
                'status' => -1,
                'descripcion' => $conexionRefresh['descripcion'] ?? 'No se pudo renovar la conexion de Instagram.',
                'data' => $conexionRefresh['data'] ?? null,
            ];
        }

        $conexion = $conexionRefresh['conexion'];

        if (empty($conexion->access_token)) {
            return [
                'status' => -1,
                'descripcion' => 'La conexion de Instagram no tiene access token configurado.',
                'data' => ['conexion_id' => $conexion->id],
            ];
        }

        $instagramBusiness = $this->resolveInstagramBusinessId($conexion);
        if (!$instagramBusiness['ok']) {
            return [
                'status' => -1,
                'descripcion' => $instagramBusiness['descripcion'],
                'data' => [
                    'conexion_id' => $conexion->id,
                    'source_red' => $conexion->red,
                    'http_status' => $instagramBusiness['http_status'] ?? null,
                    'raw' => $instagramBusiness['raw'] ?? null,
                ],
            ];
        }

        $igUserId = $instagramBusiness['ig_user_id'];
        $instagramGraphVersion = (string) config('services.instagram.graph_version', 'v25.0');
        $instagramApiBase = $conexion->oauth_provider === 'instagram'
            ? "https://graph.instagram.com/{$instagramGraphVersion}"
            : 'https://graph.facebook.com/v25.0';

        $imagenesUrls = collect($campos['imagenes_urls'] ?? [])
            ->map(fn ($url) => trim((string) $url))
            ->filter()
            ->values()
            ->all();

        if (!$imagenesUrls && !empty($campos['imagen_url'])) {
            $imagenesUrls = [trim((string) $campos['imagen_url'])];
        }

        if (!$imagenesUrls) {
            return [
                'status' => -1,
                'descripcion' => 'Instagram requiere imagen_url para publicar una prueba.',
                'data' => ['conexion_id' => $conexion->id],
            ];
        }

        $instagramImages = $this->prepareInstagramImageUrls($imagenesUrls);
        if (!$instagramImages['ok']) {
            return [
                'status' => -1,
                'descripcion' => $instagramImages['descripcion'],
                'data' => [
                    'conexion_id' => $conexion->id,
                    'ig_user_id' => $igUserId,
                    'raw' => $instagramImages['raw'] ?? null,
                ],
            ];
        }

        $imagenesUrls = $instagramImages['urls'];

        $caption = (string) $campos['mensaje'];
        if (!empty($campos['enlace'])) {
            $caption .= "\n\n" . $campos['enlace'];
        }

        $mediaPayload = [
            'caption' => $caption,
            'access_token' => $conexion->access_token,
        ];

        if (count($imagenesUrls) === 1) {
            $mediaPayload['image_url'] = $imagenesUrls[0];
        } else {
            $children = [];

            foreach ($imagenesUrls as $imagenUrl) {
                $childResponse = Http::asForm()->post(sprintf('%s/%s/media', $instagramApiBase, $igUserId), [
                    'image_url' => $imagenUrl,
                    'is_carousel_item' => 'true',
                    'access_token' => $conexion->access_token,
                ]);
                $childBody = $childResponse->json();

                if (!$childResponse->successful() || empty($childBody['id'])) {
                    return [
                        'status' => -1,
                        'descripcion' => 'Instagram rechazo una de las imagenes del carrusel.',
                        'data' => [
                            'conexion_id' => $conexion->id,
                            'ig_user_id' => $igUserId,
                            'http_status' => $childResponse->status(),
                            'error' => $childBody['error']['message'] ?? 'Error desconocido',
                            'raw' => $childBody,
                        ],
                    ];
                }

                $childId = (string) $childBody['id'];
                $childReady = $this->waitForInstagramMediaReady($childId, $conexion->access_token, $instagramApiBase);
                if (!$childReady['ok']) {
                    return [
                        'status' => -1,
                        'descripcion' => $childReady['descripcion'],
                        'data' => [
                            'conexion_id' => $conexion->id,
                            'ig_user_id' => $igUserId,
                            'creation_id' => $childId,
                            'raw' => $childReady['raw'] ?? null,
                        ],
                    ];
                }

                $children[] = $childId;
            }

            $mediaPayload['media_type'] = 'CAROUSEL';
            $mediaPayload['children'] = implode(',', $children);
        }

        $createMediaResponse = Http::asForm()->post(sprintf('%s/%s/media', $instagramApiBase, $igUserId), $mediaPayload);

        $createMediaBody = $createMediaResponse->json();
        if (!$createMediaResponse->successful() || empty($createMediaBody['id'])) {
            return [
                'status' => -1,
                'descripcion' => 'Instagram rechazo la creacion del contenido.',
                'data' => [
                    'conexion_id' => $conexion->id,
                    'ig_user_id' => $igUserId,
                    'http_status' => $createMediaResponse->status(),
                    'error' => $createMediaBody['error']['message'] ?? 'Error desconocido',
                    'raw' => $createMediaBody,
                ],
            ];
        }

        $creationId = (string) $createMediaBody['id'];

        $creationReady = $this->waitForInstagramMediaReady($creationId, $conexion->access_token, $instagramApiBase);
        if (!$creationReady['ok']) {
            return [
                'status' => -1,
                'descripcion' => $creationReady['descripcion'],
                'data' => [
                    'conexion_id' => $conexion->id,
                    'ig_user_id' => $igUserId,
                    'creation_id' => $creationId,
                    'raw' => $creationReady['raw'] ?? null,
                ],
            ];
        }

        $publishResponse = Http::asForm()->post(sprintf('%s/%s/media_publish', $instagramApiBase, $igUserId), [
            'creation_id' => $creationId,
            'access_token' => $conexion->access_token,
        ]);

        $publishBody = $publishResponse->json();
        if (!$publishResponse->successful()) {
            return [
                'status' => -1,
                'descripcion' => 'Instagram rechazo la publicacion del contenido.',
                'data' => [
                    'conexion_id' => $conexion->id,
                    'ig_user_id' => $igUserId,
                    'creation_id' => $creationId,
                    'http_status' => $publishResponse->status(),
                    'error' => $publishBody['error']['message'] ?? 'Error desconocido',
                    'raw' => $publishBody,
                ],
            ];
        }

        return [
            'status' => 0,
            'descripcion' => 'Publicacion de prueba enviada a Instagram.',
            'data' => [
                'conexion_id' => $conexion->id,
                'source_red' => $conexion->red,
                'ig_user_id' => $igUserId,
                'creation_id' => $creationId,
                'instagram_media_id' => $publishBody['id'] ?? null,
                'raw' => [
                    'create_media' => $createMediaBody,
                    'publish' => $publishBody,
                ],
            ],
        ];
    }

    /**
     * Instagram procesa los contenedores de medios de forma asíncrona.
     * En carruseles, cada hijo debe estar FINISHED antes de crear el padre,
     * y el padre debe estar FINISHED antes de llamar a media_publish.
     */
    private function waitForInstagramMediaReady(string $mediaId, string $accessToken, string $apiBase): array
    {
        $endpoint = sprintf('%s/%s', $apiBase, $mediaId);
        $lastBody = null;

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $response = Http::timeout(10)->get($endpoint, [
                'fields' => 'status_code,status',
                'access_token' => $accessToken,
            ]);
            $body = $response->json();
            $lastBody = $body;

            if (!$response->successful()) {
                return [
                    'ok' => false,
                    'descripcion' => 'Instagram no pudo consultar el estado de procesamiento de la imagen.',
                    'raw' => $body,
                ];
            }

            $statusCode = strtoupper((string) ($body['status_code'] ?? ''));
            if ($statusCode === 'FINISHED' || $statusCode === '') {
                return ['ok' => true, 'raw' => $body];
            }

            if ($statusCode === 'ERROR' || $statusCode === 'EXPIRED') {
                return [
                    'ok' => false,
                    'descripcion' => 'Instagram no pudo procesar una de las imagenes de la publicacion.',
                    'raw' => $body,
                ];
            }

            usleep(500000);
        }

        return [
            'ok' => false,
            'descripcion' => 'Instagram tardo demasiado en procesar las imagenes de la publicacion.',
            'raw' => $lastBody,
        ];
    }

    /**
     * Las composiciones del sitio se generan en WebP. Instagram necesita
     * poder descargar una imagen JPEG para crear el contenedor multimedia.
     */
    private function prepareInstagramImageUrls(array $urls): array
    {
        $preparedUrls = [];

        foreach ($urls as $url) {
            if (!str_ends_with(strtolower((string) parse_url($url, PHP_URL_PATH)), '.webp')) {
                $preparedUrls[] = $url;
                continue;
            }

            $response = Http::timeout(20)->get($url);
            if (!$response->successful()) {
                return [
                    'ok' => false,
                    'descripcion' => 'No se pudo descargar una imagen para Instagram.',
                    'raw' => [
                        'url' => $url,
                        'http_status' => $response->status(),
                    ],
                ];
            }

            try {
                $image = InterventionImage::read($response->body());
                $filename = 'instagram_' . sha1($url) . '.jpg';
                $relativePath = 'social/instagram/' . $filename;
                $fullPath = public_path('images/adjuntos/' . $relativePath);
                $directory = dirname($fullPath);

                if (!is_dir($directory)) {
                    mkdir($directory, 0755, true);
                }

                if (!file_exists($fullPath)) {
                    file_put_contents($fullPath, (string) $image->toJpeg(quality: 90));
                }

                $preparedUrls[] = url('images/adjuntos/' . $relativePath);
            } catch (\Throwable $exception) {
                return [
                    'ok' => false,
                    'descripcion' => 'No se pudo convertir una imagen WebP a JPEG para Instagram.',
                    'raw' => [
                        'url' => $url,
                        'error' => $exception->getMessage(),
                    ],
                ];
            }
        }

        return [
            'ok' => true,
            'urls' => $preparedUrls,
        ];
    }

    private function publicarPruebaLinkedIn(Request $request, array $campos): array
    {
        $conexion = $this->queryByUser($request)
            ->where('red', 'linkedin')
            ->where('estado', 1)
            ->when(!empty($campos['conexion_id']), function ($query) use ($campos) {
                $query->where('id', (int) $campos['conexion_id']);
            })
            ->orderByDesc('id')
            ->first();

        if (!$conexion || empty($conexion->access_token)) {
            return ['status' => -1, 'descripcion' => 'No hay una conexion activa de LinkedIn con token para publicar.'];
        }

        $payload = [
            'author' => $conexion->identificador,
            'commentary' => $campos['mensaje'],
            'visibility' => 'PUBLIC',
            'distribution' => [
                'feedDistribution' => 'MAIN_FEED',
                'targetEntities' => [],
                'thirdPartyDistributionChannels' => [],
            ],
            'lifecycleState' => 'PUBLISHED',
            'isReshareDisabledByAuthor' => false,
        ];

        if (!empty($campos['enlace'])) {
            $payload['content'] = [
                'article' => [
                    'source' => $campos['enlace'],
                    'title' => 'Publicacion desde GK Nexora',
                ],
            ];
        }

        $response = Http::withToken($conexion->access_token)
            ->withHeaders([
                'LinkedIn-Version' => (string) config('services.linkedin-openid.version', '202601'),
                'X-Restli-Protocol-Version' => '2.0.0',
            ])
            ->post('https://api.linkedin.com/rest/posts', $payload);

        $body = $response->json();
        if (!$response->successful()) {
            return [
                'status' => -1,
                'descripcion' => 'LinkedIn rechazo la publicacion.',
                'data' => [
                    'conexion_id' => $conexion->id,
                    'http_status' => $response->status(),
                    'error' => $body['message'] ?? $body['serviceErrorCode'] ?? 'Error desconocido',
                    'raw' => $body,
                ],
            ];
        }

        return [
            'status' => 0,
            'descripcion' => 'Publicacion de prueba enviada a LinkedIn.',
            'data' => [
                'conexion_id' => $conexion->id,
                'linkedin_post_id' => $response->header('x-restli-id') ?? ($body['id'] ?? null),
                'raw' => $body,
            ],
        ];
    }

    
    private function resolveInstagramBusinessId(SocialConnection $conexion): array
    {
        $metaInstagramId = trim((string) data_get($conexion->metadatos, 'instagram.id', ''));
        if ($metaInstagramId !== '') {
            return [
                'ok' => true,
                'ig_user_id' => $metaInstagramId,
            ];
        }

        if ($conexion->red === 'instagram') {
            $conexionId = trim((string) $conexion->identificador);
            if ($conexionId !== '') {
                return [
                    'ok' => true,
                    'ig_user_id' => $conexionId,
                ];
            }
        }

        $pageId = trim((string) ($conexion->red === 'facebook' ? $conexion->identificador : data_get($conexion->metadatos, 'page.id', '')));
        if ($pageId === '') {
            return [
                'ok' => false,
                'descripcion' => 'No se pudo determinar la pagina de Facebook para resolver la cuenta de Instagram.',
            ];
        }

        $response = Http::get(sprintf('https://graph.facebook.com/v25.0/%s', $pageId), [
            'fields' => 'instagram_business_account,connected_instagram_account',
            'access_token' => $conexion->access_token,
        ]);

        $body = $response->json();
        if (!$response->successful()) {
            return [
                'ok' => false,
                'descripcion' => 'No se pudo consultar la pagina para obtener la cuenta de Instagram Business.',
                'http_status' => $response->status(),
                'raw' => $body,
            ];
        }

        $igUserId = trim((string) (data_get($body, 'instagram_business_account.id') ?: data_get($body, 'connected_instagram_account.id') ?: ''));
        if ($igUserId === '') {
            return [
                'ok' => false,
                'descripcion' => 'La pagina de Facebook no tiene una cuenta de Instagram Business vinculada.',
                'raw' => $body,
            ];
        }

        return [
            'ok' => true,
            'ig_user_id' => $igUserId,
        ];
    }

    private function ensureFreshMetaConnection(SocialConnection $conexion): array
    {
        if (!in_array($conexion->red, ['facebook', 'instagram'], true)) {
            return [
                'ok' => true,
                'conexion' => $conexion,
            ];
        }

        if ($conexion->red === 'instagram' && $conexion->oauth_provider === 'instagram') {
            $shouldRefreshInstagram = empty($conexion->access_token)
                || empty($conexion->token_expires_at)
                || $conexion->token_expires_at->lessThanOrEqualTo(now()->addDays(10));

            if (!$shouldRefreshInstagram) {
                return [
                    'ok' => true,
                    'conexion' => $conexion,
                ];
            }

            if (empty($conexion->access_token)) {
                return [
                    'ok' => false,
                    'descripcion' => 'La conexion de Instagram no tiene access token para renovacion.',
                ];
            }

            $refresh = $this->refreshInstagramLongLivedToken((string) $conexion->access_token);
            if (($refresh['ok'] ?? false) !== true) {
                return [
                    'ok' => false,
                    'descripcion' => $refresh['descripcion'] ?? 'No se pudo renovar el token de Instagram.',
                    'data' => $refresh['raw'] ?? null,
                ];
            }

            $conexion->update([
                'access_token' => $refresh['access_token'],
                'user_access_token' => $refresh['access_token'],
                'token_expires_at' => !empty($refresh['expires_in']) ? now()->addSeconds((int) $refresh['expires_in']) : $conexion->token_expires_at,
                'ultimo_sync_at' => now(),
            ]);

            return [
                'ok' => true,
                'conexion' => $conexion->fresh(),
            ];
        }

        $shouldRefresh = empty($conexion->access_token)
            || empty($conexion->token_expires_at)
            || $conexion->token_expires_at->lessThanOrEqualTo(now()->addDays(10));

        if (!$shouldRefresh) {
            return [
                'ok' => true,
                'conexion' => $conexion,
            ];
        }

        if (empty($conexion->user_access_token)) {
            return [
                'ok' => false,
                'descripcion' => 'La conexion de Meta necesita una nueva autorizacion OAuth porque no hay token de usuario guardado.',
            ];
        }

        $exchange = $this->exchangeForLongLivedToken((string) $conexion->user_access_token);
        if (($exchange['ok'] ?? false) !== true) {
            return [
                'ok' => false,
                'descripcion' => $exchange['descripcion'] ?? 'No se pudo renovar el token de Meta.',
                'data' => $exchange['raw'] ?? null,
            ];
        }

        $accounts = collect($this->fetchAllFacebookPages($exchange['access_token']));

        if ($accounts->isEmpty()) {
            return [
                'ok' => false,
                'descripcion' => 'No se pudieron listar las paginas de Facebook para renovar la conexion.',
            ];
        }

        $page = $this->resolveMetaPageFromAccounts($conexion, $accounts);
        if (!$page) {
            return [
                'ok' => false,
                'descripcion' => 'No se encontro la pagina vinculada para renovar la conexion.',
            ];
        }

        $pageToken = trim((string) data_get($page, 'access_token', ''));
        if ($pageToken === '') {
            return [
                'ok' => false,
                'descripcion' => 'No se pudo obtener el page access token durante la renovacion.',
            ];
        }

        $meta = $conexion->metadatos ?? [];
        $meta['page'] = [
            'id' => data_get($page, 'id'),
            'name' => data_get($page, 'name'),
        ];
        $meta['oauth_refresh_at'] = now()->toIso8601String();
        $meta['oauth_user_id'] = data_get($meta, 'oauth_user_id');

        if ($conexion->red === 'instagram') {
            $instagramAccount = data_get($page, 'connected_instagram_account');
            if (is_array($instagramAccount)) {
                $meta['instagram'] = $instagramAccount;
            }
        }

        $conexion->update([
            'access_token' => $pageToken,
            'user_access_token' => $exchange['access_token'],
            'token_expires_at' => !empty($exchange['expires_in']) ? now()->addSeconds((int) $exchange['expires_in']) : $conexion->token_expires_at,
            'metadatos' => $meta,
            'ultimo_sync_at' => now(),
        ]);

        return [
            'ok' => true,
            'conexion' => $conexion->fresh(),
        ];
    }

    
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
                break;
            }

            $pages = array_merge($pages, $body['data'] ?? []);

            $next = $body['paging']['next'] ?? null;
            if ($next) {
                $url = $next;
                $query = [];
            } else {
                $next = null;
            }
        } while ($next);

        return $pages;
    }

    private function resolveMetaPageFromAccounts(SocialConnection $conexion, \Illuminate\Support\Collection $accounts)
    {
        if ($conexion->red === 'facebook') {
            $targetId = trim((string) $conexion->identificador);
            return $accounts->first(function ($page) use ($targetId) {
                return (string) data_get($page, 'id') === $targetId;
            });
        }

        $targetPageId = trim((string) data_get($conexion->metadatos, 'page.id', ''));
        $targetInstagramId = trim((string) $conexion->identificador);

        $page = $accounts->first(function ($item) use ($targetPageId) {
            return $targetPageId !== '' && (string) data_get($item, 'id') === $targetPageId;
        });

        if ($page) {
            return $page;
        }

        $page = $accounts->first(function ($item) use ($targetInstagramId) {
            return (string) data_get($item, 'connected_instagram_account.id') === $targetInstagramId;
        });

        if ($page) {
            return $page;
        }

        return $accounts->first(function ($item) {
            return !empty(data_get($item, 'connected_instagram_account.id'));
        });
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

    private function refreshInstagramLongLivedToken(string $accessToken): array
    {
        $response = Http::get('https://graph.instagram.com/refresh_access_token', [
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

    public function desconectar(Request $request, string $id): array
    {
        $obj = $this->queryByUser($request)->findOrFail($id);

        $obj->update([
            'estado' => 0,
            'access_token' => null,
            'refresh_token' => null,
            'token_expires_at' => null,
            'ultimo_sync_at' => now(),
        ]);

        return [
            'status' => 0,
            'descripcion' => 'Conexion desconectada correctamente.',
            'data' => $obj->fresh(),
        ];
    }

    private function normalizePayload(array $payload): array
    {
        if (array_key_exists('metadatos', $payload) && is_string($payload['metadatos'])) {
            $decoded = json_decode($payload['metadatos'], true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $payload['metadatos'] = $decoded;
            }
        }

        return $payload;
    }

    private function currentUserId(Request $request): int
    {
        $userId = (int) optional($request->user())->id;
        if ($userId <= 0) {
            abort(403, 'Usuario no autenticado.');
        }

        return $userId;
    }

    private function queryByUser(Request $request)
    {
        return SocialConnection::query()->where('user_id', $this->currentUserId($request));
    }
}
