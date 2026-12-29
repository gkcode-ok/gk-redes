<template>
  <ContenedorCrud comentario="Formulario de conexión social">
    <template #titulo>
      <div class="conexion-title">
        <div
          class="conexion-title__badge"
          :class="`conexion-title__badge--${selectedRedMeta.value}`"
          aria-hidden="true"
        >
          <v-icon size="20" color="white">{{ selectedRedMeta.icon }}</v-icon>
        </div>
        <div class="conexion-title__text">
          <span class="conexion-title__main">
            {{ tipo === "Nuevo" ? "Nueva conexión social" : "Editar conexión social" }}
          </span>
          <span class="conexion-title__sub">
            Configurá identidad, credenciales de API y comportamiento de publicación
          </span>
        </div>
      </div>
    </template>

    <template #btnClose>
      <v-btn
        icon="mdi-close"
        variant="text"
        color="white"
        aria-label="Cerrar formulario"
        @click="closeModal"
      />
    </template>

    <template #form>
      <div class="conexion-form">
        <!-- Sección 1: Identidad -->
        <section class="crud-section" aria-labelledby="crud-section-identity">
          <header class="crud-section__header">
            <span class="crud-section__step" aria-hidden="true">1</span>
            <div>
              <h4 id="crud-section-identity" class="crud-section__title">
                Identidad de la cuenta
              </h4>
              <p class="crud-section__hint">
                Definí la red social, un nombre reconocible y el identificador oficial en Meta.
              </p>
            </div>
          </header>

          <v-row dense>
            <v-col cols="12" md="4">
              <v-select
                v-model="obj.red"
                :items="redes"
                label="Red social"
                item-title="label"
                item-value="value"
                variant="outlined"
                density="comfortable"
                hide-details="auto"
              >
                <template #selection="{ item }">
                  <div class="select-option">
                    <v-icon size="18" :color="item.raw.color">
                      {{ item.raw.icon }}
                    </v-icon>
                    <span>{{ item.raw.label }}</span>
                  </div>
                </template>
                <template #item="{ item, props: itemProps }">
                  <v-list-item v-bind="itemProps" :title="item.raw.label">
                    <template #prepend>
                      <v-icon size="18" :color="item.raw.color">
                        {{ item.raw.icon }}
                      </v-icon>
                    </template>
                  </v-list-item>
                </template>
              </v-select>
            </v-col>

            <v-col cols="12" md="8">
              <v-text-field
                v-model="obj.nombre_conexion"
                label="Nombre de conexión"
                placeholder="Ej: Página Principal Empresa"
                hint="Debe ser único para esta red."
                persistent-hint
                variant="outlined"
                density="comfortable"
                prepend-inner-icon="mdi-card-account-details-outline"
              />
            </v-col>

            <v-col cols="12" md="6">
              <v-text-field
                v-model="obj.identificador"
                :label="obj.red === 'facebook' ? 'ID de Página (PAGE_ID)' : 'ID de cuenta Instagram Business'"
                :placeholder="obj.red === 'facebook' ? 'Ej: 104928374651234' : 'Ej: 17841400008460056'"
                :hint="
                  obj.red === 'facebook'
                    ? 'Ingresá el PAGE_ID numérico de la Página. No usar me.'
                    : 'Identificador numérico de la cuenta profesional de Instagram.'
                "
                persistent-hint
                :error="isFacebookMeInvalid"
                :error-messages="
                  isFacebookMeInvalid
                    ? 'Para Facebook el identificador debe ser el PAGE_ID real, no me.'
                    : ''
                "
                variant="outlined"
                density="comfortable"
                prepend-inner-icon="mdi-pound"
              />
            </v-col>

            <v-col cols="12" md="6">
              <v-text-field
                v-model="obj.url_perfil"
                label="URL del perfil"
                :placeholder="
                  obj.red === 'facebook'
                    ? 'https://facebook.com/tu-pagina'
                    : 'https://instagram.com/tu-cuenta'
                "
                variant="outlined"
                density="comfortable"
                hide-details="auto"
                prepend-inner-icon="mdi-web"
              />
            </v-col>
          </v-row>
        </section>

        <!-- Sección 2: Credenciales -->
        <section class="crud-section" aria-labelledby="crud-section-credentials">
          <header class="crud-section__header">
            <span class="crud-section__step" aria-hidden="true">2</span>
            <div class="crud-section__header-text">
              <div class="crud-section__title-row">
                <h4 id="crud-section-credentials" class="crud-section__title">
                  Credenciales y acceso API
                </h4>
                <span class="tech-badge">
                  <v-icon size="13">mdi-shield-lock-outline</v-icon>
                  Configuración técnica
                </span>
              </div>
              <p class="crud-section__hint">
                Los secretos y tokens se muestran ocultos por defecto para mayor seguridad visual.
              </p>
            </div>
          </header>

          <v-row dense>
            <v-col cols="12" md="6">
              <v-text-field
                v-model="obj.app_id"
                label="App ID"
                placeholder="ID de aplicación en Meta"
                variant="outlined"
                density="comfortable"
                hide-details="auto"
                prepend-inner-icon="mdi-identifier"
              />
            </v-col>

            <v-col cols="12" md="6">
              <v-text-field
                v-model="obj.webhook_url"
                label="Webhook URL"
                placeholder="https://tudominio.com/webhooks/redes"
                variant="outlined"
                density="comfortable"
                hide-details="auto"
                prepend-inner-icon="mdi-hook"
              />
            </v-col>

            <v-col cols="12" md="6">
              <v-text-field
                v-if="!showSecrets.app_secret"
                v-model="obj.app_secret"
                type="password"
                label="App Secret"
                autocomplete="off"
                variant="outlined"
                density="comfortable"
                hide-details="auto"
                prepend-inner-icon="mdi-lock-outline"
                append-inner-icon="mdi-eye-outline"
                @click:append-inner="showSecrets.app_secret = true"
              />
              <v-textarea
                v-else
                v-model="obj.app_secret"
                label="App Secret"
                rows="2"
                auto-grow
                variant="outlined"
                density="comfortable"
                hide-details="auto"
                class="secret-mono"
                prepend-inner-icon="mdi-lock-open-outline"
                append-inner-icon="mdi-eye-off-outline"
                @click:append-inner="showSecrets.app_secret = false"
              />
            </v-col>

            <v-col cols="12" md="6">
              <v-text-field
                v-if="!showSecrets.access_token"
                v-model="obj.access_token"
                type="password"
                label="Access Token"
                autocomplete="off"
                variant="outlined"
                density="comfortable"
                hide-details="auto"
                prepend-inner-icon="mdi-key-outline"
                append-inner-icon="mdi-eye-outline"
                @click:append-inner="showSecrets.access_token = true"
              />
              <v-textarea
                v-else
                v-model="obj.access_token"
                label="Access Token"
                rows="2"
                auto-grow
                variant="outlined"
                density="comfortable"
                hide-details="auto"
                class="secret-mono"
                prepend-inner-icon="mdi-key-variant"
                append-inner-icon="mdi-eye-off-outline"
                @click:append-inner="showSecrets.access_token = false"
              />
            </v-col>

            <v-col cols="12">
              <v-text-field
                v-if="!showSecrets.refresh_token"
                v-model="obj.refresh_token"
                type="password"
                label="Refresh Token"
                autocomplete="off"
                variant="outlined"
                density="comfortable"
                hide-details="auto"
                prepend-inner-icon="mdi-refresh"
                append-inner-icon="mdi-eye-outline"
                @click:append-inner="showSecrets.refresh_token = true"
              />
              <v-textarea
                v-else
                v-model="obj.refresh_token"
                label="Refresh Token"
                rows="2"
                auto-grow
                variant="outlined"
                density="comfortable"
                hide-details="auto"
                class="secret-mono"
                prepend-inner-icon="mdi-refresh"
                append-inner-icon="mdi-eye-off-outline"
                @click:append-inner="showSecrets.refresh_token = false"
              />
            </v-col>
          </v-row>
        </section>

        <!-- Sección 3: Publicación y estado -->
        <section class="crud-section" aria-labelledby="crud-section-publish">
          <header class="crud-section__header">
            <span class="crud-section__step" aria-hidden="true">3</span>
            <div>
              <h4 id="crud-section-publish" class="crud-section__title">
                Publicación y estado
              </h4>
              <p class="crud-section__hint">
                Personalizá cómo se presenta la acción de publicar y si esta conexión está habilitada.
              </p>
            </div>
          </header>

          <v-row dense>
            <v-col cols="12" md="4">
              <v-select
                v-model="obj.tipo_accion_publicar"
                :items="tiposAccion"
                label="Tipo de acción al publicar"
                item-title="label"
                item-value="value"
                variant="outlined"
                density="comfortable"
                hide-details="auto"
              >
                <template #selection="{ item }">
                  <div class="select-option">
                    <v-icon size="17">{{ item.raw.icon }}</v-icon>
                    <span>{{ item.raw.label }}</span>
                  </div>
                </template>
                <template #item="{ item, props: itemProps }">
                  <v-list-item v-bind="itemProps" :title="item.raw.label">
                    <template #prepend>
                      <v-icon size="17">{{ item.raw.icon }}</v-icon>
                    </template>
                  </v-list-item>
                </template>
              </v-select>
            </v-col>

            <v-col cols="12" md="4">
              <v-text-field
                v-model="obj.texto_accion_publicar"
                label="Texto de acción"
                placeholder="Publicar"
                variant="outlined"
                density="comfortable"
                hide-details="auto"
                prepend-inner-icon="mdi-format-title"
              />
            </v-col>

            <v-col cols="12" md="4">
              <v-text-field
                v-model="obj.enlace_accion_publicar"
                label="Enlace de acción"
                placeholder="https://..."
                variant="outlined"
                density="comfortable"
                hide-details="auto"
                prepend-inner-icon="mdi-link-variant"
              />
            </v-col>

            <v-col cols="12">
              <div
                class="status-card"
                :class="obj.estado === 1 ? 'status-card--active' : 'status-card--inactive'"
              >
                <div class="status-card__info">
                  <span class="status-card__title">
                    {{ obj.estado === 1 ? "Conexión activa" : "Conexión inactiva" }}
                  </span>
                  <span class="status-card__desc">
                    {{
                      obj.estado === 1
                        ? "Disponible para publicar contenido y sincronizar mensajes."
                        : "La configuración queda guardada pero deshabilitada para uso."
                    }}
                  </span>
                </div>

                <v-switch
                  v-model="obj.estado"
                  :true-value="1"
                  :false-value="0"
                  color="success"
                  inset
                  hide-details
                  aria-label="Activar o desactivar conexión"
                />
              </div>
            </v-col>
          </v-row>
        </section>
      </div>
    </template>

    <template #btnCrud>
      <BtnCrud
        :objeto="obj"
        :tipo="tipo"
        :page="page"
        @refresh="refresh"
        @close="closeModal"
      />
    </template>
  </ContenedorCrud>
</template>

<script setup>
import { computed, reactive, ref, watch } from "vue";

const props = defineProps({
  tipo: { type: String, default: "Nuevo" },
  conexion: { type: Object, default: () => ({}) },
});

const emit = defineEmits(["refresh", "close"]);

const page = ref("/home/RedesSociales/data");

const redes = [
  { label: "Facebook", value: "facebook", icon: "mdi-facebook", color: "#1877F2" },
  { label: "Instagram", value: "instagram", icon: "mdi-instagram", color: "#E1306C" },
];

const tiposAccion = [
  { label: "Botón", value: "button", icon: "mdi-gesture-tap-button" },
  { label: "Enlace", value: "link", icon: "mdi-link-variant" },
  { label: "Ícono", value: "icon", icon: "mdi-star-circle-outline" },
];

const obj = ref(buildObject({}));

const showSecrets = reactive({
  app_secret: false,
  access_token: false,
  refresh_token: false,
});

const selectedRedMeta = computed(() => {
  return redes.find((item) => item.value === obj.value.red) || redes[0];
});

const isFacebookMeInvalid = computed(() => {
  return (
    obj.value.red === "facebook" &&
    String(obj.value.identificador || "").trim().toLowerCase() === "me"
  );
});

watch(
  () => props.conexion,
  (value) => {
    obj.value = buildObject(value || {});
    showSecrets.app_secret = false;
    showSecrets.access_token = false;
    showSecrets.refresh_token = false;
  },
  { immediate: true, deep: true }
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
  align-items: center;
  gap: 12px;
}

.conexion-title__badge {
  display: grid;
  place-items: center;
  flex: 0 0 auto;
  width: 38px;
  height: 38px;
  border-radius: 11px;
  background: linear-gradient(135deg, #1877f2 0%, #2563eb 100%);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
}

.conexion-title__badge--instagram {
  background: linear-gradient(135deg, #f58529 0%, #dd2a7b 55%, #8134af 100%);
}

.conexion-title__text {
  display: flex;
  flex-direction: column;
  gap: 1px;
}

.conexion-title__main {
  color: #ffffff;
  font-size: 1.02rem;
  font-weight: 700;
  line-height: 1.25;
}

.conexion-title__sub {
  color: rgba(255, 255, 255, 0.78);
  font-size: 0.77rem;
  line-height: 1.3;
}

.conexion-form {
  --rs-surface: #ffffff;
  --rs-surface-subtle: #f8fafc;
  --rs-surface-muted: #f1f5f9;
  --rs-border: rgba(15, 23, 42, 0.09);
  --rs-ink: #0f172a;
  --rs-ink-secondary: #334155;
  --rs-muted: #64748b;
  --rs-accent: #2563eb;
  --rs-accent-soft: rgba(37, 99, 235, 0.09);
  --rs-success-soft: rgba(5, 150, 105, 0.11);

  display: grid;
  gap: 16px;
  padding: 10px 2px 4px;
}

:global(.v-theme--dark .conexion-form) {
  --rs-surface: #141b26;
  --rs-surface-subtle: #0f1520;
  --rs-surface-muted: #1b2433;
  --rs-border: rgba(148, 163, 184, 0.16);
  --rs-ink: #f1f5f9;
  --rs-ink-secondary: #cbd5e1;
  --rs-muted: #94a3b8;
  --rs-accent: #60a5fa;
  --rs-accent-soft: rgba(96, 165, 250, 0.15);
  --rs-success-soft: rgba(52, 211, 153, 0.16);
}

.crud-section {
  display: grid;
  gap: 14px;
  padding: 16px 18px;
  border-radius: 14px;
  border: 1px solid var(--rs-border);
  background: var(--rs-surface-subtle);
}

.crud-section__header {
  display: flex;
  align-items: flex-start;
  gap: 11px;
}

.crud-section__header-text {
  flex: 1 1 auto;
  min-width: 0;
}

.crud-section__title-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 8px;
}

.crud-section__step {
  display: grid;
  place-items: center;
  flex: 0 0 auto;
  width: 24px;
  height: 24px;
  border-radius: 999px;
  background: var(--rs-accent-soft);
  color: var(--rs-accent);
  font-size: 0.76rem;
  font-weight: 700;
}

.crud-section__title {
  margin: 0;
  color: var(--rs-ink);
  font-size: 0.93rem;
  font-weight: 700;
  letter-spacing: -0.01em;
}

.crud-section__hint {
  margin: 2px 0 0;
  color: var(--rs-muted);
  font-size: 0.77rem;
  line-height: 1.4;
}

.tech-badge {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 3px 9px;
  border-radius: 999px;
  background: var(--rs-surface-muted);
  color: var(--rs-ink-secondary);
  font-size: 0.7rem;
  font-weight: 600;
}

.select-option {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.secret-mono :deep(textarea) {
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  font-size: 0.8rem;
}

.status-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 12px 16px;
  border-radius: 12px;
  border: 1px solid var(--rs-border);
  background: var(--rs-surface);
}

.status-card--active {
  border-color: rgba(5, 150, 105, 0.3);
  background: var(--rs-success-soft);
}

.status-card__info {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.status-card__title {
  color: var(--rs-ink);
  font-size: 0.88rem;
  font-weight: 700;
}

.status-card__desc {
  color: var(--rs-muted);
  font-size: 0.78rem;
  line-height: 1.4;
}

@media (max-width: 640px) {
  .crud-section {
    padding: 14px;
  }

  .status-card {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
