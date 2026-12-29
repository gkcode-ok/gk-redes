---
name: gk-calidad-codigo
description: Aplicar arquitectura mantenible de paquete en gk-redes y evitar código espagueti, duplicación y código muerto. Usar al implementar, modificar o revisar código PHP o Vue del paquete.
---

# Calidad y arquitectura del paquete

Fuentes: `AGENTS.md` y `.agents/documentacion/desarrollo/Backend/` y `Frontend/`.

## Procedimiento

1. Comprender el requisito y examinar los patrones existentes antes de crear lógica nueva. Verificar si afecta la superficie pública (rutas `RedesSociales.*`, config, tabla, componentes Vue); si la rompe, es un cambio `MAJOR`.
2. Separar responsabilidades en `GKCode\Redes\`:
   - `src/Controllers/`: validar, orquestar y responder. `SocialConnectionController` extiende `BaseController`; `SocialOAuthController` extiende `Controller`.
   - `src/Services/MetaGraphService.php`: configuración (`redes.*` con respaldo en `services.*`), versiones de Graph API, timeouts y llamadas compartidas (páginas, intercambio y renovación de tokens, `debug_token`).
   - `src/Models/`: persistencia y atributos derivados. `src/Enums/`: solo conjuntos cerrados y estables.
3. **No sobreescribir `__construct()`** en controladores que extienden clases del anfitrión; resolver dependencias con `app(Clase::class)` en un helper privado. **No** usar `DB::beginTransaction()`, `commit()` ni `rollBack()`: `BaseController` administra la transacción.
4. No hardcodear valores del anfitrión (prefijo, middlewares, versión de Graph, timeouts, URL de retorno): exponerlos en `config/redes.php` con defaults que mantengan el comportamiento previo.
5. Evitar duplicación entre `store`/`update` y entre flujos Facebook/Instagram: extraer reglas y helpers privados antes de copiar bloques. Mantener funciones cohesivas y flujo explícito.
6. Nombres descriptivos en español para conceptos de negocio, camelCase, sin abreviaturas oscuras ni valores mágicos.
7. No introducir variables, imports, parámetros, ramas, archivos ni dependencias sin uso. Antes de borrar código aparentemente muerto, comprobar rutas, eventos, props/emits Vue y consumidores del anfitrión; limitar la limpieza al alcance del cambio.
8. Errores: no ocultar excepciones ni devolver éxito ante fallos de Meta; conservar causas útiles (`http_status`, `error.message`) sin registrar secretos. Mantener el contrato de respuesta `{status, descripcion, data}`.
9. Documentar en `CHANGELOG.md` los cambios visibles y en las guías los patrones nuevos. Revisar el diff y validar con `gk-pruebas`.

Si un patrón existente contradice una norma, no propagarlo: señalar el conflicto y resolverlo con el responsable.
