<template>
  <ContenedorIndex
    comentario="Administracion de conexiones sociales"
    :style="'width:100%;'"
    class="ContenedorIndex"
  >
    <template #cabecera />

    <template #icon>
      <v-icon size="22" color="primary">mdi-share-variant</v-icon>
    </template>

    <template #titulo>
      <div class="social-title">
        <span class="social-title__heading">Conexiones Redes Sociales</span>
        <span class="social-title__caption"
          >Facebook, Instagram y LinkedIn por OAuth (Socialite)</span
        >
      </div>
    </template>

    <template #botonCrear>
      <CrudButton
        v-if="objAcceso.creacion"
        :conexion="{}"
        tipo="Nuevo"
        :page="page"
        @refresh="toUpdate"
      />
    </template>

    <template #main />

    <template #Tabla>
      <div style="width: 100%">
        <ClientSocialConnections
          :cards="cards"
          :count-by-red="countByRed"
          :has-active-by-red="hasActiveByRed"
          :first-by-red="firstByRed"
          :oauth-connect="oauthConnect"
          :desconectar-conexion="desconectarConexion"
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
          :desconectar-conexion="desconectarConexion"
          :pagination="pagination"
        />
      </div>
    </template>
  </ContenedorIndex>

  <Load :load="load" />

  <v-snackbar v-model="snackbar.show" :color="snackbar.color" timeout="2500">
    {{ snackbar.text }}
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
const redesPublicables = [
  { label: "Facebook", value: "facebook" },
  { label: "Instagram", value: "instagram" },
  { label: "LinkedIn", value: "linkedin" },
];
const publishTest = reactive({
  red: "facebook",
  mensaje: "Publicacion de prueba desde modulo Redes Sociales con Socialite.",
  enlace: "",
  imagen_url: "",
  loading: false,
  status: "",
  ok: true,
});

const TablaOpciones = reactive({
  divtablaClass: "fixTableHead divscroll col-sm-12",
  theadStyle: "font-size:14px; white-space: nowrap;",
  tbodyStyle: "font-size:12px; vertical-align:middle;",
  tablaClass: "table table-striped",
});

const fields = reactive([
  { nombre: "id", titulo: "#", thstyle: "width: 5%;" },
  { nombre: "red", titulo: "Red", slot: true },
  { nombre: "nombre_conexion", titulo: "Conexion" },
  { nombre: "identificador", titulo: "ID Cuenta/Pagina" },
  { nombre: "tipo_accion_publicar", titulo: "Accion", slot: true },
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
      span_text: "Conexion",
      input_type: "text",
      input_name: "nombre_conexion",
      cita: "Nombre visible",
    },
    {
      span_text: "Identificador",
      input_type: "text",
      input_name: "identificador",
      cita: "ID cuenta/pagina",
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

    descripcion:
      "Gestiona fan pages, webhooks y token de larga duracion para posteos automaticos.",
    icon: "mdi-facebook",
    gradient: "linear-gradient(180deg, #2f86ff 0%, #4f5ef7 100%)",
  },
  {
    red: "instagram",
    nombre: "Instagram",

    descripcion:
      "Conecta una cuenta profesional desde Instagram, sin requerir una Página de Facebook.",
    icon: "mdi-instagram",
    gradient: "linear-gradient(180deg, #ff7a18 0%, #f24891 50%, #7d3cff 100%)",
  },
];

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
});

function listByRed(red) {
  return (obj.value?.data || []).filter((item) => item.red === red);
}

function firstByRed(red) {
  return listByRed(red)[0] || null;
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

async function desconectarConexion(item) {
  try {
    const result = await $gkaxios.put(
      `/home/RedesSociales/desconectar/${item.id}`
    );
    snackbar.text = result?.descripcion || "Conexion desactivada.";
    snackbar.color = result?.status === 0 ? "success" : "error";
    snackbar.show = true;
    index();
  } catch (error) {
    console.error(error);
    snackbar.text = "No se pudo desactivar la conexion.";
    snackbar.color = "error";
    snackbar.show = true;
  }
}

async function publicarPrueba() {
  publishTest.loading = true;
  publishTest.status = "";

  try {
    const result = await $gkaxios.post("/home/RedesSociales/publicar-prueba", {
      red: publishTest.red,
      mensaje: publishTest.mensaje,
      enlace: publishTest.enlace || null,
      imagen_url: publishTest.imagen_url || null,
    });

    publishTest.ok = result?.status === 0;
    publishTest.status = result?.descripcion || "Respuesta sin descripcion.";
    snackbar.text = publishTest.status;
    snackbar.color = publishTest.ok ? "success" : "error";
  } catch (error) {
    console.error(error);
    publishTest.ok = false;
    publishTest.status = "Error al publicar la prueba.";
    snackbar.text = publishTest.status;
    snackbar.color = "error";
  }

  snackbar.show = true;
  publishTest.loading = false;
}
</script>

<style scoped>
.social-title {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.social-title__heading {
  font-size: 1.1rem;
  font-weight: 800;
  color: #172033;
}

.social-title__caption {
  font-size: 0.78rem;
  color: #607086;
}

.social-inbox-shell {
  margin: 18px 0;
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

@media (max-width: 600px) {
  .social-inbox-heading {
    align-items: flex-start;
    flex-direction: column;
  }
}

.social-index {
  width: 100%;
  max-width: 100%;
}

.social-index--full :deep(.contenedor-row) {
  width: calc(100% + var(--v-layout-left, 0px) + var(--v-layout-right, 0px));
  max-width: none;
  margin-left: calc(-1 * var(--v-layout-left, 0px));
  margin-right: calc(-1 * var(--v-layout-right, 0px));
}

.social-index--full :deep(.contenedor-card) {
  width: 100%;
  max-width: none;
}

.social-index--full :deep(.contenedor-filtro) {
  padding-left: 12px;
  padding-right: 12px;
}

.social-index--full :deep(.contenedor-main) {
  padding-left: 12px;
  padding-right: 12px;
}

.social-index--full :deep(.contenedor-paginacion) {
  padding-left: 12px;
  padding-right: 12px;
}

.social-index--full :deep(.contenedor-row) {
  align-items: stretch;
}
</style>
