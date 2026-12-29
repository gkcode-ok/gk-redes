# Guía Operativa de Desarrollo — `gkcode-ok/gk-redes`

Esta guía define cómo desarrollar y mantener el paquete **`gkcode-ok/gk-redes`** (Facebook e Instagram Business por OAuth 2.0 y Meta Graph API) para un desarrollador humano o un agente de IA.

El paquete se instala en proyectos anfitriones basados en GK-Code (por ejemplo `nexora-estudio`). Aquí no hay aplicación Laravel ni build de frontend: se escribe código que debe convivir con la base del anfitrión.

## Cómo usar esta guía

1. Leer `AGENTS.md` (raíz del repositorio).
2. Consultar la guía del área que se toca (Backend, Frontend, Auditoría).
3. Revisar `Pitfalls.md` antes de depurar.
4. Si un caso no está cubierto, seguir el patrón existente más cercano en el paquete.

## Estructura

- `Backend/01-Modelos.md`: modelos del paquete (`SocialConnection`).
- `Backend/02-Controladores.md`: controladores y contrato de respuesta.
- `Backend/03-Enums.md`: cuándo y cómo usar enums.
- `Backend/04-Services.md`: servicios (`MetaGraphService`).
- `Frontend/01-Index.md`: pantalla principal y bandeja de mensajes.
- `Frontend/02-Crud.md`: botón y formulario CRUD de conexiones.
- `Auditoria/01-Contrato-Integracion-Host.md`: contrato con el anfitrión y deuda técnica conocida.
- `Auditoria/02-Seguridad-Paquete.md`: norma Secure-by-Default del paquete.
- `Pitfalls.md`: trampas técnicas ya diagnosticadas.

## Principios operativos

- **Backend**
  - `SocialConnectionController` extiende `BaseController`; `SocialOAuthController` extiende `Controller`. No sobreescribir `__construct()`; resolver servicios con `app(MetaGraphService::class)`.
  - Sin transacciones manuales: `BaseController` las administra.
  - Todo valor configurable (prefijo de rutas, middlewares, versión de Graph API, timeout, retorno OAuth) vive en `config/redes.php` con defaults que conserven el comportamiento previo.
  - Lógica compartida con Meta en `src/Services/MetaGraphService.php`.
  - Respuestas con `status`, `descripcion` y `data`.
- **Frontend**
  - 100 % `v-if`, cero `v-show`.
  - Reutilizar componentes y helpers del anfitrión; no mutar props.
- **Seguridad**
  - Aislamiento por usuario, `state` OAuth, tokens protegidos, timeouts. Ver `Auditoria/02-Seguridad-Paquete.md`.
- **Versionado**
  - SemVer con `branch-alias` y tags Git; sin `"version"` en `composer.json`; migraciones publicadas inmutables; `CHANGELOG.md` al día.
- **Documentación**
  - Todo patrón nuevo que cambie la forma de desarrollar se documenta antes de replicarse.

## Verificación

Local: `php -l`, `composer validate --strict` y búsqueda de `v-show`. Integración: pruebas, `plexora:security-audit` y `npm run build` en el anfitrión. Ver la skill `gk-definition-of-done`.

## Regla de oro

Si una implementación nueva obliga a explicar excepciones para justificar por qué no siguió esta guía, probablemente está mal orientada y debe revisarse.
