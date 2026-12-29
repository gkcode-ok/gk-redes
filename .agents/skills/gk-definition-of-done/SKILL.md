---
name: gk-definition-of-done
description: Revisar la definición de terminado de un cambio en el paquete gk-redes, su quality gate local y las verificaciones pendientes en el anfitrión. Usar al finalizar cambios.
---

# Definición de terminado

Marcar "no aplicable" solo con justificación. No considerar cumplido lo que no se pudo comprobar.

- [ ] Requisito y alcance revisados; sin código espagueti, duplicación ni código muerto introducido (`gk-calidad-codigo`).
- [ ] Arquitectura de paquete respetada: `MetaGraphService` para lo compartido, sin `__construct()` sobreescrito, sin transacciones manuales, sin valores del anfitrión hardcodeados.
- [ ] Seguridad (`gk-seguridad`): aislamiento por `user_id`, validaciones acotadas, `state` OAuth, tokens y secretos protegidos, sin secretos en el diff ni en logs.
- [ ] Rendimiento (`gk-rendimiento`): timeouts en todo `Http`, sin N+1 a Meta, polling pausable y limpiado.
- [ ] Frontend: cero `v-show`, sin mutar props, `@refresh`/`@close` separados, API pública de componentes intacta.
- [ ] Retrocompatibilidad con el anfitrión; si hay ruptura, versión `MAJOR` documentada.
- [ ] Migraciones nuevas aditivas y reversibles; ninguna publicada fue modificada.
- [ ] `CHANGELOG.md` y `README.md` actualizados si el cambio es visible.
- [ ] Fallos preexistentes, pruebas pendientes y riesgos comunicados. Si un criterio no puede verificarse, queda *pendiente*, no aprobado.

## Quality gate local (ejecutar y registrar el resultado real)

```powershell
Get-ChildItem -Recurse -Filter *.php | Where-Object { $_.FullName -notmatch '\\vendor\\' } | ForEach-Object { php -l $_.FullName }
composer validate --strict
Select-String -Path (Get-ChildItem resources -Recurse -Filter *.vue).FullName -Pattern 'v-show'
```

Esperado: `No syntax errors detected` en cada archivo, `composer.json is valid` y cero `v-show`.

## Gate de integración (en el anfitrión; declarar *pendiente* si no se ejecutó)

`composer update gkcode-ok/gk-redes`, pruebas Feature con `Http::fake()`, `php artisan plexora:security-audit` (cero violaciones) y `npm run build` (código 0). Un resultado limpio no sustituye las pruebas de autorización y aislamiento.

Un commit o tag no es requisito salvo que la tarea lo exija.
