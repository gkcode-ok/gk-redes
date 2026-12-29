<template>
  <v-card class="details-panel" :class="`details-panel--${network}`" elevation="0" rounded="xl">
    <v-card-text v-if="conversation">
      <div class="details-panel__heading">
        <v-icon :icon="network === 'instagram' ? 'mdi-instagram' : 'mdi-facebook'" size="14" class="mr-1" />
        DETALLES DEL CLIENTE
      </div>
      <div class="details-head">
        <div class="profile-avatar-container">
          <v-avatar size="74" class="profile-avatar">
            <v-img
              v-if="conversation.avatar"
              :src="conversation.avatar"
              :alt="`Imagen de ${conversation.name}`"
              referrerpolicy="no-referrer"
              crossorigin="anonymous"
              cover
            >
              <template #error>
                <div class="profile-avatar-fallback">
                  <v-icon size="36">mdi-account</v-icon>
                </div>
              </template>
            </v-img>
            <div v-else class="profile-avatar-fallback">
              <v-icon size="36">mdi-account</v-icon>
            </div>
          </v-avatar>
        </div>
        <div>
          <div class="details-name">{{ conversation.name }}</div>
          <div class="details-user">{{ conversation.username }}</div>
        </div>
      </div>

      <v-divider class="my-4 details-divider" />

      <v-list density="compact" class="px-0 details-info-list">
        <v-list-item title="Primer contacto" :subtitle="conversation.firstContact" />
      </v-list>

      <div class="mb-3">
        <div class="section-label">ESTADO</div>
        <v-select
          :model-value="conversation.status"
          @update:model-value="$emit('update-status', $event)"
          :items="statusOptions"
          density="compact"
          variant="outlined"
          hide-details
          class="status-select mb-4"
        />
      </div>

      <!-- Implementación de Expansion Panels para mantener la interfaz limpia -->
      <v-expansion-panels variant="accordion" class="details-accordion" multiple>
        <v-expansion-panel elevation="0" bg-color="transparent">
          <template #title>
            <div class="section-label mb-0">ETIQUETAS</div>
          </template>
          <template #text>
            <div class="tag-wrap">
              <v-chip
                v-for="tag in conversation.tags"
                :key="tag"
                size="small"
                variant="tonal"
                closable
                class="detail-tag"
                @click:close="removeTag(tag)"
              >
                {{ tag }}
              </v-chip>
            </div>
          </template>
        </v-expansion-panel>

        <v-expansion-panel elevation="0" bg-color="transparent">
          <template #title>
            <div class="section-label mb-0">NOTAS DE SEGUIMIENTO</div>
          </template>
          <template #text>
            <v-textarea
              :model-value="conversation.notes"
              @update:model-value="$emit('update-notes', $event)"
              rows="4"
              auto-grow
              density="comfortable"
              variant="outlined"
              hide-details
              class="notes-textarea"
            />
          </template>
        </v-expansion-panel>
      </v-expansion-panels>

      <v-btn class="profile-button mt-4" block prepend-icon="mdi-account-eye" @click="dialog = true">
        VER PERFIL COMPLETO
      </v-btn>
    </v-card-text>

    <v-card-text v-else class="details-empty">
      Selecciona una conversación para ver detalle del cliente.
    </v-card-text>

    <v-dialog v-model="dialog" max-width="520">
      <v-card class="profile-dialog" :class="`profile-dialog--${network}`">
        <v-card-title class="profile-dialog__header">
          <v-avatar size="42" class="mr-3 profile-avatar-dialog">
            <v-img
              v-if="conversation?.avatar"
              :src="conversation.avatar"
              referrerpolicy="no-referrer"
              crossorigin="anonymous"
              cover
            >
              <template #error>
                <v-icon>mdi-account</v-icon>
              </template>
            </v-img>
            <v-icon v-else>mdi-account</v-icon>
          </v-avatar>
          <span>Perfil del cliente</span>
        </v-card-title>
        <v-card-text class="pt-4">
          <p class="mb-2"><strong>Nombre:</strong> {{ conversation?.name }}</p>
          <p class="mb-2"><strong>{{ network === 'facebook' ? 'Facebook' : 'Instagram' }}:</strong> {{ conversation?.username }}</p>
          <p class="mb-2"><strong>Estado:</strong> {{ conversation?.status }}</p>
          <p class="mb-2"><strong>Primer contacto:</strong> {{ conversation?.firstContact }}</p>
        </v-card-text>
        <v-card-actions class="profile-dialog__footer">
          <v-spacer />
          <v-btn variant="text" @click="dialog = false">Cerrar</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </v-card>
</template>

<script setup>
import { ref } from 'vue';

const props = defineProps({
  conversation: {
    type: Object,
    default: null,
  },
  network: {
    type: String,
    default: 'instagram',
  },
});

const emit = defineEmits(['update-notes', 'update-status', 'remove-tag']);

const dialog = ref(false);
const statusOptions = ['Sin clasificar', 'Nuevo', 'En seguimiento', 'Cliente', 'Cerrado'];

function removeTag(tag) {
  emit('remove-tag', tag);
}
</script>

<style scoped>
.details-panel {
  --surface-canvas: #0e1318;
  --surface-panel: #161c24;
  --border-subtle: rgba(255, 255, 255, 0.08);
  --border-soft: rgba(255, 255, 255, 0.14);
  --text-primary: #f5f7fa;
  --text-secondary: #9aa5b1;
  --text-tertiary: #6b7684;

  --ig-primary: #e1306c;
  --ig-gradient: linear-gradient(135deg, #833ab4 0%, #e1306c 55%, #f77737 100%);
  --ig-soft: rgba(225, 48, 108, 0.12);

  /* Actualizado al azul de Messenger */
  --fb-primary: #0084FF;
  --fb-gradient: linear-gradient(135deg, #0084FF 0%, #0060cb 100%);
  --fb-soft: rgba(0, 132, 255, 0.12);

  border: 1px solid var(--border-subtle);
  height: 100%;
  background: var(--surface-canvas);
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
}

.details-panel--instagram {
  --network-primary: var(--ig-primary);
  --network-gradient: var(--ig-gradient);
  --network-soft: var(--ig-soft);
}

.details-panel--facebook {
  --network-primary: var(--fb-primary);
  --network-gradient: var(--fb-gradient);
  --network-soft: var(--fb-soft);
}

.details-head {
  display: flex;
  align-items: center;
  gap: 16px;
}

.details-panel__heading {
  display: flex;
  align-items: center;
  margin-bottom: 20px;
  font-size: 0.7rem;
  font-weight: 800;
  letter-spacing: 0.15em;
  color: var(--network-primary);
  text-transform: uppercase;
}

.profile-avatar-container {
  padding: 2.5px;
  background: var(--network-gradient);
  border-radius: 50%;
  display: inline-flex;
  box-shadow: 0 4px 12px var(--network-soft);
}

.profile-avatar {
  background: var(--surface-panel);
  border: 2px solid var(--surface-canvas);
}

.profile-avatar-fallback {
  display: grid;
  place-items: center;
  width: 100%;
  height: 100%;
  color: #fff;
  background: var(--network-gradient);
}

.details-name {
  font-size: 1.05rem;
  font-weight: 600;
  color: var(--text-primary);
  line-height: 1.3;
}

.details-user {
  font-size: 0.83rem;
  font-weight: 500;
  color: var(--network-primary);
  margin-top: 2px;
}

.section-label {
  font-size: 0.68rem;
  font-weight: 700;
  color: var(--text-secondary);
  margin-bottom: 8px;
  letter-spacing: 0.1em;
}

/* Estilos para el Expansion Panel (Acordeón) */
.details-accordion :deep(.v-expansion-panel-title) {
  padding: 0 0 12px 0;
  min-height: 38px;
}

.details-accordion :deep(.v-expansion-panel-title__overlay) {
  display: none; /* Quitamos el efecto hover nativo en el título del acordeón */
}

.details-accordion :deep(.v-expansion-panel-text__wrapper) {
  padding: 0 0 16px 0;
}

.status-select :deep(.v-field) {
  background: var(--surface-panel) !important;
  border-radius: 10px !important;
  color: var(--text-primary) !important;
  transition: all 0.2s ease;
}

.status-select :deep(.v-field__outline) {
  --v-field-border-color: var(--border-soft) !important;
  --v-field-border-opacity: 1 !important;
}

.status-select :deep(.v-field:hover .v-field__outline) {
  --v-field-border-color: var(--network-primary) !important;
}

.status-select :deep(.v-field--focused .v-field__outline) {
  --v-field-border-color: var(--network-primary) !important;
}

.status-select :deep(.v-field__input),
.status-select :deep(.v-select__selection),
.status-select :deep(.v-select__selection-text) {
  color: var(--text-primary) !important;
  font-weight: 500 !important;
  font-size: 0.88rem !important;
  opacity: 1 !important;
}

.status-select :deep(.v-field__append-inner .v-icon) {
  color: var(--text-secondary) !important;
  opacity: 1 !important;
}

.notes-textarea :deep(.v-field) {
  background: var(--surface-panel) !important;
  border-radius: 10px !important;
  transition: all 0.2s ease;
}

.notes-textarea :deep(.v-field__outline) {
  --v-field-border-color: var(--border-soft) !important;
  --v-field-border-opacity: 1 !important;
}

.notes-textarea :deep(.v-field:hover .v-field__outline) {
  --v-field-border-color: var(--network-primary) !important;
}

.notes-textarea :deep(.v-field--focused .v-field__outline) {
  --v-field-border-color: var(--network-primary) !important;
}

.notes-textarea :deep(textarea) {
  color: var(--text-primary) !important;
  font-size: 0.85rem !important;
}

.profile-button {
  background: var(--network-gradient) !important;
  color: #ffffff !important;
  font-weight: 700 !important;
  font-size: 0.82rem !important;
  letter-spacing: 0.08em;
  box-shadow: 0 4px 15px var(--network-soft);
  border-radius: 10px;
  text-transform: none;
  height: 42px;
}

.details-panel--facebook .profile-button {
  background: var(--network-primary) !important;
}

.tag-wrap {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.detail-tag {
  background: var(--network-soft) !important;
  color: var(--network-primary) !important;
  border: 1px solid var(--network-soft) !important;
  font-weight: 500;
  border-radius: 8px;
}

.details-empty {
  color: var(--text-tertiary);
  min-height: 220px;
  display: grid;
  place-items: center;
  font-size: 0.9rem;
}

.details-panel :deep(.v-list),
.details-panel :deep(.v-list-item) {
  background: transparent;
  color: var(--text-primary);
}

.details-panel :deep(.v-list-item-title) {
  color: var(--text-secondary) !important;
  font-weight: 500 !important;
  font-size: 0.78rem !important;
}

.details-panel :deep(.v-list-item-subtitle) {
  color: var(--text-primary) !important;
  font-weight: 600 !important;
  font-size: 0.9rem !important;
  margin-top: 2px;
}

.details-divider {
  border-color: var(--border-subtle) !important;
}

.profile-dialog {
  background: var(--surface-panel, #161c24) !important;
  color: #f8fafc !important;
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 16px !important;
  box-shadow: 0 16px 40px rgba(0, 0, 0, 0.4) !important;
}

.profile-dialog__header {
  display: flex;
  align-items: center;
  color: #fff;
  background: linear-gradient(135deg, #833ab4 0%, #e1306c 55%, #f77737 100%);
  font-weight: 600;
  font-size: 1rem;
  padding: 16px 20px;
}

.profile-dialog--facebook .profile-dialog__header {
  background: linear-gradient(135deg, #0084FF 0%, #0060cb 100%);
}

.profile-dialog__footer {
  background: rgba(0, 0, 0, 0.15);
  border-top: 1px solid rgba(255, 255, 255, 0.06);
  padding: 12px 20px;
}

.profile-dialog__footer :deep(.v-btn) {
  color: #e1306c !important;
  font-weight: 600 !important;
  text-transform: none;
}

.profile-dialog--facebook .profile-dialog__footer :deep(.v-btn) {
  color: #0084FF !important;
}
</style>