# AGENTS.md — `gkcode-ok/gk-redes`

Guía de entrada para cualquier agente de IA o desarrollador que trabaje en este repositorio.

## 1. Qué es este repositorio

Paquete **Composer** (`gkcode-ok/gk-redes`, namespace `GKCode\Redes\`) que integra **Facebook** e **Instagram Business** mediante OAuth 2.0 y Meta Graph API: conexiones, publicación y bandeja de mensajes. Backend Laravel (10–12) y frontend Vue 3 + Vuetify 3.

**No es una aplicación.** No existen `artisan`, `package.json` ni `vite.config.js` propios. Lo consumen proyectos anfitriones basados en GK-Code (por ejemplo `nexora-estudio`), que aportan la base (`BaseController`, `ModelGeneral`, middlewares, layout y componentes Vue compartidos). Toda decisión debe preservar ese contrato.

> Las reglas del proyecto anfitrión (multiempresa, menús, `plexora:security-audit`, módulos `System`) **no se aplican aquí tal cual**. Este paquete solo cumple lo que declaran estas guías; el anfitrión valida su propio perímetro al integrarlo.

## 2. Mapa del repositorio

| Ruta | Contenido |
| :--- | :--- |
| `src/RedesServiceProvider.php` | Registro de config, rutas, migraciones y fallback `services.facebook` |
| `src/Controllers/` | `SocialConnectionController` (CRUD, mensajes, publicación), `SocialOAuthController` (OAuth) |
| `src/Models/` | `SocialConnection` |
| `src/Services/` | `MetaGraphService` (config, versiones Graph, timeouts, tokens) |
| `src/Enums/` | Enums cerrados del dominio (hoy vacío) |
| `config/redes.php` | Configuración publicable (`redes-config`) |
| `routes/web.php` | Rutas bajo `config('redes.route_prefix')` |
| `database/migrations/` | Migraciones del paquete (**inmutables una vez publicadas**) |
| `resources/js/components/RedesSociales/` | Componentes Vue (alias `@Redes` en el anfitrión) |
| `CHANGELOG.md`, `README.md` | Versionado y documentación de uso |
| `.agents/` | Skills y guías operativas para agentes |

## 3. Contrato con el anfitrión (no romper sin `MAJOR`)

- **PHP:** `App\Http\Controllers\BaseController`, `App\Http\Controllers\Controller`, `App\Models\ModelGeneral`; middlewares por defecto `web, auth, verified, estadoverificar, blockip, isnotclient`.
- **Frontend:** alias `@Redes`, `@GKModule/ComponentFuc.js`, `@Components/Otros/...`; propiedades globales `$gkaxios`, `$gkalert`, `$funciones`, `$estado`; componentes globales (`ContenedorIndex`, `Tabla`, `Buscador`, `Paginacion`, `TotalPag`, `Load`, `BtnCrud`, `ContenedorCrud`).
- **Superficie pública:** nombres de ruta `RedesSociales.*`, tabla `social_connections`, componentes `index.vue`, `public/PublicationSocialMenu.vue`, `PublicacionAccion/index.vue`, claves de `config/redes.php`.

Detalle en `.agents/documentacion/desarrollo/Auditoria/01-Contrato-Integracion-Host.md`.

## 4. Reglas no negociables

1. **Seguridad:** toda consulta acotada al usuario autenticado; `state` OAuth verificado con `hash_equals`; tokens y secretos nunca en logs, `metadatos` ni JSON innecesario (`user_access_token` va en `$hidden`); validaciones `exists`/`unique` acotadas por `user_id`.
2. **Arquitectura:** controladores delgados; lógica compartida de Meta en `MetaGraphService`; **no** sobreescribir `__construct()` de controladores que extienden `BaseController` (usar `app(...)`); **no** abrir transacciones manuales; **no** hardcodear valores del anfitrión (todo configurable en `config/redes.php` con defaults retrocompatibles).
3. **Vue:** 100 % `v-if`, **cero `v-show`**; no mutar props; `@refresh` y `@close` separados; limpiar timers y listeners en `onUnmounted`.
4. **Rendimiento:** todo `Http` externo con `timeout`; sin N+1 de llamadas a Meta (`Http::pool` + `Cache`); polling pausado con la pestaña oculta o inactiva.
5. **Versionado:** SemVer. `extra.branch-alias` (`dev-main` → `1.1.x-dev`) y tags Git; **nunca** `"version"` en `composer.json`. Documentar cada cambio en `CHANGELOG.md`.
6. **Migraciones:** nunca renombrar ni editar una migración publicada; los cambios de esquema van en migraciones nuevas, aditivas y reversibles.
7. **Git:** no ejecutar `commit`, `tag` ni `push` sin pedido expreso. Commits en español (Conventional Commits, ver `.github/copilot-instructions.md`).

## 5. Quality gate

**Local (este repositorio)** — ejecutar y registrar el resultado real:

```powershell
Get-ChildItem -Recurse -Filter *.php | Where-Object { $_.FullName -notmatch '\\vendor\\' } | ForEach-Object { php -l $_.FullName }
composer validate --strict
Select-String -Path (Get-ChildItem resources -Recurse -Filter *.vue).FullName -Pattern 'v-show'   # debe dar 0 coincidencias
```

**Integración (proyecto anfitrión)** — no se puede ejecutar desde aquí; declararlo *pendiente* si no se corrió: `composer update gkcode-ok/gk-redes`, `php artisan optimize:clear`, pruebas Feature con `Http::fake()`, `php artisan plexora:security-audit`, `npm run build`.

## 6. Skills y guías

Skills en `.agents/skills/`: `gk-seguridad`, `gk-calidad-codigo`, `gk-auditoria`, `gk-frontend-vue`, `gk-diagnostico`, `gk-rendimiento`, `gk-pruebas`, `gk-despliegue`, `gk-definition-of-done`, `gk-commits`.

Guías en `.agents/documentacion/desarrollo/`: `README.md`, `Pitfalls.md`, `Auditoria/`, `Backend/`, `Frontend/`. Si una implementación obliga a justificar excepciones a estas guías, probablemente está mal orientada: revisarla.
