<template>
  <section class="ig-messages-module" :class="`network-${network}`">
    <InboxTopBar
      :account="connectedAccount"
      :network="network"
      :is-connected="isConnected"
      :search="globalSearch"
      :loading="loading"
      @update:search="globalSearch = $event"
      @refresh="manualRefresh"
      @mark-read="markActiveAsRead"
      @archive="archiveActive"
      @filter="activeFilter = $event"
      @connect="connectNetwork"
    />

    <div class="ig-layout">
      <v-navigation-drawer
        v-model="leftDrawer"
        permanent
        class="ig-drawer ig-drawer-left"
        style="left: 0px;"
        width="0"


      >
        <ConversationListPanel
          :conversations="filteredConversations"
          :selected-id="activeConversationId"
          :search="globalSearch"
          :network="network"
          @update:search="globalSearch = $event"
          @select="setActiveConversation"
        />
      </v-navigation-drawer>

      <main class="ig-center">
        <ChatPanel
          :conversation="activeConversation"
          :network="network"
          @send="sendMessage"
        />
      </main>

      <v-navigation-drawer
        v-model="rightDrawer"
        location="right"
        permanent
        class="ig-drawer ig-drawer-right"
        width="0"
      >
        <ContactDetailsPanel
          :conversation="activeConversation"
          :network="network"
          @update-notes="updateNotes"
          @update-status="updateStatus"
          @remove-tag="removeTag"
        />
      </v-navigation-drawer>
    </div>
  </section>
</template>

<script setup>
import { computed, getCurrentInstance, onMounted, onUnmounted, ref, watch } from 'vue';
import InboxTopBar from './components/InboxTopBar.vue';
import ConversationListPanel from './components/ConversationListPanel.vue';
import ChatPanel from './components/ChatPanel.vue';
import ContactDetailsPanel from './components/ContactDetailsPanel.vue';

const props = defineProps({
  network: {
    type: String,
    default: 'instagram',
  },
  instagramConnection: {
    type: Object,
    default: null,
  },
  oauthConnect: {
    type: Function,
    default: null,
  },
  isActive: {
    type: Boolean,
    default: true,
  },
});

const leftDrawer = ref(true);
const rightDrawer = ref(true);
const globalSearch = ref('');
const activeFilter = ref('all');
const instance = getCurrentInstance();
const $gkaxios = instance?.proxy?.$gkaxios;
const $gkalert = instance?.proxy?.$gkalert;

const loading = ref(false);
const conversations = ref([]);
const refreshInterval = 30000;
let refreshTimer = null;

const activeConversationId = ref(null);

const isConnected = computed(() => {
  return !!props.instagramConnection && Number(props.instagramConnection?.estado) === 1;
});

const network = computed(() => props.network === 'facebook' ? 'facebook' : 'instagram');

const connectedAccount = computed(() => {
  const meta = props.instagramConnection?.metadatos || {};
  const instagramMeta = meta?.instagram || {};
  const oauthUser = meta?.oauth_user || {};
  const usernameRaw =
    instagramMeta?.username ||
    oauthUser?.username ||
    props.instagramConnection?.nombre_conexion ||
    'sin_usuario';

  return {
    platform: network.value === 'facebook' ? 'Facebook Messenger' : 'Instagram Business',
    username: `@${String(usernameRaw).replace(/^@/, '')}`,
    status: isConnected.value ? 'Conectado' : 'Sin conexion',
  };
});

watch(
  () => [props.instagramConnection?.id, props.isActive],
  () => {
    if (props.isActive) {
      refreshConversations();
      startAutoRefresh();
    } else {
      stopAutoRefresh();
    }
  },
  { immediate: true }
);

onMounted(() => {
  document.addEventListener('visibilitychange', handleVisibilityChange);
});

onUnmounted(() => {
  stopAutoRefresh();
  document.removeEventListener('visibilitychange', handleVisibilityChange);
});

const activeConversation = computed(() => {
  return conversations.value.find((item) => item.id === activeConversationId.value) || null;
});

const filteredConversations = computed(() => {
  const term = globalSearch.value.trim().toLowerCase();

  return conversations.value.filter((conversation) => {
    const inSearch =
      !term ||
      conversation.name.toLowerCase().includes(term) ||
      conversation.username.toLowerCase().includes(term) ||
      conversation.lastMessage.toLowerCase().includes(term);

    const inFilter =
      activeFilter.value === 'all' ||
      (activeFilter.value === 'unread' && conversation.unread > 0) ||
      (activeFilter.value === 'online' && conversation.online);

    return inSearch && inFilter;
  });
});

function setActiveConversation(id) {
  activeConversationId.value = id;
}

async function refreshConversations({ notify = false } = {}) {
  if (!props.isActive || (typeof document !== 'undefined' && document.visibilityState === 'hidden') || loading.value) return;

  if (!isConnected.value || !$gkaxios?.get) {
    conversations.value = [];
    activeConversationId.value = null;
    return;
  }

  loading.value = true;
  try {
    const endpoint = network.value === 'facebook'
      ? '/home/RedesSociales/facebook/messages'
      : '/home/RedesSociales/instagram/messages';
    const response = await $gkaxios.get(endpoint, {
      params: {
        conexion_id: props.instagramConnection?.id,
      },
    });

    if (Number(response?.status) === -1 && notify) {
      $gkalert?.error?.(response?.descripcion || 'No se pudieron obtener las conversaciones.');
    }

    const rows = Array.isArray(response?.data)
      ? response.data
      : Array.isArray(response?.data?.data)
        ? response.data.data
        : [];

    const ownAccountId = network.value === 'facebook'
      ? props.instagramConnection?.identificador
      : props.instagramConnection?.metadatos?.instagram?.id || props.instagramConnection?.identificador;
    const selectedId = activeConversationId.value;
    const previous = new Map(conversations.value.map((item) => [item.id, item]));

    conversations.value = rows.map((row) => {
      const next = normalizeConversationRow(row, ownAccountId);
      const prev = previous.get(next.id);
      if (prev) {
        // Conserva el estado local (clasificación, etiquetas, notas) entre actualizaciones.
        next.status = prev.status;
        next.tags = prev.tags;
        next.notes = prev.notes;
      }
      return next;
    });
    activeConversationId.value = conversations.value.some((item) => item.id === selectedId)
      ? selectedId
      : conversations.value[0]?.id || null;
  } catch (error) {
    conversations.value = [];
    activeConversationId.value = null;
    if (notify) {
      $gkalert?.error?.(error?.response?.data?.descripcion || 'No se pudieron obtener las conversaciones.');
    }
  } finally {
    loading.value = false;
  }
}

function manualRefresh() {
  return refreshConversations({ notify: true });
}

function markActiveAsRead() {
  if (!activeConversation.value) return;
  activeConversation.value.unread = 0;
}

function archiveActive() {
  if (!activeConversation.value) return;
  conversations.value = conversations.value.filter((item) => item.id !== activeConversation.value.id);
  activeConversationId.value = conversations.value[0]?.id || null;
}

function connectNetwork() {
  if (typeof props.oauthConnect === 'function') {
    props.oauthConnect(network.value);
  }
}

async function sendMessage(payload) {
  if (!activeConversation.value || loading.value) return;
  if (!payload?.text) {
    if (payload?.attachment) {
      $gkalert?.warning?.('El envío de archivos adjuntos aún no está disponible.');
    }
    return;
  }

  loading.value = true;
  try {
    const endpoint = network.value === 'facebook'
      ? '/home/RedesSociales/facebook/messages'
      : '/home/RedesSociales/instagram/messages';
    const response = await $gkaxios.post(endpoint, {
      conexion_id: props.instagramConnection?.id,
      recipient_id: activeConversation.value.recipientId,
      text: payload.text,
    });

    const result = response?.data?.status !== undefined ? response.data : response;
    if (Number(result?.status) !== 0) {
      throw new Error(result?.descripcion || 'Meta no aceptó el mensaje.');
    }

    const now = new Date();

    activeConversation.value.messages.push({
      id: `m-${Date.now()}`,
      from: 'agent',
      text: payload.text,
      time: formatMessageDateTime(now),
      dateLabel: formatMessageDay(now),
      type: 'text',
      avatar: props.instagramConnection?.url_perfil || '/images/avatar-default.png',
      senderName: connectedAccount.value.username,
    });

    activeConversation.value.lastMessage = payload.text;
    activeConversation.value.date = formatMessageDateTime(now);
    $gkalert?.success?.('Mensaje enviado correctamente.');
  } catch (error) {
    $gkalert?.error?.(error?.response?.data?.descripcion || error?.message || 'No se pudo enviar el mensaje.');
  } finally {
    loading.value = false;
  }
}

function startAutoRefresh() {
  stopAutoRefresh();
  if (!props.isActive || typeof document === 'undefined' || typeof window === 'undefined' || document.visibilityState === 'hidden') return;

  refreshTimer = window.setInterval(() => {
    if (props.isActive && document.visibilityState === 'visible') {
      refreshConversations();
    }
  }, refreshInterval);
}

function stopAutoRefresh() {
  if (refreshTimer !== null) {
    window.clearInterval(refreshTimer);
    refreshTimer = null;
  }
}

function handleVisibilityChange() {
  if (document.visibilityState === 'visible' && props.isActive) {
    refreshConversations();
    startAutoRefresh();
  } else {
    stopAutoRefresh();
  }
}

function updateStatus(value) {
  if (!activeConversation.value) return;
  activeConversation.value.status = value;
}

function removeTag(tag) {
  if (!activeConversation.value) return;
  activeConversation.value.tags = (activeConversation.value.tags || []).filter((item) => item !== tag);
}

function updateNotes(value) {
  if (!activeConversation.value) return;
  activeConversation.value.notes = value;
}

function normalizeConversationRow(row, ownAccountId = null) {
  const messages = normalizeMetaCollection(row?.messages)
    .slice()
    .sort((a, b) => getMessageTimestamp(a) - getMessageTimestamp(b));
  const participants = normalizeMetaCollection(row?.participants);
  const last = messages[messages.length - 1] || {};
  const contact = participants.find((participant) => String(participant?.id || '') !== String(ownAccountId || '')) || participants[0] || {};
  const username =
    row?.username ||
    row?.instagram_username ||
    contact?.username ||
    contact?.name ||
    contact?.id ||
    row?.name ||
    'usuario';
  const contactName = row?.name || row?.full_name || contact?.name || username;

  return {
    id: row?.id,
    name: contactName,
    username: `@${String(username).replace(/^@/, '')}`,
    recipientId: row?.recipient_id || contact?.id || row?.id,
    avatar: row?.avatar || row?.profile_picture || row?.profile_pic || contact?.profile_picture || contact?.profile_pic || contact?.picture?.data?.url || contact?.picture?.url || '/images/avatar-default.png',
    lastMessage: last?.message || last?.text || row?.last_message || 'Sin mensajes',
    date: formatMessageDateTime(row?.date || row?.updated_time || row?.updated_at),
    unread: Number(row?.unread || 0),
    online: !!row?.online,
    firstContact: formatMessageDateTime(row?.first_contact || row?.created_time || row?.created_at),
    status: row?.status || 'Sin clasificar',
    tags: Array.isArray(row?.tags) ? row.tags : [],
    notes: row?.notes || '',
    typing: !!row?.typing,
    messages: messages.map((msg, index) => {
      const isAgent = isOwnMessage(msg, ownAccountId);
      const sender = resolveMessageSender(msg, participants);

      return {
      id: msg?.id || `${row?.id || 'conv'}-${index}`,
      from: isAgent ? 'agent' : 'client',
      text: msg?.message || msg?.text || '',
      time: formatMessageDateTime(msg?.time || msg?.created_time || msg?.created_at),
      dateLabel: formatMessageDay(msg?.time || msg?.created_time || msg?.created_at),
      type: msg?.type || (msg?.attachment ? 'image' : 'text'),
      attachment: msg?.attachment || msg?.image_url || null,
      avatar: sender?.profile_picture || sender?.profile_pic || sender?.picture?.data?.url || sender?.picture?.url || (isAgent ? (props.instagramConnection?.url_perfil || '/images/avatar-default.png') : (contact?.profile_picture || contact?.picture?.data?.url || contact?.picture?.url || '/images/avatar-default.png')),
      senderName: sender?.name || sender?.username || sender?.id || (isAgent ? connectedAccount.value.username : contactName),
    };
    }),
  };
}

function getMessageTimestamp(message) {
  const timestamp = Date.parse(message?.created_time || message?.created_at || message?.time || '');
  return Number.isNaN(timestamp) ? 0 : timestamp;
}

function isOwnMessage(message, ownAccountId) {
  if (message?.is_outbound) return true;
  const senderId = typeof message?.from === 'object' ? message.from?.id : message?.from;
  return !!ownAccountId && String(senderId || '') === String(ownAccountId);
}

function resolveMessageSender(message, participants) {
  const sender = typeof message?.from === 'object' ? message.from : null;
  const senderId = sender?.id || (typeof message?.from === 'string' ? message.from : null);
  return participants.find((participant) => String(participant?.id || '') === String(senderId || '')) || sender || {};
}

function formatMessageDateTime(value) {
  if (!value) return '-';
  const date = value instanceof Date ? value : new Date(value);
  if (Number.isNaN(date.getTime())) return String(value);
  return new Intl.DateTimeFormat('es-AR', {
    day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit',
  }).format(date).replace(',', '');
}

function formatMessageDay(value) {
  if (!value) return '-';
  const date = value instanceof Date ? value : new Date(value);
  if (Number.isNaN(date.getTime())) return String(value);
  return new Intl.DateTimeFormat('es-AR', {
    day: 'numeric', month: 'long', year: 'numeric',
  }).format(date);
}

function normalizeMetaCollection(value) {
  if (Array.isArray(value)) return value;
  if (Array.isArray(value?.data)) return value.data;
  return [];
}
</script>

<style scoped>
.ig-messages-module {
  display: grid;
  gap: 12px;
  background: #0a1018;
  border-radius: 16px;
  padding: 0;
  width: 100%;
  border: 1px solid #252a31;
  box-shadow: 0 18px 42px rgba(0, 0, 0, 0.22);
}

.ig-layout {
  display: grid;
  grid-template-columns: minmax(280px, 320px) minmax(0, 1fr) minmax(280px, 320px);
  gap: 10px;
  min-height: 76vh;
  width: 100%;
}

.ig-drawer {
  position: relative !important;
  transform: none !important;
  border-radius: 14px;
  border: 1px solid #39434f;
  box-shadow: none;
  height: 100%;
}

.ig-center {
  min-width: 0;
}

@media (max-width: 1320px) {
  .ig-layout {
    grid-template-columns: minmax(250px, 280px) minmax(0, 1fr) minmax(250px, 280px);
  }
}

@media (max-width: 1080px) {
  .ig-layout {
    grid-template-columns: 1fr;
  }

  .ig-drawer {
    width: 100% !important;
    max-width: 100% !important;
  }
}
</style>
