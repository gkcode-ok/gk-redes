<template>
  <ContenedorCrud comentario="Formulario de conexion social">
    <template #titulo>
      <div class="conexion-title">
        <span class="conexion-title__main">{{ tipo }} conexion</span>
        <span class="conexion-title__sub">Credenciales, token y datos para publicar contenido</span>
      </div>
    </template>

    <template #btnClose>
      <v-btn icon="mdi-close" variant="text" color="white" @click="closeModal" />
    </template>

    <template #form>
      <div class="conexion-form">
        <v-row dense>
          <v-col cols="12" md="4">
            <v-select
              v-model="obj.red"
              :items="redes"
              label="Red social"
              item-title="label"
              item-value="value"
              prepend-inner-icon="mdi-share-variant"
            />
          </v-col>
          <v-col cols="12" md="8">
            <v-text-field
              v-model="obj.nombre_conexion"
              label="Nombre de conexion"
              prepend-inner-icon="mdi-card-account-details-outline"
            />
          </v-col>

          <v-col cols="12" md="6">
            <v-text-field
              v-model="obj.identificador"
              label="ID de cuenta o pagina"
              prepend-inner-icon="mdi-pound"
            />
          </v-col>
          <v-col cols="12" md="6">
            <v-text-field
              v-model="obj.url_perfil"
              label="URL perfil"
              prepend-inner-icon="mdi-web"
            />
          </v-col>

          <v-col cols="12" md="6">
            <v-text-field v-model="obj.app_id" label="App ID" prepend-inner-icon="mdi-identifier" />
          </v-col>
          <v-col cols="12" md="6">
            <v-text-field
              v-model="obj.webhook_url"
              label="Webhook URL"
              prepend-inner-icon="mdi-hook"
            />
          </v-col>

          <v-col cols="12" md="6">
            <v-textarea
              v-model="obj.app_secret"
              label="App Secret"
              rows="2"
              auto-grow
              prepend-inner-icon="mdi-lock-outline"
            />
          </v-col>
          <v-col cols="12" md="6">
            <v-textarea
              v-model="obj.access_token"
              label="Access Token"
              rows="2"
              auto-grow
              prepend-inner-icon="mdi-key-outline"
            />
          </v-col>

          <v-col cols="12" md="6">
            <v-textarea
              v-model="obj.refresh_token"
              label="Refresh Token"
              rows="2"
              auto-grow
              prepend-inner-icon="mdi-refresh"
            />
          </v-col>

          <v-col cols="12" md="6">
            <v-select
              v-model="obj.tipo_accion_publicar"
              :items="tiposAccion"
              label="Tipo de accion publicar"
              item-title="label"
              item-value="value"
              prepend-inner-icon="mdi-cursor-default-click-outline"
            />
          </v-col>

          <v-col cols="12" md="6">
            <v-text-field
              v-model="obj.texto_accion_publicar"
              label="Texto de accion"
              prepend-inner-icon="mdi-format-title"
            />
          </v-col>
          <v-col cols="12" md="6">
            <v-text-field
              v-model="obj.enlace_accion_publicar"
              label="Enlace de accion"
              prepend-inner-icon="mdi-link-variant"
            />
          </v-col>

          <v-col cols="12" md="6" class="d-flex align-center">
            <v-switch
              v-model="obj.estado"
              :true-value="1"
              :false-value="0"
              :label="obj.estado ? 'Conexion activa' : 'Conexion inactiva'"
              color="success"
            />
          </v-col>
        </v-row>
      </div>
    </template>

    <template #btnCrud>
      <BtnCrud :objeto="obj" :tipo="tipo" :page="page" @refresh="refresh" @close="closeModal" />
    </template>
  </ContenedorCrud>
</template>

<script setup>
import { ref, watch } from "vue";

const props = defineProps({
  tipo: { type: String, default: "Nuevo" },
  conexion: { type: Object, default: () => ({}) },
});

const emit = defineEmits(["refresh", "close"]);

const page = ref("/home/RedesSociales/data");
const redes = [
  { label: "Facebook", value: "facebook" },
  { label: "Instagram", value: "instagram" },
  { label: "LinkedIn", value: "linkedin" },
];
const tiposAccion = [
  { label: "Boton", value: "button" },
  { label: "Link", value: "link" },
  { label: "Icono", value: "icon" },
];

const obj = ref(buildObject({}));

watch(
  () => props.conexion,
  (value) => {
    obj.value = buildObject(value || {});
  },
  { immediate: true, deep: true },
);

function refresh() {
  emit("refresh");
}

function closeModal() {
  emit("close");
}

function buildObject(item) {
  return {
    id: item.id ?? undefined,
    red: item.red ?? "facebook",
    nombre_conexion: item.nombre_conexion ?? "",
    identificador: item.identificador ?? "",
    app_id: item.app_id ?? "",
    app_secret: item.app_secret ?? "",
    access_token: item.access_token ?? "",
    refresh_token: item.refresh_token ?? "",
    webhook_url: item.webhook_url ?? "",
    url_perfil: item.url_perfil ?? "",
    tipo_accion_publicar: item.tipo_accion_publicar ?? "button",
    texto_accion_publicar: item.texto_accion_publicar ?? "Publicar",
    enlace_accion_publicar: item.enlace_accion_publicar ?? "",
    estado: item.estado === false ? 0 : Number(item.estado ?? 1),
    metadatos: item.metadatos ?? {},
    ultimo_sync_at: item.ultimo_sync_at ?? null,
  };
}
</script>

<style scoped>
.conexion-title {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.conexion-title__main {
  color: #ffffff;
  font-weight: 800;
}

.conexion-title__sub {
  color: #d1d5db;
  font-size: 0.8rem;
}

.conexion-form {
  padding-top: 8px;
}
</style>
