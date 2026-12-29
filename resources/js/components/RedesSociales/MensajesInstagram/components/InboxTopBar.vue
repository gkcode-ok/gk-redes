<template>
  <div class="inbox-topbar" :class="`inbox-topbar--${network}`">
    <v-toolbar density="comfortable" color="#161c24" class="topbar-main" elevation="1">
      <v-avatar color="rgba(255, 255, 255, 0.08)" size="34" class="mr-3">
        <v-icon :color="network === 'facebook' ? '#4593ff' : '#e1306c'">
          {{ network === 'facebook' ? 'mdi-facebook' : 'mdi-instagram' }}
        </v-icon>
      </v-avatar>

      <div>
        <div class="topbar-title">{{ network === 'facebook' ? 'Facebook Messenger' : 'Instagram Business' }}</div>
        <div class="topbar-subtitle">{{ account.username }}</div>
      </div>

      <v-spacer />

      <v-chip
        :color="isConnected ? 'success' : 'warning'"
        variant="tonal"
        size="small"
        :prepend-icon="isConnected ? 'mdi-check-circle' : 'mdi-alert-circle-outline'"
      >
        {{ account.status }}
      </v-chip>

      <v-btn
        v-if="!isConnected"
        class="ml-2"
        color="primary"
        variant="flat"
        prepend-icon="mdi-connection"
        @click="$emit('connect')"
      >
        Conectar {{ network === 'facebook' ? 'Facebook' : 'Instagram' }}
      </v-btn>
    </v-toolbar>

    <v-toolbar density="compact" color="#302e4d" class="topbar-actions">
      <v-btn variant="text" prepend-icon="mdi-refresh" :disabled="!isConnected || loading" @click="$emit('refresh')">
        ACTUALIZAR CONVERSACIONES
      </v-btn>
      <v-btn variant="text" prepend-icon="mdi-email-check-outline" :disabled="!isConnected" @click="$emit('mark-read')">
        MARCAR COMO LEÍDO
      </v-btn>
      <v-btn variant="text" prepend-icon="mdi-archive-outline" :disabled="!isConnected" @click="$emit('archive')">
        ARCHIVAR
      </v-btn>

      <v-menu>
        <template #activator="{ props: menuProps }">
          <v-btn v-bind="menuProps" variant="text" prepend-icon="mdi-filter-variant">
            FILTRAR
          </v-btn>
        </template>
        <v-list density="compact" min-width="180">
          <v-list-item title="Todos" @click="$emit('filter', 'all')" />
          <v-list-item title="No leidos" @click="$emit('filter', 'unread')" />
          <v-list-item title="Online" @click="$emit('filter', 'online')" />
        </v-list>
      </v-menu>

      <v-spacer />

      <v-text-field
        :model-value="search"
        @update:model-value="$emit('update:search', $event)"
        prepend-inner-icon="mdi-magnify"
        density="compact"
        variant="outlined"
        hide-details
        placeholder="Buscar"
        max-width="260"
      />

      <v-tooltip text="Buscar conversaciones por nombre o usuario">
        <template #activator="{ props: tooltipProps }">
          <v-btn icon="mdi-information-outline" v-bind="tooltipProps" variant="text" />
        </template>
      </v-tooltip>
    </v-toolbar>
  </div>
</template>

<script setup>
defineProps({
  network: {
    type: String,
    default: 'instagram',
  },
  account: {
    type: Object,
    default: () => ({ username: '@sin_conexion', status: 'Sin conexion' }),
  },
  isConnected: {
    type: Boolean,
    default: false,
  },
  loading: {
    type: Boolean,
    default: false,
  },
  search: {
    type: String,
    default: '',
  },
});

defineEmits(['refresh', 'mark-read', 'archive', 'filter', 'update:search', 'connect']);
</script>

<style scoped>
.inbox-topbar {
  border: 1px solid #39434f;
  border-radius: 14px;
  overflow: hidden;
  margin-bottom: 12px;
  background: #0b0f14;
}

.inbox-topbar--instagram { --network-primary: #c13584; --network-dark: #833ab4; --network-soft: #fff0f7; }
.inbox-topbar--facebook { --network-primary: #1877f2; --network-dark: #0d5dcc; --network-soft: #eef5ff; }

.topbar-main  {
  padding-left: 16px;
  padding-right: 16px;
  /* Opcional: si quieres que no ocupe el 100% exacto y respete los márgenes */
 
}

.topbar-actions {
  gap: 8px;
  padding: 4px 8px;
  background: linear-gradient(100deg, #245da9 0%, #356cc1 52%, #274e91 100%) !important;
  border-top: 1px solid rgba(117, 166, 235, 0.4);
}

.topbar-actions :deep(.v-btn) {
  color: #f1f4fb;
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0.04em;
}

.topbar-actions :deep(.v-btn:disabled) {
  color: #9299b0;
}

.topbar-actions :deep(.v-field) {
  color: #f5f7fb;
  border-color: rgba(229, 235, 247, 0.46);
  background: rgba(10, 20, 38, 0.28);
  border-radius: 8px;
}

.topbar-actions :deep(input),
.topbar-actions :deep(.v-icon),
.topbar-actions :deep(.v-field__input) {
  color: #f5f7fb;
}

.topbar-actions :deep(input::placeholder) {
  color: #c3c9d9;
  opacity: 1;
}

.topbar-title {
  font-size: 0.92rem;
  font-weight: 700;
  color: #f5f7fa;
}

.topbar-subtitle {
  font-size: 0.79rem;
  color: #9ba4af;
}
</style>
