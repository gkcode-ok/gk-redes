<template>
  <ContenedorIndex
    comentario="Administración de conexiones sociales"
    :style="'width:100%;'"
    class="ContenedorIndex"
  >
    <template #cabecera />

    <template #icon>
      <div class="social-header-icon" aria-hidden="true">
        <v-icon size="20" color="primary">mdi-share-variant</v-icon>
      </div>
    </template>

    <template #titulo>
      <div class="social-title">
        <span class="social-title__heading">Conexiones de Redes Sociales</span>
        <span class="social-title__caption">
          Integración OAuth 2.0 con Facebook e Instagram Business
        </span>
      </div>
    </template>

    <template #botonCrear>
      <CrudButton
        v-if="objAcceso.creacion"
        :conexion="emptyConnection"
        tipo="Nuevo"
        :page="page"
        @refresh="toUpdate"
      />
    </template>

    <template #main />

    <template #Tabla>
      <div class="social-config-workspace" style="width: 100%">
        <header class="social-overview" aria-label="Resumen de canales conectados">
          <div class="social-overview__intro">
            <p class="social-overview__eyebrow">Integraciones OAuth</p>
            <h2 class="social-overview__title">Canales conectados</h2>
            <p class="social-overview__subtitle">
              Vinculá tus cuentas de Meta para publicar contenido y gestionar conversaciones desde un solo lugar.
            </p>
          </div>

          <div class="social-overview__metrics">
            <div class="kpi-chip">
              <span class="kpi-chip__label">Canales activos</span>
              <strong class="kpi-chip__value">
                <span
                  class="kpi-chip__dot"
                  :class="activeNetworksCount > 0 ? 'kpi-chip__dot--ok' : 'kpi-chip__dot--idle'"
                  aria-hidden="true"
                />
                {{ activeNetworksCount }} / {{ cards.length }}
              </strong>
            </div>

            <div class="kpi-chip">
              <span class="kpi-chip__label">Conexiones</span>
              <strong class="kpi-chip__value">{{ totalConnectionsCount }}</strong>
            </div>

            <v-btn
              size="small"
              variant="tonal"
              color="primary"
              rounded="lg"
              prepend-icon="mdi-refresh"
              :loading="load"
              @click="index"
            >
              Actualizar
            </v-btn>
          </div>
        </header>

        <ClientSocialConnections
          :cards="cards"
          :count-by-red="countByRed"
          :has-active-by-red="hasActiveByRed"
          :first-by-red="firstByRed"
          :oauth-connect="oauthConnect"
          :desconectar-conexion="solicitarDesconexion"
          :disconnecting-id="disconnectingId"
        />

        <section class="social-inbox-shell">
          <div class="social-inbox-heading">
            <div>
              <div class="social-inbox-title">Centro de mensajes</div>
              <div class="social-inbox-subtitle">
                Conversaciones de tus canales sociales
              </div>
            </div>
            <v-chip
              size="small"
              color="primary"
              variant="tonal"
              prepend-icon="mdi-message-text-outline"
              class="border-primary"
            >
              Bandeja unificada
            </v-chip>
          </div>

          <v-tabs
            v-model="activeInboxTab"
            color="primary"
            :class="`social-inbox-tabs--${activeInboxTab}`"
            class="social-inbox-tabs"
            grow
          >
            <v-tab value="instagram" prepend-icon="mdi-instagram"
              >Instagram</v-tab
            >
            <v-tab value="facebook" prepend-icon="mdi-facebook">Facebook</v-tab>
          </v-tabs>

          <v-window v-model="activeInboxTab" class="social-inbox-window">
            <v-window-item value="instagram">
              <InstagramBusinessMessages
                network="instagram"
                :instagram-connection="firstByRed('instagram')"
                :oauth-connect="oauthConnect"
                :is-active="activeInboxTab === 'instagram'"
              />
            </v-window-item>
            <v-window-item value="facebook">
              <InstagramBusinessMessages
                network="facebook"
                :instagram-connection="firstByRed('facebook')"
                :oauth-connect="oauthConnect"
                :is-active="activeInboxTab === 'facebook'"
              />
            </v-window-item>
          </v-window>
        </section>

        <AdminSocialSettings
          v-if="isAdmin"
          :publish-test="publishTest"
          :redes-publicables="redesPublicables"
          :publicar-prueba="publicarPrueba"
          :buscar="buscar"
          :filters="filters"
          :obj="obj"
          :total-pagina="totalPagina"
          :fields="fields"
          :tabla-opciones="TablaOpciones"
          :ordenby="ordenby"
          :obj-acceso="objAcceso"
          :page="page"
          :to-update="toUpdate"
          :index="index"
          :oauth-connect="oauthConnect"
          :desconectar-conexion="solicitarDesconexion"
          :pagination="pagination"
          :disconnecting-id="disconnectingId"
          :has-active-by-red="hasActiveByRed"
          @update-publish-field="updatePublishTestField"
        />
      </div>
    </template>
  </ContenedorIndex>

  <v-dialog
    v-model="disconnectDialog.open"
    max-width="460"
    :persistent="disconnectDialog.loading"
  >
    <div v-if="disconnectDialog.item" class="disconnect-dialog">
      <div class="disconnect-dialog__header">
        <div class="disconnect-dialog__icon" aria-hidden="true">
          <v-icon size="22">mdi-link-off</v-icon>
        </div>
        <div>
          <h3 class="disconnect-dialog__title">Desconectar cuenta</h3>
          <p class="disconnect-dialog__account">
            {{ disconnectDialog.item.nombre_conexion || disconnectDialog.item.red }}
          </p>
        </div>
      </div>

      <p class="disconnect-dialog__body">
        Se revocarán los tokens locales de esta conexión y dejará de publicar o sincronizar mensajes hasta que vuelvas a autorizarla con OAuth.
      </p>

      <div class="disconnect-dialog__actions">
        <v-btn
          variant="text"
          rounded="lg"
          :disabled="disconnectDialog.loading"
          @click="cancelarDesconexion"
        >
          Cancelar
        </v-btn>
        <v-btn
          color="error"
          variant="flat"
          rounded="lg"
          prepend-icon="mdi-link-off"
          :loading="disconnectDialog.loading"
          @click="confirmarDesconexion"
        >
          Sí, desconectar
        </v-btn>
      </div>
    </div>
  </v-dialog>

  <Load :load="load" />

  <v-snackbar
    v-model="snackbar.show"
    :color="snackbar.color"
    location="bottom right"
    rounded="lg"
    elevation="6"
    timeout="4000"
  >
    <div class="snackbar-content">
      <v-icon size="18">{{ snackbarIcon }}</v-icon>
      <span>{{ snackbar.text }}</span>
    </div>
    <template #actions>
      <v-btn
        icon="mdi-close"
        size="x-small"
        variant="text"
        aria-label="Cerrar notificación"
        @click="snackbar.show = false"
      />
    </template>
  </v-snackbar>
</template>

<script setup>
import { computed, onMounted, reactive, ref, getCurrentInstance } from "vue";
import {
  ordenby as ordenbyHelper,
  totalPagina as totalPaginaHelper,
  acceso as accesoHelper,
  buscar as buscarHelper,
  pagination as paginationHelper,
  toUpdate as toUpdateHelper,
  getData,
} from "@GKModule/ComponentFuc.js";

import CrudButton from "./Crud/button.vue";
import ClientSocialConnections from "./public/ClientSocialConnections.vue";
import AdminSocialSettings from "./admin/AdminSocialSettings.vue";
import InstagramBusinessMessages from "./MensajesInstagram/index.vue";

const instance = getCurrentInstance();
const proxy = instance?.proxy;
const $gkaxios = proxy?.$gkaxios;
const $funciones = proxy?.$funciones;
const $estado = proxy?.$estado;

const emptyConnection = {};
const publishTestAllowedFields = ["red", "mensaje", "enlace", "imagen_url"];

const dataContext = reactive(getData());
const obj = ref({ data: [] });
const objAcceso = reactive({});
const config = ref({});
const page = ref("/home/RedesSociales/data?");
const load = ref(false);
const activeInboxTab = ref("instagram");
const user = reactive({ tipo_id: 0 });
const isAdmin = computed(() => Number(user.tipo_id) === 1);

const snackbar = reactive({ show: false, text: "", color: "success" });
const snackbarIcon = computed(() => {
  if (snackbar.color === "error") return "mdi-alert-circle-outline";
  if (snackbar.color === "warning") return "mdi-alert-outline";
  return "mdi-check-circle-outline";
});

const disconnectDialog = reactive({
  open: false,
  item: null,
  loading: false,
});

const disconnectingId = computed(() =>
  disconnectDialog.loading ? disconnectDialog.item?.id ?? null : null
);

const redesPublicables = [
  { label: "Facebook", value: "facebook" },
  { label: "Instagram", value: "instagram" },
];
const publishTest = reactive({
  red: "facebook",
  mensaje: "Publicación de prueba desde el módulo de Redes Sociales con Socialite.",
  enlace: "",
  imagen_url: "",
  loading: false,
  status: "",
  ok: true,
});

const TablaOpciones = reactive({
  divtablaClass: "fixTableHead divscroll col-sm-12",
  theadStyle: "font-size:13px; white-space: nowrap;",
  tbodyStyle: "font-size:13px; vertical-align:middle;",
  tablaClass: "table table-striped",
});

const fields = reactive([
  { nombre: "id", titulo: "#", thstyle: "width: 5%;" },
  { nombre: "red", titulo: "Red", slot: true },
  { nombre: "nombre_conexion", titulo: "Conexión" },
  { nombre: "identificador", titulo: "ID Cuenta / Página" },
  { nombre: "tipo_accion_publicar", titulo: "Acción", slot: true },
  { nombre: "estado", titulo: "Estado", slot: true },
  { nombre: "accion", titulo: "" },
]);

const filters = reactive({
  params: { red: "", nombre_conexion: "", identificador: "", estado: "" },
  data_select: {
    estado_select: [
      { id: "", value: "Estado - Todos -", selected: "selected" },
      { id: "1", value: "Activo" },
      { id: "0", value: "Inactivo" },
    ],
  },
  filters: [
    {
      span_text: "Red",
      input_type: "text",
      input_name: "red",
      cita: "facebook, instagram...",
    },
    {
      span_text: "Conexión",
      input_type: "text",
      input_name: "nombre_conexion",
      cita: "Nombre visible",
    },
    {
      span_text: "Identificador",
      input_type: "text",
      input_name: "identificador",
      cita: "ID cuenta o página",
    },
    {
      span_text: "Estado",
      input_type: "select",
      input_name: "value",
      data_select: "estado_select",
      select_model: "estado",
    },
  ],
});

const cards = [
  {
    red: "facebook",
    nombre: "Facebook",
    subtitulo: "Fan Pages, publicación y Messenger",
    descripcion:
      "Gestioná Fan Pages, webhooks y tokens de larga duración para posteos automáticos y mensajes.",
    icon: "mdi-facebook",
    gradient: "linear-gradient(135deg, #1877f2 0%, #2563eb 100%)",
  },
  {
    red: "instagram",
    nombre: "Instagram",
    subtitulo: "Cuenta profesional e Instagram Login",
    descripcion:
      "Conectá una cuenta profesional directamente desde Instagram, sin requerir una Página de Facebook.",
    icon: "mdi-instagram",
    gradient: "linear-gradient(135deg, #f58529 0%, #dd2a7b 55%, #8134af 100%)",
  },
];

const activeNetworksCount = computed(() => {
  return cards.filter((card) => hasActiveByRed(card.red)).length;
});

const totalConnectionsCount = computed(() => {
  return Number(obj.value?.total ?? (obj.value?.data?.length || 0));
});

async function index() {
  try {
    load.value = true;
    const searchSegment = Array.isArray(dataContext.buscador)
      ? dataContext.buscador[1] ?? ""
      : "";
    const totalpag =
      dataContext.totalpag ??
      "totalpage=" + ($funciones?.totalPag ? $funciones.totalPag() : 10);
    const orderby = dataContext.orderby ?? "&orderby=id DESC";
    const query =
      (dataContext.page || page.value) +
      totalpag +
      (searchSegment ? `&${searchSegment}` : "") +
      orderby +
      (dataContext.export ?? "");

    const result = await $gkaxios?.get(query);
    if (result?.status === 0) {
      obj.value = result.data;
      config.value = result.generalConfig || {};
    }
  } catch (error) {
    console.error(error);
  } finally {
    load.value = false;
  }
}

dataContext.index = index;

const ordenby = (value) => ordenbyHelper.call(dataContext, value);
const totalPagina = (value) => totalPaginaHelper.call(dataContext, value);
const buscar = (value) => buscarHelper.call(dataContext, value);
const pagination = (value) => paginationHelper.call(dataContext, value);
const toUpdate = (ctx) => toUpdateHelper.call(dataContext, ctx);
const acceso = (value) =>
  accesoHelper.call({ ...dataContext, objAcceso, $estado }, value);

onMounted(() => {
  dataContext.totalpag =
    "totalpage=" + ($funciones?.totalPag ? $funciones.totalPag() : 10);
  dataContext.orderby = "&orderby=id DESC";
  acceso("RedesSocialesAdmin");
  Object.assign(user, $estado?.getUser?.() || {});
  index();
  notifyOAuthResult();
});

const oauthErrorMessages = {
  missing_code: "No se recibió el código de autorización.",
  token_exchange: "No se pudo intercambiar el código de autorización por un token.",
  no_pages: "La cuenta no administra ninguna página de Facebook.",
  missing_page_token: "No se pudo obtener el token de la página de Facebook.",
  invalid_state: "La sesión de autorización expiró o es inválida. Reintentá la conexión.",
  authorization_denied: "La autorización fue cancelada.",
  missing_instagram_config: "Faltan las credenciales de Instagram en la configuración.",
  profile_lookup: "No se pudo obtener el perfil de Instagram.",
};

function notifyOAuthResult() {
  const params = new URLSearchParams(window.location.search);
  if (params.get("oauth") !== "error") return;

  const msg = params.get("msg") || "";
  const red = params.get("red") || "la red social";
  snackbar.text = `No se pudo conectar ${red}: ${
    oauthErrorMessages[msg] || "error desconocido."
  }`;
  snackbar.color = "error";
  snackbar.show = true;

  ["oauth", "red", "msg"].forEach((key) => params.delete(key));
  const query = params.toString();
  window.history.replaceState(
    {},
    "",
    window.location.pathname + (query ? `?${query}` : "") + window.location.hash
  );
}

function listByRed(red) {
  return (obj.value?.data || []).filter((item) => item.red === red);
}

function firstByRed(red) {
  const items = listByRed(red);
  return items.find((item) => Number(item.estado) === 1) || items[0] || null;
}

function countByRed(red) {
  return listByRed(red).length;
}

function hasActiveByRed(red) {
  return listByRed(red).some((item) => Number(item.estado) === 1);
}

function oauthConnect(red) {
  window.location.href = `/home/RedesSociales/oauth/${red}/redirect`;
}

function solicitarDesconexion(item) {
  if (!item || disconnectDialog.loading) return;
  disconnectDialog.item = item;
  disconnectDialog.open = true;
}

function cancelarDesconexion() {
  if (disconnectDialog.loading) return;
  disconnectDialog.open = false;
  disconnectDialog.item = null;
}

async function confirmarDesconexion() {
  const item = disconnectDialog.item;
  if (!item || disconnectDialog.loading) return;

  disconnectDialog.loading = true;
  try {
    const result = await $gkaxios.put(
      `/home/RedesSociales/desconectar/${item.id}`
    );
    snackbar.text = result?.descripcion || "Conexión desactivada.";
    snackbar.color = result?.status === 0 ? "success" : "error";
    snackbar.show = true;
    disconnectDialog.open = false;
    disconnectDialog.item = null;
    await index();
  } catch (error) {
    console.error(error);
    snackbar.text = "No se pudo desactivar la conexión.";
    snackbar.color = "error";
    snackbar.show = true;
  } finally {
    disconnectDialog.loading = false;
  }
}

function updatePublishTestField({ field, value }) {
  if (!publishTestAllowedFields.includes(field)) return;
  publishTest[field] = value ?? "";
}

async function publicarPrueba() {
  if (publishTest.loading) return;

  const mensaje = String(publishTest.mensaje || "").trim();
  if (!mensaje) {
    publishTest.ok = false;
    publishTest.status = "Ingresá un mensaje para realizar la publicación de prueba.";
    snackbar.text = publishTest.status;
    snackbar.color = "warning";
    snackbar.show = true;
    return;
  }

  const imagenUrl = String(publishTest.imagen_url || "").trim();
  if (publishTest.red === "instagram" && !imagenUrl) {
    publishTest.ok = false;
    publishTest.status = "Instagram requiere una URL de imagen pública para publicar.";
    snackbar.text = publishTest.status;
    snackbar.color = "warning";
    snackbar.show = true;
    return;
  }

  publishTest.loading = true;
  publishTest.status = "";

  try {
    const result = await $gkaxios.post("/home/RedesSociales/publicar-prueba", {
      red: publishTest.red,
      mensaje,
      enlace: String(publishTest.enlace || "").trim() || null,
      imagen_url: imagenUrl || null,
    });

    publishTest.ok = result?.status === 0;
    publishTest.status = result?.descripcion || "Respuesta sin descripción.";
    snackbar.text = publishTest.status;
    snackbar.color = publishTest.ok ? "success" : "error";
  } catch (error) {
    console.error(error);
    publishTest.ok = false;
    publishTest.status = "Error al publicar la prueba.";
    snackbar.text = publishTest.status;
    snackbar.color = "error";
  } finally {
    snackbar.show = true;
    publishTest.loading = false;
  }
}
</script>

<style scoped>
.social-header-icon {
  display: grid;
  place-items: center;
  width: 38px;
  height: 38px;
  border-radius: 11px;
  background: rgba(37, 99, 235, 0.1);
}

:global(.v-theme--dark .social-header-icon) {
  background: rgba(96, 165, 250, 0.16);
}

.social-title {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.social-title__heading {
  font-size: 1.12rem;
  font-weight: 800;
  letter-spacing: -0.015em;
  color: #0f172a;
}

.social-title__caption {
  font-size: 0.78rem;
  color: #64748b;
}

:global(.v-theme--dark .social-title__heading) {
  color: #f1f5f9;
}

:global(.v-theme--dark .social-title__caption) {
  color: #94a3b8;
}

.social-config-workspace {
  --rs-surface: #ffffff;
  --rs-surface-subtle: #f8fafc;
  --rs-border: rgba(15, 23, 42, 0.09);
  --rs-ink: #0f172a;
  --rs-muted: #64748b;
  --rs-accent: #2563eb;
  --rs-success: #059669;
  --rs-shadow-sm: 0 1px 2px rgba(15, 23, 42, 0.05), 0 1px 3px rgba(15, 23, 42, 0.04);
}

:global(.v-theme--dark .social-config-workspace) {
  --rs-surface: #141b26;
  --rs-surface-subtle: #0f1520;
  --rs-border: rgba(148, 163, 184, 0.16);
  --rs-ink: #f1f5f9;
  --rs-muted: #94a3b8;
  --rs-accent: #60a5fa;
  --rs-success: #34d399;
  --rs-shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.3);
}

.social-overview {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 16px;
  margin-bottom: 16px;
  padding: 16px 20px;
  border-radius: 16px;
  border: 1px solid var(--rs-border);
  background: var(--rs-surface);
  box-shadow: var(--rs-shadow-sm);
}

.social-overview__intro {
  max-width: 540px;
}

.social-overview__eyebrow {
  margin: 0 0 2px;
  color: var(--rs-accent);
  font-size: 0.69rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.social-overview__title {
  margin: 0;
  color: var(--rs-ink);
  font-size: 1.12rem;
  font-weight: 700;
  letter-spacing: -0.015em;
}

.social-overview__subtitle {
  margin: 3px 0 0;
  color: var(--rs-muted);
  font-size: 0.82rem;
  line-height: 1.45;
}

.social-overview__metrics {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
}

.kpi-chip {
  display: flex;
  flex-direction: column;
  gap: 1px;
  padding: 6px 12px;
  border-radius: 11px;
  border: 1px solid var(--rs-border);
  background: var(--rs-surface-subtle);
}

.kpi-chip__label {
  color: var(--rs-muted);
  font-size: 0.68rem;
  font-weight: 600;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}

.kpi-chip__value {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  color: var(--rs-ink);
  font-size: 0.92rem;
  font-weight: 700;
}

.kpi-chip__dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
}

.kpi-chip__dot--ok {
  background: var(--rs-success);
}

.kpi-chip__dot--idle {
  background: var(--rs-muted);
}

.social-inbox-shell {
  margin: 22px 0;
  padding: 18px;
  border: 1px solid #252a31;
  border-radius: 24px;
  background: linear-gradient(135deg, #111c2a 0%, #0b111a 48%, #101a27 100%);
  box-shadow: 0 20px 45px rgba(0, 0, 0, 0.32);
}

.social-inbox-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 0 8px 12px;
}

.social-inbox-title {
  color: #f5f7fa;
  font-size: 1.05rem;
  font-weight: 800;
}

.social-inbox-subtitle {
  margin-top: 2px;
  color: #9ba4af;
  font-size: 0.8rem;
}

.social-inbox-tabs {
  width: 280px;
  margin-left: auto;
  margin-bottom: 0;
  overflow: hidden;
  border: 1px solid #252a31;
  border-radius: 14px 14px 0 0;
  background: #0b0f14;
}

.social-inbox-tabs--instagram :deep(.v-tab--selected) {
  color: #e1306c;
}
.social-inbox-tabs--facebook :deep(.v-tab--selected) {
  color: #4593ff;
}

.social-inbox-window {
  border: 1px solid #252a31;
  border-top: 0;
  border-radius: 16px;
  background: #080b0f;
}

.social-inbox-window :deep(.ig-messages-module) {
  border: 0;
  border-radius: 16px;
  box-shadow: none;
}

.disconnect-dialog {
  --rs-surface: #ffffff;
  --rs-border: rgba(15, 23, 42, 0.09);
  --rs-ink: #0f172a;
  --rs-muted: #64748b;
  --rs-danger: #dc2626;
  --rs-danger-soft: rgba(220, 38, 38, 0.1);

  display: grid;
  gap: 14px;
  padding: 22px;
  border-radius: 18px;
  border: 1px solid var(--rs-border);
  background: var(--rs-surface);
  box-shadow: 0 24px 48px rgba(15, 23, 42, 0.18);
}

:global(.v-theme--dark .disconnect-dialog) {
  --rs-surface: #141b26;
  --rs-border: rgba(148, 163, 184, 0.2);
  --rs-ink: #f1f5f9;
  --rs-muted: #94a3b8;
  --rs-danger: #f87171;
  --rs-danger-soft: rgba(248, 113, 113, 0.16);
}

.disconnect-dialog__header {
  display: flex;
  align-items: center;
  gap: 12px;
}

.disconnect-dialog__icon {
  display: grid;
  place-items: center;
  flex: 0 0 auto;
  width: 42px;
  height: 42px;
  border-radius: 12px;
  color: var(--rs-danger);
  background: var(--rs-danger-soft);
}

.disconnect-dialog__title {
  margin: 0;
  color: var(--rs-ink);
  font-size: 1.02rem;
  font-weight: 700;
}

.disconnect-dialog__account {
  margin: 2px 0 0;
  color: var(--rs-muted);
  font-size: 0.82rem;
  font-weight: 600;
}

.disconnect-dialog__body {
  margin: 0;
  color: var(--rs-muted);
  font-size: 0.85rem;
  line-height: 1.5;
}

.disconnect-dialog__actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  gap: 8px;
  padding-top: 4px;
}

.snackbar-content {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

@media (max-width: 600px) {
  .social-overview {
    padding: 14px 16px;
  }

  .social-inbox-heading {
    align-items: flex-start;
    flex-direction: column;
  }
}
</style>
