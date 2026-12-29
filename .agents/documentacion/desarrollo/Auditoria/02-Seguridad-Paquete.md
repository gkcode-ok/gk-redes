# Norma Secure-by-Default del paquete `gk-redes`

## Objetivo

Reglas técnicas obligatorias de seguridad del paquete. Siguen la idea del "Triple Escudo" de GK-Code, pero expresadas para una librería: el paquete no debe debilitar el perímetro del anfitrión y debe proteger los datos que maneja (conexiones y tokens de Meta).

El anfitrión audita su propio perímetro con `php artisan plexora:security-audit`; ese comando **no existe en este repositorio**. Aquí se verifica lo descrito en esta norma y se declara como pendiente lo que corresponda al anfitrión.

---

## Escudo 1: Rutas y OAuth

- Las rutas se registran con `config('redes.route_prefix')` y `config('redes.middleware')`. Los defaults (`web, auth, verified, estadoverificar, blockip, isnotclient`) no se reducen; toda ruta nueva va dentro del grupo.
- `{red}` se valida contra la lista blanca `['facebook', 'instagram']` (`abort(404)` en otro caso).
- Sin usuario autenticado, las acciones abortan con 403.
- **Instagram:** `state` aleatorio (`random_bytes(32)`), guardado en sesión y verificado con `hash_equals` con `session()->pull()` (un solo uso).
- **Facebook:** Socialite maneja `state`; el `page_id` solicitado se conserva en sesión.
- Redirecciones de retorno solo a `config('redes.oauth_redirect_home')`, con códigos de error (`msg=`) fijos; nunca a URLs del request.
- No hay registro ni rutas públicas.

## Escudo 2: Backend y persistencia

- Herencia de `BaseController`/`ModelGeneral`; sin transacciones manuales (`DB::beginTransaction/commit/rollBack`).
- **Aislamiento por usuario:** todas las consultas parten de `queryByUser()` (`where('user_id', currentUserId())`). `findOrFail` solo sobre esa query.
- **Validación acotada:**
  ```php
  // CORRECTO
  'conexion_id' => ['nullable', 'integer', Rule::exists('social_connections', 'id')
      ->where('user_id', $this->currentUserId($request))->whereNull('deleted_at')],
  'nombre_conexion' => ['required', 'string', 'max:120',
      Rule::unique('social_connections', 'nombre_conexion')
          ->where(fn ($q) => $q->where('user_id', $userId)->where('red', $payload['red'] ?? ''))],

  // PROHIBIDO
  'conexion_id' => 'exists:social_connections,id',
  ```
- **Tokens y secretos:**
  - `user_access_token` en `$hidden` del modelo.
  - El `access_token` de página no se duplica en `metadatos` (`Arr::except($page, ['access_token'])`).
  - `desconectar()` limpia `access_token`, `user_access_token`, `refresh_token` y `token_expires_at`.
  - Nunca en logs, excepciones ni respuestas: `access_token`, `user_access_token`, `refresh_token`, `app_secret`, `client_secret`, códigos de autorización.
  - `access_token`, `app_secret` y `refresh_token` siguen visibles por el CRUD manual (deuda conocida en `01-Contrato-Integracion-Host.md`). Cifrarlos exige migración de datos.
- **Meta:** todo `Http` con `timeout`; la versión de Graph API sale de configuración.
- **Archivos:** al convertir WebP→JPEG, nombres derivados de `sha1(url)`, directorio fijo, sin rutas del usuario.

## Escudo 3: Frontend y DOM

- 100 % `v-if`, cero `v-show` en `resources/js/components/RedesSociales/`: los nodos ocultos con `v-show` siguen en el DOM y son inspeccionables.
- `v-if` no es control de acceso; la autorización es del servidor.
- No mutar props; no enviar datos sensibles innecesarios; los diálogos montan el formulario solo con `v-if="!load"`.

```vue
<!-- CORRECTO -->
<div v-if="objAcceso.modificacion && dialog"><Crud :conexion="obj" /></div>

<!-- PROHIBIDO -->
<div v-show="dialog"><Crud :conexion="obj" /></div>
```

---

## Matriz de verificación

| Control | Cómo comprobarlo localmente | Severidad |
| :--- | :--- | :--- |
| Sin `v-show` | `Select-String` sobre `resources/**/*.vue` | Media |
| Sin transacciones manuales | Buscar `DB::beginTransaction`, `DB::commit`, `DB::rollBack` en `src/` | Media |
| Sin `exists` sin scope | Buscar `'exists:` en `src/` | Alta |
| Consultas por usuario | Revisión: todo acceso a `SocialConnection` pasa por `queryByUser()` o filtra `user_id` | Crítica |
| `state` OAuth | Revisión de `redirectToInstagram` / `handleInstagramCallback` | Crítica |
| Tokens protegidos | Revisión de `$hidden`, `metadatos`, `desconectar()` y logs | Alta |
| Timeouts | Buscar `Http::` sin `timeout` en `src/` | Media |

## Ejecución

```powershell
Get-ChildItem -Recurse -Filter *.php | Where-Object { $_.FullName -notmatch '\\vendor\\' } | ForEach-Object { php -l $_.FullName }
composer validate --strict
Select-String -Path (Get-ChildItem resources -Recurse -Filter *.vue).FullName -Pattern 'v-show'
Select-String -Path (Get-ChildItem src -Recurse -Filter *.php).FullName -Pattern "DB::beginTransaction|DB::commit|DB::rollBack|'exists:"
```

Pendiente en el anfitrión: `php artisan plexora:security-audit` y pruebas de autorización y aislamiento con `Http::fake()`.
