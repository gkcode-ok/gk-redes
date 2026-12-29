---
name: gk-frontend-vue
description: Desarrollar componentes Vue 3 y Vuetify 3 del paquete gk-redes (alias @Redes) reutilizando los componentes del anfitrión, con v-if, accesibilidad y seguridad. Usar al modificar pantallas, inbox o formularios.
---

# Frontend Vue del paquete

Fuentes: `.agents/documentacion/desarrollo/Frontend/01-Index.md` y `02-Crud.md`. Los componentes viven en `resources/js/components/RedesSociales/` y el anfitrión los consume con el alias `@Redes`; no existe build propio.

- **Reutilizar lo del anfitrión**, no reimplementarlo: `ContenedorIndex`, `ContenedorCrud`, `Tabla`, `Buscador`, `Paginacion`, `TotalPag`, `Load`, `BtnCrud`, `@Components/Otros/BtnDelete/index.vue`, `@Components/Otros/Contenedor/ButtonCrud/index.vue`, helpers de `@GKModule/ComponentFuc.js` y las propiedades globales `$gkaxios`, `$gkalert`, `$funciones`, `$estado`. No duplicar lógica HTTP ni de formato.
- **100 % `v-if`, cero `v-show`.** Ocultar no es autorizar: el servidor decide.
- **No mutar props.** Cambios hacia el padre con `emit` (`update-status`, `remove-tag`, `update-notes`). No pasar literales `{}`/`[]` en el template a props que disparan `watch`: usar constantes de `<script setup>`.
- Diálogos CRUD: `@refresh` (persistió: cierra y recarga) separado de `@close` (solo cierra). Endpoint con `props.page.split('?')[0]`.
- Envolver cargas en `try { load = true } finally { load = false }`; estados de carga, error y vacío explícitos; sin dobles envíos.
- Inbox: limpiar `setInterval` y el listener `visibilitychange` en `onUnmounted`; pausar el polling si la pestaña está oculta o `isActive` es falso; conservar estado local (estado, etiquetas, notas) entre refrescos; notificar errores solo en refresco manual para no saturar.
- Mostrar al usuario los errores OAuth (`?oauth=error&red=&msg=`) y limpiar esos parámetros con `history.replaceState`.
- Tema oscuro del inbox: mantener contraste legible en `InboxTopBar`, `ChatPanel`, `ConversationListPanel` y `ContactDetailsPanel`. Los overlays de Vuetify salen de `<style scoped>`: estilizar con slots o selectores de overlay.
- **Retrocompatibilidad:** props, eventos y slots de `index.vue`, `public/PublicationSocialMenu.vue` y `PublicacionAccion/index.vue` son API pública; renombrarlos exige `MAJOR`.
- Validar en frontend para UX y siempre en backend para seguridad. Sin variables ni componentes sin uso. La compilación (`npm run build`) se comprueba en el anfitrión.
