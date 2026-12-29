# Estándar GK-Code para el botón y el formulario CRUD del paquete

## Objetivo

Definir el patrón de `Crud/button.vue` y `Crud/crud.vue` de `RedesSociales`, que gestionan manualmente las conexiones (`/home/RedesSociales/data`).

## `Crud/button.vue`

- Usa `v-dialog` como contenedor y reutiliza `ButtonCrud` (`@Components/Otros/Contenedor/ButtonCrud/index.vue`) como activador.
- En edición con `conexion.id` y `page`, obtiene el detalle del backend antes de abrir: endpoint `${props.page.split('?')[0]}/${id}`.
- **`@refresh` y `@close` van separados:**
  - `onRefresh`: hubo persistencia → cerrar el diálogo y emitir `refresh` para recargar la tabla.
  - `onClose`: solo cerrar (cancelar), sin recargar.
- El formulario se monta con `v-if="load === false"`; **cero `v-show`**.
- Envolver la carga en `try { load = true } finally { load = false }`.

```vue
<v-dialog v-model="dialog" width="960">
  <template #activator="{ props: activatorProps }">
    <ButtonCrud :tipo="tipo" :props="activatorProps" @show="show" @new="nuevo" @limpiar="limpiar" />
  </template>

  <div v-if="load === false">
    <Crud :conexion="obj" :tipo="tipo" @refresh="onRefresh" @close="onClose" />
  </div>
</v-dialog>
```

## `Crud/crud.vue`

- Es solo el formulario: recibe `conexion` y `tipo`, mantiene un objeto local (`buildObject`) y delega la persistencia en `BtnCrud` con `page = '/home/RedesSociales/data'`.
- Campos y valores por defecto alineados con la validación del backend (`red` ∈ `facebook|instagram`, `tipo_accion_publicar` ∈ `button|link|icon`, `estado` 0/1). Para Facebook, `identificador` es el PAGE_ID y no puede ser `me`.
- Emite `refresh` al persistir y `close` al cancelar.
- Reutiliza componentes compartidos del anfitrión (`ContenedorCrud`, `BtnCrud`).
- No implementar `save*()` propio ni llamadas HTTP de escritura dentro del formulario.

## Seguridad del formulario

- El backend valida siempre (unicidad por `(user_id, red)`, URLs, longitudes); la validación visual solo mejora la experiencia.
- Hoy el formulario muestra y envía `access_token`, `app_secret` y `refresh_token` en texto plano (deuda conocida, ver `Auditoria/01-Contrato-Integracion-Host.md`). No agregar más campos sensibles ni imprimirlos en consola.
- No enviar datos innecesarios; no confiar en el formulario para autorizar.

## Antipatrones

- Cerrar el modal sin emitir `refresh` tras persistir, o emitir `refresh` al cancelar.
- Construir URLs inconsistentes con `page` (`replace('?', '')` falla con parámetros adicionales: usar `split('?')[0]`).
- Formularios con lógica HTTP, permisos y listado mezclados.
- `v-show` para ocultar campos o secciones.

## Verificación

`Select-String` de `v-show` sobre `resources/**/*.vue` (0 coincidencias) y prueba manual en el anfitrión: crear, editar, cancelar (sin recarga) y guardar (con recarga).
