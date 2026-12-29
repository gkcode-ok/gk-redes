# Estándar GK-Code para las vistas Vue del paquete

## Objetivo

Definir cómo se construyen los componentes de `resources/js/components/RedesSociales/`, consumidos por el anfitrión con el alias `@Redes`. El paquete no tiene build propio: la compilación (`npm run build`) se valida en el anfitrión.

## Estructura

| Componente | Rol |
| :--- | :--- |
| `index.vue` | Pantalla principal: ensambla tarjetas, bandeja y administración |
| `public/ClientSocialConnections.vue` | Tarjetas de conexión por red |
| `public/PublicationSocialMenu.vue` | Menú "Redes" para publicar desde otras pantallas |
| `PublicacionAccion/index.vue` | Botón/enlace/ícono que publica en las redes elegidas |
| `admin/AdminSocialSettings.vue` | Publicación de prueba y listado administrable |
| `MensajesInstagram/` | Bandeja de mensajes (Instagram y Facebook) |
| `Crud/` | Botón y formulario de conexión (ver `02-Crud.md`) |

`index.vue`, `PublicationSocialMenu.vue` y `PublicacionAccion/index.vue` son **API pública**: props, eventos y slots solo cambian con `MAJOR`.

## Reglas obligatorias

- Montar la pantalla sobre `ContenedorIndex` y componentes compartidos del anfitrión (`Buscador`, `Tabla`, `TotalPag`, `Paginacion`, `Load`).
- Usar los helpers de `@GKModule/ComponentFuc.js` y `page` con el endpoint terminado en `/data?`.
- **100 % `v-if`, cero `v-show`.** Ocultar no es autorizar; el permiso lo decide el servidor (`acceso('RedesSocialesAdmin')`, `objAcceso`).
- Dejar vacíos los slots `#cabecera` y `#main` de `ContenedorIndex`; la tabla va en `#Tabla`.
- Cargas con `try { load = true } finally { load = false }`.
- **No mutar props.** Los hijos emiten eventos (`update-status`, `remove-tag`, `update-notes`) y el padre actualiza su estado.
- Props en camelCase en el hijo y kebab-case en el template del padre (`tablaOpciones` ↔ `:tabla-opciones`).
- Sin literales `{}`/`[]` mutables en el template para props observadas; usar constantes.
- `firstByRed(red)` prioriza la conexión activa; las tarjetas muestran "conectado" solo con `estado === 1`.
- Los errores OAuth llegan como `?oauth=error&red=&msg=`: mostrarlos con `$gkalert`/snackbar y limpiar los parámetros con `history.replaceState`.

## Bandeja de mensajes (`MensajesInstagram/`)

- Endpoints: `GET|POST {prefijo}/instagram/messages` y `{prefijo}/facebook/messages`.
- Auto-refresco cada 30 s **solo** con `isActive` y pestaña visible; limpiar `setInterval` y el listener `visibilitychange` en `onUnmounted`.
- Conservar estado local (estado, etiquetas, notas) entre refrescos; `activeConversationId` inicia en `null`.
- Errores de Meta (`status: -1`) se notifican solo en refresco manual.
- Los adjuntos aún no se envían: avisar al usuario, no ignorarlos en silencio.
- Tema oscuro: mantener contraste legible en todos los paneles.

## Estilos

- Los overlays de Vuetify (`v-select`, `v-menu`) se renderizan fuera de `<style scoped>`; usar slots o selectores de overlay.
- Selectores `:global` con el selector completo dentro del paréntesis: `:global(.v-theme--dark .mi-clase)`.

## Antipatrones

- Duplicar helpers de tabla, orden o paginación.
- Llamadas HTTP dispersas sin flujo de recarga común.
- Variables, componentes o CSS sin uso.
- Romper el contrato `/data?` del anfitrión.
- Renombrar props o eventos públicos sin cambiar de versión mayor.

## Verificación

Local: `Select-String` de `v-show` sobre `resources/**/*.vue` (debe dar 0). Anfitrión: `npm run build` y revisión manual de las interacciones.
