<template>
  <div class="admin-redes">
    <header class="admin-header">
      <div class="admin-header__main">
        <div class="admin-header__icon" aria-hidden="true">
          <v-icon icon="mdi-tune-variant" size="22" />
        </div>
        <div>
          <p class="admin-eyebrow">Panel de administración</p>
          <h3 class="admin-header__title">Configuración avanzada y pruebas</h3>
          <p class="admin-header__description">
            Validá tus integraciones OAuth en vivo y administrá todas las conexiones registradas.
          </p>
        </div>
      </div>

      <div class="admin-header__stats" aria-label="Resumen de conexiones">
        <span class="stat-pill stat-pill--success">
          <span class="stat-pill__dot" aria-hidden="true" />
          {{ activeCount }} activas
        </span>
        <span class="stat-pill">
          {{ totalCount }} {{ totalCount === 1 ? "registrada" : "registradas" }}
        </span>
      </div>
    </header>

    <section
      class="publish-card"
      :class="`publish-card--${publishTest.red}`"
      aria-labelledby="social-publish-title"
    >
      <div class="publish-card__stripe" aria-hidden="true" />

      <div class="publish-card__body">
        <div class="publish-card__aside">
          <div class="publish-card__heading">
            <div class="publish-card__icon" aria-hidden="true">
              <v-icon
                :icon="publishTest.red === 'instagram' ? 'mdi-instagram' : 'mdi-facebook'"
                size="20"
              />
            </div>
            <div>
              <p class="admin-eyebrow">Verificación en vivo</p>
              <h4 id="social-publish-title" class="publish-card__title">
                Publicación de prueba
              </h4>
            </div>
          </div>

          <p class="publish-card__copy">
            Enviá una publicación real utilizando la conexión OAuth activa de la red seleccionada para confirmar permisos y tokens.
          </p>

          <div
            v-if="!selectedNetworkHasActive"
            class="publish-callout publish-callout--warning"
            role="note"
          >
            <v-icon size="17">mdi-alert-outline</v-icon>
            <span>
              No hay una conexión activa de {{ networkMeta(publishTest.red).label }}.
              Conectá la cuenta arriba antes de probar.
            </span>
          </div>

          <div
            v-if="requiresImage"
            class="publish-callout publish-callout--info"
            role="note"
          >
            <v-icon size="17">mdi-image-check-outline</v-icon>
            <span>
              Instagram requiere una URL de imagen pública (JPG/PNG; WebP se convierte automáticamente).
            </span>
          </div>

          <div v-else class="publish-callout publish-callout--info" role="note">
            <v-icon size="17">mdi-information-outline</v-icon>
            <span>
              El posteo se publicará directamente en la Página de Facebook vinculada a tu conexión activa.
            </span>
          </div>
        </div>

        <div class="publish-card__form">
          <div class="network-picker">
            <span class="network-picker__label" id="publish-network-label">
              Red de destino
            </span>
            <div
              class="network-segmented"
              role="radiogroup"
              aria-labelledby="publish-network-label"
            >
              <button
                v-for="redItem in redesPublicables"
                :key="redItem.value"
                type="button"
                role="radio"
                class="network-segmented__btn"
                :class="{
                  'network-segmented__btn--active': publishTest.red === redItem.value,
                  [`network-segmented__btn--${redItem.value}`]: true,
                }"
                :aria-checked="publishTest.red === redItem.value"
                @click="emitField('red', redItem.value)"
              >
                <v-icon size="18">
                  {{ redItem.value === "instagram" ? "mdi-instagram" : "mdi-facebook" }}
                </v-icon>
                <span>{{ redItem.label }}</span>
              </button>
            </div>
          </div>

          <div class="publish-card__fields">
            <div class="publish-field publish-field--full">
              <v-textarea
                :model-value="publishTest.mensaje"
                label="Mensaje de prueba"
                rows="3"
                auto-grow
                density="comfortable"
                variant="outlined"
                hide-details
                prepend-inner-icon="mdi-message-text-outline"
                placeholder="Escribí el texto que querés verificar en la red seleccionada..."
                @update:model-value="emitField('mensaje', $event)"
              />
              <div class="field-counter">
                <span>{{ messageLength }} caracteres</span>
              </div>
            </div>

            <div class="publish-field" :class="{ 'publish-field--full': !requiresImage }">
              <v-text-field
                :model-value="publishTest.enlace"
                label="Enlace opcional"
                placeholder="https://tusitio.com/publicacion"
                density="compact"
                variant="outlined"
                clearable
                hide-details
                prepend-inner-icon="mdi-link-variant"
                @update:model-value="emitField('enlace', $event)"
              />
            </div>

            <div v-if="requiresImage" class="publish-field">
              <v-text-field
                :model-value="publishTest.imagen_url"
                label="URL de imagen (requerida)"
                placeholder="https://tudominio.com/imagen.jpg"
                density="compact"
                variant="outlined"
                clearable
                hide-details
                prepend-inner-icon="mdi-image-outline"
                @update:model-value="emitField('imagen_url', $event)"
              />
            </div>
          </div>

          <div class="publish-card__actions">
            <v-btn
              color="primary"
              variant="flat"
              rounded="lg"
              prepend-icon="mdi-send-outline"
              :loading="publishTest.loading"
              :disabled="!canSubmitPublishTest"
              @click="publicarPrueba"
            >
              Publicar prueba
            </v-btn>

            <div
              v-if="publishTest.status"
              class="publish-feedback"
              :class="publishTest.ok ? 'publish-feedback--ok' : 'publish-feedback--error'"
              role="status"
              aria-live="polite"
            >
              <v-icon size="16">
                {{ publishTest.ok ? "mdi-check-circle-outline" : "mdi-alert-circle-outline" }}
              </v-icon>
              <span>{{ publishTest.status }}</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="connections-card" aria-labelledby="connections-list-title">
      <div class="connections-card__header">
        <div>
          <p class="admin-eyebrow">Registro de integraciones</p>
          <h4 id="connections-list-title" class="connections-card__title">
            Conexiones configuradas
          </h4>
        </div>

        <span class="connections-card__badge">
          {{ rows.length }} en vista · {{ totalCount }} total
        </span>
      </div>

      <div class="connections-card__filters">
        <Buscador
          @refreshBuscador="buscar"
          :find="filters"
          titulo="Filtrar conexiones"
        />
      </div>

      <div class="connections-card__toolbar">
        <TotalPag :data="obj" @totalpage="totalPagina" />
      </div>

      <div class="connections-card__table">
        <Tabla
          :fields="fields"
          :data="rows"
          :opciones="tablaOpciones"
          name="tablaSocial"
          @ordenby="ordenby"
        >
          <template #red="props">
            <span
              class="network-chip"
              :class="`network-chip--${networkMeta(props.rowData.red).tone}`"
            >
              <v-icon size="14">{{ networkMeta(props.rowData.red).icon }}</v-icon>
              <span>{{ networkMeta(props.rowData.red).label }}</span>
            </span>
          </template>

          <template #estado="props">
            <span
              class="row-status"
              :class="Number(props.rowData.estado) === 1 ? 'row-status--active' : 'row-status--inactive'"
            >
              <span class="row-status__dot" aria-hidden="true" />
              {{ Number(props.rowData.estado) === 1 ? "Activo" : "Inactivo" }}
            </span>
          </template>

          <template #tipo_accion_publicar="props">
            <span class="action-type-chip">
              <v-icon size="14">{{ actionTypeMeta(props.rowData.tipo_accion_publicar).icon }}</v-icon>
              <span>{{ actionTypeMeta(props.rowData.tipo_accion_publicar).label }}</span>
            </span>
          </template>

          <template #accion="props">
            <div class="social-actions">
              <CrudButton
                v-if="objAcceso.modificacion ?? true"
                :conexion="props.rowData"
                tipo="Modificando"
                :page="page"
                @refresh="toUpdate"
              />

              <v-tooltip text="Reautorizar conexión por OAuth" location="top">
                <template #activator="{ props: tooltipProps }">
                  <v-btn
                    v-bind="tooltipProps"
                    size="small"
                    variant="tonal"
                    color="primary"
                    rounded="lg"
                    prepend-icon="mdi-connection"
                    :aria-label="`Reautorizar ${props.rowData.nombre_conexion || props.rowData.red} por OAuth`"
                    @click="oauthConnect(props.rowData.red)"
                  >
                    OAuth
                  </v-btn>
                </template>
              </v-tooltip>

              <v-tooltip
                :text="Number(props.rowData.estado) === 1 ? 'Desconectar cuenta activa' : 'Esta conexión ya está inactiva'"
                location="top"
              >
                <template #activator="{ props: tooltipProps }">
                  <v-btn
                    v-bind="tooltipProps"
                    size="small"
                    variant="tonal"
                    color="error"
                    rounded="lg"
                    icon="mdi-link-off"
                    :loading="disconnectingId !== null && disconnectingId === props.rowData.id"
                    :disabled="Number(props.rowData.estado) !== 1 || disconnectingId !== null"
                    :aria-label="`Desconectar ${props.rowData.nombre_conexion || props.rowData.red}`"
                    @click="desconectarConexion(props.rowData)"
                  />
                </template>
              </v-tooltip>

              <BotonEliminar
                v-if="objAcceso.eliminar ?? true"
                :id="props.rowData.id"
                :page="page"
                tipo="chico"
                @refresh="index"
              />
            </div>
          </template>
        </Tabla>

        <div v-if="rows.length === 0" class="table-empty-state" role="status">
          <v-icon size="24" class="table-empty-state__icon">
            mdi-connection
          </v-icon>
          <div>
            <p class="table-empty-state__title">No se encontraron conexiones</p>
            <p class="table-empty-state__text">
              Probá ajustando los filtros de búsqueda, conectando una red desde las tarjetas superiores o creando una conexión manual.
            </p>
          </div>
        </div>
      </div>

      <div class="connections-card__footer">
        <Paginacion :data="obj" @click="pagination" />
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed } from "vue";
import CrudButton from "../Crud/button.vue";
import BotonEliminar from "@Components/Otros/BtnDelete/index.vue";

const props = defineProps({
  publishTest: { type: Object, required: true },
  redesPublicables: { type: Array, required: true },
  publicarPrueba: { type: Function, required: true },
  buscar: { type: Function, required: true },
  filters: { type: Object, required: true },
  obj: { type: Object, required: true },
  totalPagina: { type: Function, required: true },
  fields: { type: Array, required: true },
  tablaOpciones: { type: Object, required: true },
  ordenby: { type: Function, required: true },
  objAcceso: { type: Object, required: true },
  page: { type: String, required: true },
  toUpdate: { type: Function, required: true },
  index: { type: Function, required: true },
  oauthConnect: { type: Function, required: true },
  desconectarConexion: { type: Function, required: true },
  pagination: { type: Function, required: true },
  disconnectingId: { type: [Number, String], default: null },
  hasActiveByRed: { type: Function, default: null },
});

const emit = defineEmits(["update-publish-field"]);

const rows = computed(() => (Array.isArray(props.obj?.data) ? props.obj.data : []));
const totalCount = computed(() => Number(props.obj?.total ?? rows.value.length));
const activeCount = computed(
  () => rows.value.filter((item) => Number(item.estado) === 1).length
);

const requiresImage = computed(() => props.publishTest.red === "instagram");
const messageLength = computed(() => String(props.publishTest.mensaje || "").length);

const selectedNetworkHasActive = computed(() => {
  if (typeof props.hasActiveByRed === "function") {
    return props.hasActiveByRed(props.publishTest.red);
  }
  return rows.value.some(
    (item) => item.red === props.publishTest.red && Number(item.estado) === 1
  );
});

const canSubmitPublishTest = computed(() => {
  if (props.publishTest.loading) return false;
  const hasMessage = String(props.publishTest.mensaje || "").trim().length > 0;
  if (!hasMessage) return false;
  if (requiresImage.value) {
    return String(props.publishTest.imagen_url || "").trim().length > 0;
  }
  return true;
});

function emitField(field, value) {
  emit("update-publish-field", { field, value: value ?? "" });
}

function networkMeta(red) {
  const normalized = String(red || "").toLowerCase();
  if (normalized === "instagram") {
    return { label: "Instagram", icon: "mdi-instagram", tone: "instagram" };
  }
  if (normalized === "facebook") {
    return { label: "Facebook", icon: "mdi-facebook", tone: "facebook" };
  }
  return {
    label: red || "Sin definir",
    icon: "mdi-earth",
    tone: "neutral",
  };
}

function actionTypeMeta(tipo) {
  const normalized = String(tipo || "").toLowerCase();
  if (normalized === "link") {
    return { label: "Enlace", icon: "mdi-link-variant" };
  }
  if (normalized === "icon") {
    return { label: "Ícono", icon: "mdi-star-circle-outline" };
  }
  if (normalized === "button") {
    return { label: "Botón", icon: "mdi-gesture-tap-button" };
  }
  return { label: tipo || "Botón", icon: "mdi-cursor-default-click-outline" };
}
</script>

<style scoped>
.admin-redes {
  --rs-surface: #ffffff;
  --rs-surface-subtle: #f8fafc;
  --rs-surface-muted: #f1f5f9;
  --rs-border: rgba(15, 23, 42, 0.09);
  --rs-border-strong: rgba(15, 23, 42, 0.16);
  --rs-ink: #0f172a;
  --rs-ink-secondary: #334155;
  --rs-muted: #64748b;
  --rs-accent: #2563eb;
  --rs-accent-soft: rgba(37, 99, 235, 0.09);
  --rs-success: #059669;
  --rs-success-soft: rgba(5, 150, 105, 0.11);
  --rs-warning: #d97706;
  --rs-warning-soft: rgba(217, 119, 6, 0.12);
  --rs-danger: #dc2626;
  --rs-danger-soft: rgba(220, 38, 38, 0.1);
  --rs-shadow-sm: 0 1px 2px rgba(15, 23, 42, 0.05), 0 1px 3px rgba(15, 23, 42, 0.04);
  --rs-focus: rgba(37, 99, 235, 0.45);
  --rs-facebook: #1877f2;
  --rs-facebook-soft: rgba(24, 119, 242, 0.11);
  --rs-instagram: #e1306c;
  --rs-instagram-soft: rgba(225, 48, 108, 0.11);

  display: grid;
  gap: 20px;
  padding: 6px 0 20px;
}

:global(.v-theme--dark .admin-redes) {
  --rs-surface: #141b26;
  --rs-surface-subtle: #0f1520;
  --rs-surface-muted: #1b2433;
  --rs-border: rgba(148, 163, 184, 0.16);
  --rs-border-strong: rgba(148, 163, 184, 0.28);
  --rs-ink: #f1f5f9;
  --rs-ink-secondary: #cbd5e1;
  --rs-muted: #94a3b8;
  --rs-accent: #60a5fa;
  --rs-accent-soft: rgba(96, 165, 250, 0.15);
  --rs-success: #34d399;
  --rs-success-soft: rgba(52, 211, 153, 0.16);
  --rs-warning: #fbbf24;
  --rs-warning-soft: rgba(251, 191, 36, 0.16);
  --rs-danger: #f87171;
  --rs-danger-soft: rgba(248, 113, 113, 0.16);
  --rs-shadow-sm: 0 1px 2px rgba(0, 0, 0, 0.3);
  --rs-focus: rgba(96, 165, 250, 0.55);
  --rs-facebook: #5aa3ff;
  --rs-facebook-soft: rgba(90, 163, 255, 0.18);
  --rs-instagram: #ff5d97;
  --rs-instagram-soft: rgba(255, 93, 151, 0.18);
}

.admin-eyebrow {
  margin: 0 0 3px;
  color: var(--rs-accent);
  font-size: 0.69rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.admin-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 14px;
  padding-top: 4px;
}

.admin-header__main {
  display: flex;
  align-items: flex-start;
  gap: 12px;
}

.admin-header__icon {
  display: grid;
  place-items: center;
  flex: 0 0 auto;
  width: 42px;
  height: 42px;
  border-radius: 12px;
  color: var(--rs-accent);
  background: var(--rs-accent-soft);
}

.admin-header__title {
  margin: 0;
  color: var(--rs-ink);
  font-size: 1.2rem;
  font-weight: 700;
  letter-spacing: -0.015em;
}

.admin-header__description {
  margin: 3px 0 0;
  color: var(--rs-muted);
  font-size: 0.84rem;
}

.admin-header__stats {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
}

.stat-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 5px 11px;
  border-radius: 999px;
  border: 1px solid var(--rs-border);
  background: var(--rs-surface);
  color: var(--rs-ink-secondary);
  font-size: 0.76rem;
  font-weight: 600;
}

.stat-pill--success {
  border-color: transparent;
  color: var(--rs-success);
  background: var(--rs-success-soft);
}

.stat-pill__dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: currentColor;
}

/* Publicación de prueba */
.publish-card {
  position: relative;
  border-radius: 18px;
  overflow: hidden;
  border: 1px solid var(--rs-border);
  background: var(--rs-surface);
  box-shadow: var(--rs-shadow-sm);
}

.publish-card__stripe {
  height: 3px;
  width: 100%;
  background: linear-gradient(90deg, #1877f2 0%, #2563eb 100%);
}

.publish-card--instagram .publish-card__stripe {
  background: linear-gradient(90deg, #f58529 0%, #dd2a7b 55%, #8134af 100%);
}

.publish-card__body {
  display: grid;
  grid-template-columns: minmax(240px, 0.78fr) minmax(0, 1.65fr);
  gap: 24px;
  padding: 22px;
}

.publish-card__aside {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding-right: 12px;
  border-right: 1px solid var(--rs-border);
}

.publish-card__heading {
  display: flex;
  align-items: center;
  gap: 11px;
}

.publish-card__icon {
  display: grid;
  place-items: center;
  flex: 0 0 auto;
  width: 38px;
  height: 38px;
  border-radius: 11px;
  color: var(--rs-facebook);
  background: var(--rs-facebook-soft);
}

.publish-card--instagram .publish-card__icon {
  color: var(--rs-instagram);
  background: var(--rs-instagram-soft);
}

.publish-card__title {
  margin: 0;
  color: var(--rs-ink);
  font-size: 1.02rem;
  font-weight: 700;
  letter-spacing: -0.01em;
}

.publish-card__copy {
  margin: 0;
  color: var(--rs-muted);
  font-size: 0.83rem;
  line-height: 1.55;
}

.publish-callout {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  padding: 10px 12px;
  border-radius: 11px;
  font-size: 0.78rem;
  line-height: 1.45;
}

.publish-callout--info {
  color: var(--rs-ink-secondary);
  background: var(--rs-surface-subtle);
  border: 1px solid var(--rs-border);
}

.publish-callout--warning {
  color: var(--rs-warning);
  background: var(--rs-warning-soft);
  font-weight: 500;
}

.publish-card__form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.network-picker {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 10px;
}

.network-picker__label {
  color: var(--rs-ink-secondary);
  font-size: 0.78rem;
  font-weight: 600;
}

.network-segmented {
  display: inline-flex;
  padding: 3px;
  border-radius: 11px;
  border: 1px solid var(--rs-border);
  background: var(--rs-surface-subtle);
  gap: 4px;
}

.network-segmented__btn {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 6px 14px;
  border: 0;
  border-radius: 8px;
  background: transparent;
  color: var(--rs-muted);
  font-size: 0.81rem;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.16s ease, color 0.16s ease, box-shadow 0.16s ease;
}

.network-segmented__btn:hover {
  color: var(--rs-ink);
}

.network-segmented__btn:focus-visible {
  outline: 2px solid var(--rs-focus);
  outline-offset: 2px;
}

.network-segmented__btn--active {
  background: var(--rs-surface);
  color: var(--rs-ink);
  box-shadow: var(--rs-shadow-sm);
}

.network-segmented__btn--active.network-segmented__btn--facebook {
  color: var(--rs-facebook);
}

.network-segmented__btn--active.network-segmented__btn--instagram {
  color: var(--rs-instagram);
}

.publish-card__fields {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.publish-field--full {
  grid-column: 1 / -1;
}

.field-counter {
  display: flex;
  justify-content: flex-end;
  margin-top: 4px;
  color: var(--rs-muted);
  font-size: 0.72rem;
}

.publish-card__actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  padding-top: 2px;
}

.publish-feedback {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 7px 12px;
  border-radius: 10px;
  font-size: 0.8rem;
  font-weight: 500;
  max-width: 100%;
  word-break: break-word;
}

.publish-feedback--ok {
  color: var(--rs-success);
  background: var(--rs-success-soft);
}

.publish-feedback--error {
  color: var(--rs-danger);
  background: var(--rs-danger-soft);
}

/* Tarjeta unificada de conexiones */
.connections-card {
  border-radius: 18px;
  border: 1px solid var(--rs-border);
  background: var(--rs-surface);
  box-shadow: var(--rs-shadow-sm);
  overflow: hidden;
}

.connections-card__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
  padding: 18px 20px 14px;
  border-bottom: 1px solid var(--rs-border);
}

.connections-card__title {
  margin: 0;
  color: var(--rs-ink);
  font-size: 1.04rem;
  font-weight: 700;
  letter-spacing: -0.01em;
}

.connections-card__badge {
  padding: 4px 10px;
  border-radius: 999px;
  background: var(--rs-surface-muted);
  color: var(--rs-muted);
  font-size: 0.75rem;
  font-weight: 600;
}

.connections-card__filters {
  padding: 14px 20px;
  background: var(--rs-surface-subtle);
  border-bottom: 1px solid var(--rs-border);
}

.connections-card__toolbar {
  padding: 10px 20px 4px;
}

.connections-card__table {
  padding: 8px 20px 14px;
}

.connections-card__table :deep(.table) {
  margin-bottom: 0;
  color: var(--rs-ink);
}

.connections-card__table :deep(.table thead th) {
  color: var(--rs-muted);
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  background: var(--rs-surface-subtle);
  border-bottom: 1px solid var(--rs-border-strong);
  padding: 10px 12px;
}

.connections-card__table :deep(.table tbody td) {
  color: var(--rs-ink-secondary);
  border-color: var(--rs-border);
  padding: 11px 12px;
  vertical-align: middle;
}

.connections-card__table :deep(.table-striped > tbody > tr:nth-of-type(odd) > *) {
  --bs-table-accent-bg: var(--rs-surface-subtle);
  background-color: var(--rs-surface-subtle);
  color: var(--rs-ink-secondary);
}

.connections-card__table :deep(.table tbody tr:hover > *) {
  background-color: var(--rs-surface-muted);
}

:global(.v-theme--dark .admin-redes .connections-card__table .table) {
  --bs-table-bg: #141b26;
  --bs-table-color: #cbd5e1;
  --bs-table-striped-bg: #0f1520;
  --bs-table-striped-color: #cbd5e1;
  --bs-table-hover-bg: #1b2433;
  --bs-table-hover-color: #f1f5f9;
  --bs-table-border-color: rgba(148, 163, 184, 0.16);
}

.connections-card__footer {
  padding: 10px 20px 16px;
  border-top: 1px solid var(--rs-border);
  background: var(--rs-surface-subtle);
}

.network-chip {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 0.75rem;
  font-weight: 600;
}

.network-chip--facebook {
  color: var(--rs-facebook);
  background: var(--rs-facebook-soft);
}

.network-chip--instagram {
  color: var(--rs-instagram);
  background: var(--rs-instagram-soft);
}

.network-chip--neutral {
  color: var(--rs-muted);
  background: var(--rs-surface-muted);
}

.row-status {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 0.74rem;
  font-weight: 600;
}

.row-status__dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: currentColor;
}

.row-status--active {
  color: var(--rs-success);
  background: var(--rs-success-soft);
}

.row-status--inactive {
  color: var(--rs-danger);
  background: var(--rs-danger-soft);
}

.action-type-chip {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 4px 9px;
  border-radius: 8px;
  background: var(--rs-surface-muted);
  color: var(--rs-ink-secondary);
  font-size: 0.74rem;
  font-weight: 600;
}

.social-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 6px;
}

.table-empty-state {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-top: 12px;
  padding: 16px 18px;
  border-radius: 12px;
  border: 1px dashed var(--rs-border-strong);
  background: var(--rs-surface-subtle);
}

.table-empty-state__icon {
  color: var(--rs-muted);
  flex: 0 0 auto;
}

.table-empty-state__title {
  margin: 0;
  color: var(--rs-ink);
  font-size: 0.88rem;
  font-weight: 700;
}

.table-empty-state__text {
  margin: 2px 0 0;
  color: var(--rs-muted);
  font-size: 0.8rem;
}

@media (max-width: 900px) {
  .publish-card__body {
    grid-template-columns: 1fr;
    gap: 18px;
    padding: 18px;
  }

  .publish-card__aside {
    padding-right: 0;
    padding-bottom: 14px;
    border-right: 0;
    border-bottom: 1px solid var(--rs-border);
  }
}

@media (max-width: 760px) {
  .publish-card__fields {
    grid-template-columns: 1fr;
  }

  .connections-card__header,
  .connections-card__filters,
  .connections-card__toolbar,
  .connections-card__table,
  .connections-card__footer {
    padding-left: 14px;
    padding-right: 14px;
  }

  .social-actions {
    justify-content: flex-start;
  }
}

@media (prefers-reduced-motion: reduce) {
  .network-segmented__btn {
    transition: none;
  }
}
</style>
