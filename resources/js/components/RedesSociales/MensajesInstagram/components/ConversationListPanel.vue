<template>
  <div class="panel-left" :class="`panel-left--${network}`">
    <div class="panel-left__brand">
      <span class="panel-left__brand-icon-wrap">
        <v-icon :icon="network === 'instagram' ? 'mdi-instagram' : 'mdi-facebook'" size="16" />
      </span>
      <span class="panel-left__brand-label">{{ network === 'instagram' ? 'Instagram' : 'Facebook' }}</span>
    </div>

    <!-- Buscador -->
    <v-text-field
      :model-value="search"
      @update:model-value="$emit('update:search', $event)"
      prepend-inner-icon="mdi-magnify"
      density="compact"
      variant="outlined"
      hide-details
      placeholder="Buscar conversaciones"
      class="mb-3 search-field"
    />

    <v-list class="conversation-list" lines="three" density="comfortable">
      <!-- Iteramos sobre filteredConversations en lugar de conversations directamente -->
      <v-list-item
        v-for="conversation in filteredConversations"
        :key="conversation.id"
        :active="conversation.id === selectedId"
        rounded="xl"
        class="conversation-item"
        @click="$emit('select', conversation.id)"
      >
        <template #prepend>
          <div class="avatar-ring">
            <v-badge
              :model-value="conversation.online"
              dot
              color="success"
              location="bottom end"
              offset-x="3"
              offset-y="3"
            >
              <v-avatar size="42">
                <v-img
                  v-if="conversation.avatar"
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
            </v-badge>
          </div>
        </template>

        <v-list-item-title class="list-name">{{ conversation.name }}</v-list-item-title>
        <div class="list-username">{{ conversation.username }}</div>
        <v-list-item-subtitle class="list-subtitle">
          {{ conversation.lastMessage }}
        </v-list-item-subtitle>

        <template #append>
          <div class="list-append">
            <span class="list-date">{{ conversation.date }}</span>
            <v-badge
              v-if="conversation.unread"
              :content="conversation.unread"
              color="error"
              inline
            />
          </div>
        </template>
      </v-list-item>

      <!-- Estado vacío cuando no hay conversaciones o no hay resultados en la búsqueda -->
      <v-list-item v-if="!filteredConversations.length" class="empty-item" rounded="xl">
        <template #prepend>
          <v-icon
            :icon="network === 'instagram' ? 'mdi-instagram' : 'mdi-facebook'"
            size="28"
            class="empty-icon"
          />
        </template>
        <v-list-item-title class="empty-title">
          {{ search ? 'Sin resultados' : 'Sin conversaciones sincronizadas' }}
        </v-list-item-title>
        <v-list-item-subtitle class="empty-subtitle">
          {{ search ? 'No se encontraron conversaciones con esa búsqueda.' : `Conecta ${network === 'instagram' ? 'Instagram Business' : 'Facebook'} y usa Actualizar conversaciones.` }}
        </v-list-item-subtitle>
      </v-list-item>
    </v-list>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  conversations: {
    type: Array,
    default: () => [],
  },
  selectedId: {
    type: [Number, String],
    default: null,
  },
  search: {
    type: String,
    default: '',
  },
  network: {
    type: String,
    default: 'instagram',
  },
});

defineEmits(['select', 'update:search']);

// Propiedad computada que filtra la lista en base al texto de búsqueda
const filteredConversations = computed(() => {
  const query = props.search?.trim().toLowerCase() || '';
  
  if (!query) return props.conversations;
  
  return props.conversations.filter(c => {
    const nameMatch = c.name?.toLowerCase().includes(query);
    const usernameMatch = c.username?.toLowerCase().includes(query);
    return nameMatch || usernameMatch;
  });
});
</script>

<style scoped>
.panel-left {
  --surface-canvas: #0e1318;
  --surface-panel: #161c24;
  --surface-elevated: #1d242d;
  --surface-hover: #232b35;
  --border-subtle: rgba(255, 255, 255, 0.08);
  --border-soft: rgba(255, 255, 255, 0.14);
  --text-primary: #f5f7fa;
  --text-secondary: #9aa5b1;
  --text-tertiary: #6b7684;

  --ig-primary: #e1306c;
  --ig-gradient: linear-gradient(135deg, #833ab4 0%, #e1306c 55%, #f77737 100%);
  --ig-soft: rgba(225, 48, 108, 0.14);

  --fb-primary: #0084FF;
  --fb-gradient: linear-gradient(135deg, #0084FF 0%, #0060cb 100%);
  --fb-soft: rgba(0, 132, 255, 0.14);

  padding: 14px;
  height: 100%;
  background: var(--surface-canvas);
  display: flex;
  flex-direction: column;
}

.panel-left--instagram {
  --network-primary: var(--ig-primary);
  --network-gradient: var(--ig-gradient);
  --network-soft: var(--ig-soft);
}

.panel-left--facebook {
  --network-primary: var(--fb-primary);
  --network-gradient: var(--fb-gradient);
  --network-soft: var(--fb-soft);
}

.panel-left__brand {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 12px;
  padding: 0 2px;
}

.panel-left__brand-icon-wrap {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 26px;
  height: 26px;
  border-radius: 8px;
  background: var(--network-gradient);
  color: #fff;
}

.panel-left__brand-label {
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--text-secondary);
}

.search-field {
  flex: none; /* Esto evita que el input se estire verticalmente */
}

.search-field :deep(.v-field) {
  background: var(--surface-panel);
  border-radius: 22px;
  font-size: 0.85rem;
}

.search-field :deep(.v-field__outline) {
  --v-field-border-color: var(--border-soft) !important;
}

.search-field :deep(.v-field--focused .v-field__outline) {
  --v-field-border-color: var(--network-primary) !important;
}

.search-field :deep(.v-field__input) {
  min-height: 38px;
  padding-top: 6px;
  padding-bottom: 6px;
  font-size: 0.85rem;
  line-height: 1.3;
}

.search-field :deep(input) {
  font-size: 0.85rem;
}

.search-field :deep(.v-field__prepend-inner) {
  padding-top: 6px;
}

.search-field :deep(.v-icon) {
  font-size: 18px;
}

.panel-left :deep(input) {
  color: var(--text-primary);
}

.conversation-list {
  flex: 1;
  overflow: auto;
  padding-right: 4px;
  background: transparent;
}

.conversation-list::-webkit-scrollbar {
  width: 6px;
}

.conversation-list::-webkit-scrollbar-thumb {
  background: var(--border-soft);
  border-radius: 4px;
}

.conversation-item {
  margin-bottom: 8px;
  background: var(--surface-panel);
  border: 1px solid transparent;
  transition: border-color 0.15s ease, background 0.15s ease;
}

.conversation-list :deep(.v-list-item) {
  min-height: 64px;
  padding-block: 8px;
}

.conversation-list :deep(.v-list-item-title) {
  font-size: 0.88rem;
  line-height: 1.25;
}

.conversation-item:hover {
  background: var(--surface-hover);
}

.conversation-list :deep(.v-list-item--active.conversation-item) {
  background: var(--network-soft);
  border-color: var(--network-primary);
}

.avatar-ring {
  padding: 2px;
  border-radius: 50%;
  background: var(--network-gradient);
  display: inline-flex;
}

.list-name {
  font-weight: 700;
  color: var(--text-primary);
  white-space: normal;
  overflow: visible;
  text-overflow: clip;
}

.list-username {
  color: var(--text-tertiary);
  font-size: 0.72rem;
  line-height: 1.2;
  margin-top: 2px;
}

.list-subtitle {
  font-size: 0.85rem;
  color: var(--text-secondary);
  line-height: 1.3;
}

.list-append {
  display: grid;
  justify-items: end;
  gap: 6px;
}

.list-date {
  font-size: 0.72rem;
  color: var(--text-tertiary);
}

.empty-item {
  min-height: 120px;
  display: grid;
  align-content: center;
  background: var(--surface-panel);
}

.empty-icon {
  color: var(--network-primary);
  opacity: 0.75;
}

.empty-title {
  font-weight: 700;
  color: var(--text-primary);
}

.empty-subtitle {
  color: var(--text-secondary);
}
</style>