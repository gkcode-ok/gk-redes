<template>
  <div class="admin-redes">
    <div class="social-heading">
      <div class="social-heading__icon">
        <v-icon icon="mdi-share-variant-outline" size="22" />
      </div>
      <div>
        <p class="social-heading__eyebrow">Administración de redes</p>
        <h3>Conexiones sociales</h3>
        <p class="social-heading__description">
          Gestioná tus conexiones y verificá su publicación desde un mismo lugar.
        </p>
      </div>
    </div>

    <section class="social-publish-panel" aria-labelledby="social-publish-title">
      <div class="social-publish-panel__header">
        <div class="social-publish-panel__title-row">
          <div class="social-publish-panel__icon">
            <v-icon icon="mdi-send-outline" size="19" />
          </div>
          <div>
            <p class="social-publish-panel__eyebrow">Verificación rápida</p>
            <h4 id="social-publish-title">Publicación de prueba</h4>
          </div>
        </div>
        <p>
          Enviá una publicación real usando la conexión OAuth activa de la red seleccionada.
        </p>
      </div>
      <div class="social-publish-panel__form">
        <div class="social-publish-panel__fields">
          <v-select
            v-model="publishTest.red"
            :items="redesPublicables"
            item-title="label"
            item-value="value"
            label="Red"
            density="compact"
            variant="outlined"
            hide-details
            prepend-inner-icon="mdi-earth"
          />
          <v-textarea
            v-model="publishTest.mensaje"
            label="Mensaje de prueba"
            rows="2"
            auto-grow
            density="comfortable"
            variant="outlined"
            hide-details
            prepend-inner-icon="mdi-message-text-outline"
          />
          <v-text-field
            v-model="publishTest.enlace"
            label="Enlace opcional"
            density="compact"
            variant="outlined"
            hide-details
            prepend-inner-icon="mdi-link-variant"
          />
          <v-text-field
            v-if="publishTest.red === 'instagram'"
            v-model="publishTest.imagen_url"
            label="Imagen URL (requerida para Instagram)"
            density="compact"
            variant="outlined"
            hide-details
            prepend-inner-icon="mdi-image-outline"
          />
        </div>
        <div class="social-publish-panel__actions">
          <v-btn
            color="primary"
            prepend-icon="mdi-send"
            :loading="publishTest.loading"
            :disabled="publishTest.loading || !publishTest.mensaje"
            @click="publicarPrueba"
          >
            Publicar prueba
          </v-btn>
          <v-chip
            v-if="publishTest.status"
            size="small"
            variant="tonal"
            :color="publishTest.ok ? 'success' : 'error'"
            class="social-publish-panel__status"
            :prepend-icon="publishTest.ok ? 'mdi-check-circle-outline' : 'mdi-alert-circle-outline'"
          >
            {{ publishTest.status }}
          </v-chip>
        </div>
      </div>
    </section>

    <section class="social-section social-filter">
      <div class="social-section__header">
        <div>
          <p class="social-section__eyebrow">Listado</p>
          <h4>Conexiones configuradas</h4>
        </div>
        <v-icon icon="mdi-tune-variant" size="20" />
      </div>
      <Buscador
        @refreshBuscador="buscar"
        :find="filters"
        titulo="Buscador conexiones"
      />
    </section>

    <TotalPag :data="obj" @totalpage="totalPagina" />

    <section class="social-section social-table">
      <Tabla
        :fields="fields"
        :data="obj.data || []"
        :opciones="TablaOpciones"
        name="tablaSocial"
        @ordenby="ordenby"
      >
        <template #red="props">
          <v-chip size="small" color="secondary" variant="tonal">
            {{ props.rowData.red }}
          </v-chip>
        </template>

        <template #estado="props">
          <v-chip
            size="small"
            :color="Number(props.rowData.estado) === 1 ? 'success' : 'error'"
            variant="tonal"
          >
            {{ Number(props.rowData.estado) === 1 ? "Activo" : "Inactivo" }}
          </v-chip>
        </template>

        <template #tipo_accion_publicar="props">
          <v-chip size="small" color="info" variant="tonal">{{
            props.rowData.tipo_accion_publicar
          }}</v-chip>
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
            <BotonEliminar
              v-if="objAcceso.eliminar ?? true"
              :id="props.rowData.id"
              :page="page"
              tipo="chico"
              @refresh="index"
            />
            <v-btn
              size="small"
              variant="tonal"
              color="primary"
              prepend-icon="mdi-connection"
              @click="oauthConnect(props.rowData.red)"
            >
              Re-OAuth
            </v-btn>
            <v-btn
              size="small"
              variant="tonal"
              color="error"
              prepend-icon="mdi-link-off"
              @click="desconectarConexion(props.rowData)"
            >
              Desconectar
            </v-btn>
          </div>
        </template>
      </Tabla>
    </section>

    <Paginacion :data="obj" @click="pagination" />
  </div>
</template>

<script setup>
import CrudButton from "../Crud/button.vue";
import BotonEliminar from "@Components/Otros/BtnDelete/index.vue";

defineProps({
  publishTest: { type: Object, required: true },
  redesPublicables: { type: Array, required: true },
  publicarPrueba: { type: Function, required: true },
  buscar: { type: Function, required: true },
  filters: { type: Object, required: true },
  obj: { type: Object, required: true },
  totalPagina: { type: Function, required: true },
  fields: { type: Array, required: true },
  TablaOpciones: { type: Object, required: true },
  ordenby: { type: Function, required: true },
  objAcceso: { type: Object, required: true },
  page: { type: String, required: true },
  toUpdate: { type: Function, required: true },
  index: { type: Function, required: true },
  oauthConnect: { type: Function, required: true },
  desconectarConexion: { type: Function, required: true },
  pagination: { type: Function, required: true },
});
</script>

<style scoped>
.admin-redes {
  --social-ink: #172033;
  --social-muted: #607089;
  --social-border: rgba(31, 41, 55, 0.14);
  --social-primary: #315cce;
  display: grid;
  gap: 16px;
  padding: 4px 2px 18px;
}

.social-heading {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 4px 2px 2px;
}

.social-heading__icon,
.social-publish-panel__icon {
  display: grid;
  place-items: center;
  flex: 0 0 auto;
  color: var(--social-primary);
  background: rgba(49, 92, 206, 0.1);
  border-radius: 11px;
}

.social-heading__icon {
  width: 42px;
  height: 42px;
}

.social-heading__eyebrow,
.social-publish-panel__eyebrow,
.social-section__eyebrow {
  margin: 0 0 3px;
  color: var(--social-primary);
  font-size: 0.68rem;
  font-weight: 700;
  letter-spacing: 0.09em;
  text-transform: uppercase;
}

.social-heading h3,
.social-publish-panel h4,
.social-section h4 {
  margin: 0;
  color: var(--social-ink);
  font-weight: 700;
  letter-spacing: -0.015em;
}

.social-heading h3 {
  font-size: 1.25rem;
}

.social-heading__description {
  margin: 3px 0 0;
  color: var(--social-muted);
  font-size: 0.84rem;
}

.social-publish-panel {
  display: grid;
  grid-template-columns: minmax(220px, 0.7fr) minmax(0, 1.8fr);
  gap: 24px;
  padding: 20px;
  border: 1px solid #273754;
  border-radius: 18px;
  background: linear-gradient(135deg, #1b2941 0%, #202f49 62%, #263957 100%);
  box-shadow: 0 12px 26px rgba(15, 23, 42, 0.16);
}

.social-publish-panel__header {
  align-self: center;
  max-width: 340px;
}

.social-publish-panel__title-row {
  display: flex;
  align-items: center;
  gap: 10px;
}

.social-publish-panel__icon {
  width: 34px;
  height: 34px;
  border-radius: 10px;
}

.social-publish-panel h4 {
  color: #f8fafc;
}

.social-publish-panel__eyebrow {
  color: #9dbaff;
}

.social-publish-panel__form {
  display: grid;
  gap: 12px;
}

.social-publish-panel__fields {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}

.social-publish-panel__fields :deep(.v-textarea) {
  grid-column: 1 / -1;
}

.social-publish-panel__actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px;
}

.social-publish-panel__status {
  max-width: 100%;
  white-space: normal;
}

.social-publish-panel p {
  margin: 12px 0 0;
  color: #bdc9db;
  font-size: 0.82rem;
  line-height: 1.55;
}

.social-publish-panel__fields :deep(.v-field) {
  color: #f8fafc;
  background: rgba(9, 16, 30, 0.38);
  border-color: rgba(190, 207, 236, 0.34);
}

.social-publish-panel__fields :deep(.v-field:hover) {
  border-color: rgba(190, 207, 236, 0.62);
}

.social-publish-panel__fields :deep(.v-field--focused) {
  border-color: #8eafff;
  box-shadow: 0 0 0 2px rgba(142, 175, 255, 0.18);
}

.social-publish-panel__fields :deep(.v-field__input),
.social-publish-panel__fields :deep(input),
.social-publish-panel__fields :deep(textarea),
.social-publish-panel__fields :deep(.v-select__selection-text),
.social-publish-panel__fields :deep(.v-icon) {
  color: #f8fafc;
}

.social-publish-panel__fields :deep(.v-label),
.social-publish-panel__fields :deep(.v-field__input::placeholder),
.social-publish-panel__fields :deep(input::placeholder),
.social-publish-panel__fields :deep(textarea::placeholder) {
  color: #b8c4d7;
  opacity: 1;
}

.social-section {
  padding: 16px;
  border: 1px solid var(--social-border);
  border-radius: 16px;
  background: #f2f5f9;
  box-shadow: 0 5px 18px rgba(31, 41, 55, 0.06);
}

.social-section__header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 12px;
  color: var(--social-muted);
}

.social-actions {
  display: flex;
  align-items: center;
  justify-content: flex-end;
  flex-wrap: wrap;
  gap: 8px;
}

@media (max-width: 760px) {
  .social-publish-panel {
    grid-template-columns: 1fr;
    gap: 16px;
    padding: 16px;
  }

  .social-publish-panel__header {
    max-width: none;
  }

  .social-publish-panel__fields {
    grid-template-columns: 1fr;
  }

  .social-publish-panel__fields :deep(.v-textarea) {
    grid-column: auto;
  }

  .social-actions {
    justify-content: flex-start;
  }
}
</style>
