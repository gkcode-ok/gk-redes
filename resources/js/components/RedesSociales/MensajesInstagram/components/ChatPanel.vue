<template>
  <v-card class="chat-panel" :class="`chat-panel--${network}`" rounded="xl" elevation="0">
    <v-toolbar density="comfortable" class="chat-header">
      <div class="avatar-ring mr-2">
        <v-avatar size="36" class="chat-avatar">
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
        <span class="network-badge">
          <v-icon :icon="network === 'instagram' ? 'mdi-instagram' : 'mdi-facebook'" size="11" />
        </span>
      </div>
      <div>
        <div class="chat-name">{{ conversation?.name || 'Selecciona una conversación' }}</div>
        <div class="chat-meta">{{ conversation?.username || '' }}</div>
      </div>
      <v-spacer />
      <v-chip
        v-if="conversation?.online"
        size="x-small"
        color="success"
        variant="tonal"
      >
        Online
      </v-chip>
    </v-toolbar>

    <v-divider />

    <div ref="messagesBox" class="chat-messages">
      <template v-if="conversation">
        <div v-for="(message, index) in conversation.messages" :key="message.id" class="message-row">
          <div v-if="shouldShowDate(message, conversation.messages, index)" class="date-separator">
            <span>{{ message.dateLabel }}</span>
          </div>
          <div class="bubble-wrap" :class="message.from === 'agent' ? 'bubble-wrap--out' : 'bubble-wrap--in'">
            <v-avatar size="28" class="message-avatar">
              <v-img
                v-if="message.avatar"
                :src="message.avatar"
                :alt="message.senderName || 'Usuario'"
                referrerpolicy="no-referrer"
                crossorigin="anonymous"
                cover
              >
                <template #error><v-icon size="18">mdi-account</v-icon></template>
              </v-img>
              <v-icon v-else size="18">mdi-account</v-icon>
            </v-avatar>
            <div class="bubble" :class="message.from === 'agent' ? 'bubble--out' : 'bubble--in'">
              <div v-if="message.type === 'image'" class="bubble-image-wrap">
                <v-img :src="message.attachment" class="bubble-image" cover @click="openPreview(message.attachment)" />
              </div>
              <div v-else>{{ message.text }}</div>
              <div class="bubble-time">{{ message.time }}</div>
            </div>
          </div>
        </div>

        <div v-if="conversation.typing" class="typing-indicator">
          Escribiendo...
        </div>
      </template>

      <div v-else class="chat-empty">Selecciona una conversacion para iniciar.</div>
    </div>

    <v-divider />

    <div class="chat-composer">
      <v-textarea
        v-model="draft"
        rows="2"
        max-rows="4"
        auto-grow
        density="comfortable"
        variant="outlined"
        hide-details
        placeholder="Escribe un mensaje"
        :disabled="!conversation"
        class="composer-input"
        @keydown.enter.exact.prevent="submit"
      />

      <div class="composer-actions">
        <v-tooltip text="Adjuntar archivo">
          <template #activator="{ props: tooltipProps }">
            <v-btn
              v-bind="tooltipProps"
              icon
              variant="tonal"
              class="attach-btn"
              :disabled="!conversation"
              @click="pickAttachment"
            >
              <v-icon>mdi-paperclip</v-icon>
            </v-btn>
          </template>
        </v-tooltip>

        <v-btn class="send-btn" prepend-icon="mdi-send" :disabled="!conversation" @click="submit">
          ENVIAR
        </v-btn>
      </div>
    </div>

    <input
      ref="fileInput"
      type="file"
      accept="image/*"
      class="d-none"
      @change="onFileSelected"
    />

    <v-dialog v-model="preview.open" max-width="720">
      <v-card>
        <v-img :src="preview.src" max-height="520" cover />
        <v-card-actions>
          <v-spacer />
          <v-btn variant="text" @click="preview.open = false">Cerrar</v-btn>
        </v-card-actions>
      </v-card>
    </v-dialog>
  </v-card>
</template>

<script setup>
import { nextTick, ref, watch } from 'vue';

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

const emit = defineEmits(['send']);

const draft = ref('');
const fileInput = ref(null);
const pendingAttachment = ref(null);
const messagesBox = ref(null);
const preview = ref({ open: false, src: '' });

watch(
  () => props.conversation?.messages?.length,
  async () => {
    await nextTick();
    scrollToBottom();
  }
);

watch(
  () => props.conversation?.id,
  async () => {
    await nextTick();
    scrollToBottom();
  }
);

function scrollToBottom() {
  if (!messagesBox.value) return;
  messagesBox.value.scrollTop = messagesBox.value.scrollHeight;
}

function pickAttachment() {
  fileInput.value?.click();
}

function onFileSelected(event) {
  const file = event?.target?.files?.[0];
  if (event?.target) event.target.value = '';
  if (!file) return;

  const reader = new FileReader();
  reader.onload = (e) => {
    pendingAttachment.value = e?.target?.result || null;
    submit();
  };
  reader.readAsDataURL(file);
}

function submit() {
  if (!props.conversation) return;
  const text = draft.value.trim();
  if (!text && !pendingAttachment.value) return;

  emit('send', {
    text,
    attachment: pendingAttachment.value,
  });

  draft.value = '';
  pendingAttachment.value = null;
}

function openPreview(src) {
  preview.value = { open: true, src };
}

function shouldShowDate(message, messages, index) {
  return index === 0 || message.dateLabel !== messages[index - 1]?.dateLabel;
}
</script>

<style scoped>
.chat-panel {
  /* --- base tokens (compartidos con ConversationListPanel y ContactDetailsPanel) --- */
  --surface-canvas: #0e1318;
  --surface-panel: #161c24;
  --surface-elevated: #1d242d;
  --border-subtle: rgba(255, 255, 255, 0.08);
  --border-soft: rgba(255, 255, 255, 0.14);
  --text-primary: #f5f7fa;
  --text-secondary: #9aa5b1;
  --text-tertiary: #6b7684;

  /* --- paletas de red --- */
  --ig-primary: #e1306c;
  --ig-gradient: linear-gradient(135deg, #833ab4 0%, #e1306c 55%, #f77737 100%);
  --ig-soft: rgba(225, 48, 108, 0.1);

  --fb-primary: #1877f2;
  --fb-gradient: linear-gradient(135deg, #1877f2 0%, #0c63d4 100%);
  --fb-soft: rgba(24, 119, 242, 0.1);

  height: 100%;
  border: 1px solid var(--border-subtle);
  background: var(--surface-canvas);
  display: grid;
  grid-template-rows: auto auto 1fr auto auto;
}

.chat-panel--instagram {
  --network-primary: var(--ig-primary);
  --network-gradient: var(--ig-gradient);
  --network-soft: var(--ig-soft);
}

.chat-panel--facebook {
  --network-primary: var(--fb-primary);
  --network-gradient: var(--fb-gradient);
  --network-soft: var(--fb-soft);
}

.chat-header {
  padding-inline: 14px;
  min-height: 72px;
  background: var(--surface-elevated);
  border-bottom: 1px solid var(--border-subtle);
}

.avatar-ring {
  position: relative;
  padding: 2px;
  border-radius: 50%;
  background: var(--network-gradient);
  display: inline-flex;
}

.chat-avatar {
  border: 2px solid var(--surface-elevated);
}

.network-badge {
  position: absolute;
  bottom: -2px;
  right: -2px;
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background: var(--network-primary);
  color: #fff;
  display: grid;
  place-items: center;
  border: 2px solid var(--surface-elevated);
}

.chat-name {
  font-weight: 700;
  color: var(--text-primary);
}

.chat-meta {
  font-size: 0.78rem;
  color: var(--text-tertiary);
}

.chat-messages {
  padding: 16px 24px;
  overflow: auto;
  background: radial-gradient(circle at 12% 0%, var(--network-soft), transparent 45%),
    linear-gradient(180deg, var(--surface-canvas) 0%, #0a0e13 100%);
}

.chat-messages::-webkit-scrollbar {
  width: 6px;
}

.chat-messages::-webkit-scrollbar-thumb {
  background: var(--border-soft);
  border-radius: 4px;
}

.message-row {
  display: block;
}

.date-separator {
  display: flex;
  justify-content: center;
  margin: 16px 0 14px;
  color: var(--text-tertiary);
  font-size: 0.72rem;
  font-weight: 600;
}

.date-separator span {
  padding: 4px 12px;
  border-radius: 999px;
  background: var(--surface-panel);
}

.bubble-wrap {
  display: flex;
  align-items: flex-end;
  gap: 7px;
  margin-bottom: 4px;
}

.bubble-wrap--out {
  justify-content: flex-end;
}

.bubble-wrap--out .message-avatar {
  order: 2;
}

.bubble {
  max-width: min(78%, 680px);
  padding: 10px 14px 8px;
  font-size: 0.9rem;
  line-height: 1.4;
  border: none;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.12), 0 1px 2px rgba(0, 0, 0, 0.08);
}

.bubble--in {
  background: var(--surface-elevated);
  color: var(--text-primary);
  border-radius: 18px 18px 18px 4px;
}

.bubble--out {
  background: var(--network-primary);
  color: #ffffff;
  border-radius: 18px 18px 4px 18px;
}

.bubble-time {
  margin-top: 4px;
  font-size: 0.7rem;
  text-align: right;
  color: var(--text-tertiary);
  white-space: nowrap;
  font-weight: 500;
}

.bubble--out .bubble-time {
  color: rgba(255, 255, 255, 0.85);
}

.message-avatar {
  border: 2px solid var(--surface-canvas);
  box-shadow: 0 2px 7px rgba(0, 0, 0, 0.25);
  flex: 0 0 auto;
}

.bubble-image-wrap {
  cursor: pointer;
}

.bubble-image {
  width: 240px;
  height: 180px;
  border-radius: 10px;
  margin-bottom: 6px;
}

.typing-indicator {
  font-size: 0.78rem;
  color: var(--network-primary);
  padding-left: 4px;
}

.chat-empty {
  display: grid;
  place-items: center;
  height: 100%;
  color: var(--text-tertiary);
}

.chat-composer {
  display: grid;
  gap: 10px;
  padding: 12px 14px;
  background: var(--surface-elevated);
  border-top: 1px solid var(--border-subtle);
}

.composer-input :deep(.v-field) {
  background: var(--surface-panel);
  border-radius: 22px;
}

.composer-input :deep(.v-field__outline) {
  --v-field-border-color: var(--border-soft) !important;
}

.composer-input :deep(.v-field--focused .v-field__outline) {
  --v-field-border-color: var(--network-primary) !important;
}

.composer-input :deep(textarea),
.composer-input :deep(.v-field__input),
.composer-input :deep(.v-icon) {
  color: var(--text-primary) !important;
}

.composer-input :deep(textarea::placeholder) {
  color: var(--text-tertiary);
  opacity: 1;
}

.composer-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

.attach-btn {
  background: var(--surface-panel) !important;
  color: var(--network-primary) !important;
}

.send-btn {
  background: var(--network-gradient) !important;
  color: #fff !important;
  font-weight: 700;
}

.chat-panel--facebook .send-btn {
  background: var(--network-primary) !important;
}
</style>