---
name: gk-despliegue
description: Preparar liberaciones y versionado SemVer del paquete Composer gk-redes, migraciones seguras y actualización en proyectos anfitriones. Usar al preparar un release, cambiar esquema o definir la versión.
---

# Liberación y versionado

Fuentes: `CHANGELOG.md`, `README.md` (sección "Versionado y Releases").

## SemVer

- `PATCH`: correcciones compatibles.
- `MINOR`: funcionalidad nueva compatible (opciones de config nuevas con default, columnas nuevas nulables).
- `MAJOR`: rompe la superficie pública: rutas o nombres `RedesSociales.*`, claves de `config/redes.php`, esquema de `social_connections`, props/eventos/slots de los componentes Vue exportados, contrato con `BaseController`/`ModelGeneral`.

## `composer.json`

- Mantener `extra.branch-alias` (`dev-main` → `1.1.x-dev`; subirlo al cambiar de línea).
- Declarar todas las dependencias reales que usa `src/`.
- **Nunca** agregar `"version"`: Composer deriva la versión de los tags de Git.

## Migraciones

- No renombrar ni editar migraciones ya publicadas: rompe proyectos que las ejecutaron.
- Cambios de esquema en migraciones nuevas, aditivas, reversibles (`down()`) y probadas en base aislada. Antes de migrar tablas con datos, copia reciente de la base en el anfitrión.

## Checklist de release

1. Quality gate completo (`gk-definition-of-done`).
2. `CHANGELOG.md`: mover `[Unreleased]` a la nueva versión con fecha; actualizar enlaces.
3. `README.md` coherente con config, rutas y requisitos.
4. Tag anotado: `git tag -a vX.Y.Z -m "Release vX.Y.Z"` y `git push origin main --tags`.
5. En el anfitrión: `composer update gkcode-ok/gk-redes`, `php artisan migrate`, `php artisan optimize:clear`, recompilar assets.

No ejecutar `commit`, `tag`, `push`, migraciones de producción ni operaciones destructivas sin autorización explícita; no hacer merge directo a `main` si el flujo del equipo exige revisión.
