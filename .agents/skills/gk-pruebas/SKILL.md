---
name: gk-pruebas
description: Diseñar y ejecutar verificaciones del paquete gk-redes en dos niveles - local en el repositorio e integración en el proyecto anfitrión - con casos positivos, negativos y de aislamiento. Usar al implementar o revisar cambios.
---

# Pruebas y verificación

Este repositorio **no tiene suite de pruebas ni `artisan`**. Distinguir siempre qué se ejecutó y qué queda pendiente.

## Nivel 1 — Paquete (ejecutable aquí)

```powershell
Get-ChildItem -Recurse -Filter *.php | Where-Object { $_.FullName -notmatch '\\vendor\\' } | ForEach-Object { php -l $_.FullName }
composer validate --strict
Select-String -Path (Get-ChildItem resources -Recurse -Filter *.vue).FullName -Pattern 'v-show'
Select-String -Path (Get-ChildItem src -Recurse -Filter *.php).FullName -Pattern 'DB::beginTransaction|DB::commit|DB::rollBack|exists:'
```

Resultado esperado: sin errores de sintaxis, `composer.json` válido y cero coincidencias en las búsquedas.

## Nivel 2 — Integración (en el anfitrión, p. ej. `nexora-estudio`)

1. `composer update gkcode-ok/gk-redes`, `php artisan migrate` y `php artisan optimize:clear`.
2. Pruebas Feature con `Http::fake()` y `DatabaseTransactions` que cubran:
   - OAuth Facebook e Instagram: éxito, `invalid_state`, `no_pages`, reconexión tras `SoftDeletes`.
   - Publicación en Facebook (texto, imagen, múltiples imágenes) e Instagram (simple y carrusel, WebP→JPEG, estado `FINISHED`).
   - Mensajes: Messenger Platform e Instagram Login; envío y errores de Meta.
   - Aislamiento: un usuario no puede leer, editar, publicar ni desconectar conexiones de otro.
   - Renovación de tokens: con y sin `token_expires_at`; conexiones manuales.
3. `php artisan plexora:security-audit` y `npm run build` en el anfitrión.

## Reglas

- Cubrir caso positivo, negativo y límites; para cambios de esquema, probar aplicación y reversión en una base aislada.
- Nunca usar tokens reales ni producción; preferir `Http::fake()` y datos sintéticos.
- Registrar comandos, resultados, fallos preexistentes y comprobaciones no ejecutadas con su motivo. No declarar que algo pasó si no se ejecutó, ni confundir una revisión estática con una prueba funcional.
