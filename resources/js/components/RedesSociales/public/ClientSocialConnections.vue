<template>
  <section class="social-channels" aria-label="Canales sociales OAuth">
    <div class="social-grid">
      <article
        v-for="card in cards"
        :key="card.red"
        class="channel-card"
        :class="{
          'channel-card--active': hasActiveByRed(card.red),
          [`channel-card--${card.red}`]: true,
        }"
        :style="{ '--channel-gradient': card.gradient }"
      >
        <div class="channel-card__accent" aria-hidden="true" />

        <div class="channel-card__content">
          <header class="channel-card__header">
            <div class="channel-card__identity">
              <div class="channel-card__brand-badge" aria-hidden="true">
                <v-icon size="24" color="white">{{ card.icon }}</v-icon>
              </div>
              <div class="channel-card__titles">
                <h3 class="channel-card__name">{{ card.nombre }}</h3>
                <p class="channel-card__subtitle">
                  {{ card.subtitulo || defaultSubtitle(card.red) }}
                </p>
              </div>
            </div>

            <span
              class="status-pill"
              :class="`status-pill--${statusInfo(card.red).tone}`"
            >
              <span class="status-pill__dot" aria-hidden="true" />
              {{ statusInfo(card.red).label }}
            </span>
          </header>

          <p class="channel-card__description">{{ card.descripcion }}</p>

          <div
            v-if="shouldShowConnectedProfile(card.red)"
            class="channel-profile"
          >
            <div class="channel-profile__top">
              <div class="channel-profile__account">
                <v-icon size="16" class="channel-profile__verified">
                  mdi-check-decagram
                </v-icon>
                <div class="channel-profile__names">
                  <span class="channel-profile__name">
                    {{ connectedProfile(card.red).name }}
                  </span>
                  <span
                    v-if="connectedProfile(card.red).username"
                    class="channel-profile__handle"
                  >
                    @{{ connectedProfile(card.red).username }}
                  </span>
                </div>
              </div>

              <a
                v-if="connectedProfile(card.red).urlPerfil"
                :href="connectedProfile(card.red).urlPerfil"
                target="_blank"
                rel="noopener noreferrer"
                class="channel-profile__external"
                :aria-label="`Abrir perfil de ${card.nombre} en una pestaña nueva`"
              >
                <span>Ver perfil</span>
                <v-icon size="14">mdi-open-in-new</v-icon>
              </a>
            </div>

            <dl class="channel-profile__meta">
              <div
                v-if="connectedProfile(card.red).id"
                class="channel-profile__item"
              >
                <dt>ID de cuenta</dt>
                <dd class="channel-profile__id-wrap">
                  <code class="channel-profile__code">
                    {{ connectedProfile(card.red).id }}
                  </code>
                  <button
                    type="button"
                    class="copy-btn"
                    :aria-label="`Copiar ID de cuenta de ${card.nombre}`"
                    @click="copyAccountId(card.red, connectedProfile(card.red).id)"
                  >
                    <v-icon size="14">
                      {{ copiedRed === card.red ? "mdi-check" : "mdi-content-copy" }}
                    </v-icon>
                    <span v-if="copiedRed === card.red" class="copy-btn__label">
                      Copiado
                    </span>
                  </button>
                </dd>
              </div>

              <div
                v-if="connectedProfile(card.red).email"
                class="channel-profile__item"
              >
                <dt>Email</dt>
                <dd>{{ connectedProfile(card.red).email }}</dd>
              </div>

              <div
                v-if="connectedProfile(card.red).syncLabel"
                class="channel-profile__item"
              >
                <dt>Última sincronización</dt>
                <dd>{{ connectedProfile(card.red).syncLabel }}</dd>
              </div>

              <div
                v-if="connectedProfile(card.red).expiry"
                class="channel-profile__item"
              >
                <dt>Vigencia del token</dt>
                <dd>
                  <span
                    class="expiry-badge"
                    :class="`expiry-badge--${connectedProfile(card.red).expiry.tone}`"
                  >
                    {{ connectedProfile(card.red).expiry.label }}
                  </span>
                </dd>
              </div>
            </dl>

            <div
              v-if="card.red === 'instagram' || connectedProfile(card.red).provider"
              class="channel-profile__tags"
            >
              <span
                v-if="connectedProfile(card.red).provider"
                class="meta-tag"
              >
                OAuth: {{ connectedProfile(card.red).provider }}
              </span>
              <span v-if="card.red === 'instagram'" class="meta-tag meta-tag--accent">
                instagram_business_basic
              </span>
            </div>
          </div>

          <div v-else class="channel-empty">
            <v-icon size="18" class="channel-empty__icon">
              mdi-link-variant-plus
            </v-icon>
            <p class="channel-empty__text">
              Autorizá tu cuenta de {{ card.nombre }} con OAuth para habilitar
              publicaciones automáticas y gestión de mensajes.
            </p>
          </div>

          <footer class="channel-card__footer">
            <span class="channel-card__count">
              <v-icon size="15">mdi-database-outline</v-icon>
              {{ countByRed(card.red) }}
              {{ countByRed(card.red) === 1 ? "conexión" : "conexiones" }}
            </span>

            <div class="channel-card__actions">
              <v-btn
                v-if="hasActiveByRed(card.red)"
                size="small"
                variant="tonal"
                color="error"
                rounded="lg"
                prepend-icon="mdi-link-off"
                :loading="isDisconnecting(card.red)"
                :disabled="disconnectingId !== null"
                @click="desconectarConexion(firstByRed(card.red))"
              >
                Desconectar
              </v-btn>

              <v-btn
                size="small"
                :variant="hasActiveByRed(card.red) ? 'tonal' : 'flat'"
                color="primary"
                rounded="lg"
                prepend-icon="mdi-connection"
                @click="oauthConnect(card.red)"
              >
                {{ firstByRed(card.red) ? "Reconectar" : "Conectar" }}
              </v-btn>
            </div>
          </footer>
        </div>
      </article>
    </div>
  </section>
</template>

<script setup>
import { onUnmounted, ref } from "vue";

const props = defineProps({
  cards: { type: Array, required: true },
  countByRed: { type: Function, required: true },
  hasActiveByRed: { type: Function, required: true },
  firstByRed: { type: Function, required: true },
  oauthConnect: { type: Function, required: true },
  desconectarConexion: { type: Function, required: true },
  disconnectingId: { type: [Number, String], default: null },
});

const copiedRed = ref(null);
let copyTimer = null;

onUnmounted(() => {
  if (copyTimer) {
    clearTimeout(copyTimer);
    copyTimer = null;
  }
});

function defaultSubtitle(red) {
  return red === "instagram"
    ? "Cuenta profesional e Instagram Login"
    : "Fan Pages, publicación y Messenger";
}

function statusInfo(red) {
  if (props.hasActiveByRed(red)) {
    return { label: "Conectado", tone: "success" };
  }
  if (props.countByRed(red) > 0) {
    return { label: "Inactiva", tone: "warning" };
  }
  return { label: "Sin conectar", tone: "neutral" };
}

function isDisconnecting(red) {
  const item = props.firstByRed(red);
  return Boolean(item && props.disconnectingId !== null && item.id === props.disconnectingId);
}

function shouldShowConnectedProfile(red) {
  if (!["facebook", "instagram"].includes(red)) return false;
  const item = props.firstByRed(red);
  return Boolean(item && Number(item.estado) === 1);
}

function safeProfileUrl(url) {
  const trimmed = String(url || "").trim();
  return /^https?:\/\//i.test(trimmed) ? trimmed : "";
}

function formatSyncDate(value) {
  if (!value) return "";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "";
  try {
    return new Intl.DateTimeFormat("es-AR", {
      day: "2-digit",
      month: "short",
      hour: "2-digit",
      minute: "2-digit",
    }).format(date);
  } catch {
    return date.toLocaleDateString();
  }
}

function tokenExpiryInfo(value) {
  if (!value) return null;
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return null;

  const diffDays = Math.ceil((date.getTime() - Date.now()) / 86400000);
  if (diffDays <= 0) {
    return { label: "Token expirado", tone: "danger" };
  }
  if (diffDays <= 7) {
    return {
      label: `Vence en ${diffDays} ${diffDays === 1 ? "día" : "días"}`,
      tone: "warning",
    };
  }

  let formatted = "";
  try {
    formatted = new Intl.DateTimeFormat("es-AR", {
      day: "2-digit",
      month: "short",
      year: "numeric",
    }).format(date);
  } catch {
    formatted = date.toLocaleDateString();
  }

  return { label: `Vigente hasta ${formatted}`, tone: "ok" };
}

function normalizeProfile(red, item) {
  const metadatos = item?.metadatos || {};
  const pageMeta = metadatos?.page || {};
  const instagramMeta = metadatos?.instagram || {};
  const oauthUser = metadatos?.oauth_user || {};
  const fallbackName = item?.nombre_conexion || "Cuenta conectada";
  const fallbackId = item?.identificador || "";

  const base = {
    email: oauthUser?.email || "",
    provider: item?.oauth_provider || "",
    urlPerfil: safeProfileUrl(item?.url_perfil),
    syncLabel: formatSyncDate(item?.ultimo_sync_at),
    expiry: tokenExpiryInfo(item?.token_expires_at),
  };

  if (red === "instagram") {
    const username =
      instagramMeta?.username ||
      oauthUser?.username ||
      item?.nombre_conexion ||
      "";

    return {
      ...base,
      name: fallbackName,
      username: String(username || "").replace(/^@/, ""),
      id: instagramMeta?.id || oauthUser?.id || fallbackId,
    };
  }

  return {
    ...base,
    name: pageMeta?.name || fallbackName,
    username: oauthUser?.name || "",
    id: pageMeta?.id || fallbackId,
  };
}

function connectedProfile(red) {
  const item = props.firstByRed(red);
  if (!item) {
    return {
      name: "Sin conexión activa",
      username: "",
      email: "",
      id: "",
      provider: "",
      urlPerfil: "",
      syncLabel: "",
      expiry: null,
    };
  }

  return normalizeProfile(red, item);
}

async function copyAccountId(red, value) {
  if (!value || !navigator?.clipboard?.writeText) return;
  try {
    await navigator.clipboard.writeText(String(value));
    copiedRed.value = red;
    if (copyTimer) clearTimeout(copyTimer);
    copyTimer = setTimeout(() => {
      copiedRed.value = null;
      copyTimer = null;
    }, 1800);
  } catch {
    copiedRed.value = null;
  }
}
</script>

<style scoped>
.social-channels {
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
  --rs-shadow-md: 0 12px 28px -6px rgba(15, 23, 42, 0.08), 0 4px 10px -4px rgba(15, 23, 42, 0.04);
  --rs-focus: rgba(37, 99, 235, 0.45);
  margin-bottom: 22px;
}

:global(.v-theme--dark .social-channels) {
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
  --rs-shadow-md: 0 12px 28px rgba(0, 0, 0, 0.38);
  --rs-focus: rgba(96, 165, 250, 0.55);
}

.social-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
  gap: 18px;
}

.channel-card {
  position: relative;
  display: flex;
  flex-direction: column;
  border-radius: 18px;
  overflow: hidden;
  border: 1px solid var(--rs-border);
  background: var(--rs-surface);
  box-shadow: var(--rs-shadow-sm);
  transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}

.channel-card:hover {
  transform: translateY(-2px);
  border-color: var(--rs-border-strong);
  box-shadow: var(--rs-shadow-md);
}

.channel-card__accent {
  height: 3px;
  width: 100%;
  background: var(--rs-border);
  transition: opacity 0.2s ease;
}

.channel-card--active .channel-card__accent {
  background: var(--channel-gradient);
}

.channel-card__content {
  display: flex;
  flex: 1 1 auto;
  flex-direction: column;
  gap: 14px;
  padding: 18px 20px 16px;
}

.channel-card__header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
}

.channel-card__identity {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}

.channel-card__brand-badge {
  display: grid;
  place-items: center;
  flex: 0 0 auto;
  width: 46px;
  height: 46px;
  border-radius: 13px;
  background: var(--channel-gradient);
  box-shadow: 0 8px 18px -6px rgba(15, 23, 42, 0.35);
}

.channel-card__titles {
  min-width: 0;
}

.channel-card__name {
  margin: 0;
  color: var(--rs-ink);
  font-size: 1.08rem;
  font-weight: 700;
  letter-spacing: -0.015em;
  line-height: 1.25;
}

.channel-card__subtitle {
  margin: 2px 0 0;
  color: var(--rs-muted);
  font-size: 0.78rem;
  line-height: 1.3;
}

.status-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  flex: 0 0 auto;
  padding: 4px 10px;
  border-radius: 999px;
  font-size: 0.73rem;
  font-weight: 600;
  letter-spacing: 0.01em;
}

.status-pill__dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: currentColor;
}

.status-pill--success {
  color: var(--rs-success);
  background: var(--rs-success-soft);
}

.status-pill--warning {
  color: var(--rs-warning);
  background: var(--rs-warning-soft);
}

.status-pill--neutral {
  color: var(--rs-muted);
  background: var(--rs-surface-muted);
}

.channel-card__description {
  margin: 0;
  color: var(--rs-ink-secondary);
  font-size: 0.84rem;
  line-height: 1.5;
}

.channel-profile {
  display: grid;
  gap: 12px;
  padding: 13px 14px;
  border-radius: 13px;
  border: 1px solid var(--rs-border);
  background: var(--rs-surface-subtle);
}

.channel-profile__top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px;
}

.channel-profile__account {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  min-width: 0;
}

.channel-profile__verified {
  margin-top: 2px;
  color: var(--rs-success);
  flex: 0 0 auto;
}

.channel-profile__names {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.channel-profile__name {
  color: var(--rs-ink);
  font-size: 0.88rem;
  font-weight: 700;
  line-height: 1.3;
  word-break: break-word;
}

.channel-profile__handle {
  color: var(--rs-muted);
  font-size: 0.77rem;
  word-break: break-word;
}

.channel-profile__external {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  flex: 0 0 auto;
  padding: 3px 8px;
  border-radius: 8px;
  color: var(--rs-accent);
  background: var(--rs-accent-soft);
  font-size: 0.73rem;
  font-weight: 600;
  text-decoration: none;
  transition: opacity 0.16s ease;
}

.channel-profile__external:hover {
  opacity: 0.84;
}

.channel-profile__external:focus-visible,
.copy-btn:focus-visible {
  outline: 2px solid var(--rs-focus);
  outline-offset: 2px;
}

.channel-profile__meta {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px 14px;
  margin: 0;
  padding-top: 10px;
  border-top: 1px solid var(--rs-border);
}

.channel-profile__item {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.channel-profile__item dt {
  color: var(--rs-muted);
  font-size: 0.7rem;
  font-weight: 600;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}

.channel-profile__item dd {
  margin: 0;
  color: var(--rs-ink);
  font-size: 0.8rem;
  font-weight: 500;
  word-break: break-word;
}

.channel-profile__id-wrap {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

.channel-profile__code {
  padding: 2px 6px;
  border-radius: 6px;
  background: var(--rs-surface-muted);
  color: var(--rs-ink);
  font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
  font-size: 0.75rem;
}

.copy-btn {
  display: inline-flex;
  align-items: center;
  gap: 3px;
  padding: 2px 6px;
  border: 1px solid var(--rs-border);
  border-radius: 6px;
  background: var(--rs-surface);
  color: var(--rs-muted);
  font-size: 0.7rem;
  font-weight: 600;
  cursor: pointer;
  transition: color 0.15s ease, border-color 0.15s ease;
}

.copy-btn:hover {
  color: var(--rs-ink);
  border-color: var(--rs-border-strong);
}

.copy-btn__label {
  color: var(--rs-success);
}

.expiry-badge {
  display: inline-flex;
  align-items: center;
  padding: 2px 7px;
  border-radius: 6px;
  font-size: 0.73rem;
  font-weight: 600;
}

.expiry-badge--ok {
  color: var(--rs-success);
  background: var(--rs-success-soft);
}

.expiry-badge--warning {
  color: var(--rs-warning);
  background: var(--rs-warning-soft);
}

.expiry-badge--danger {
  color: var(--rs-danger);
  background: var(--rs-danger-soft);
}

.channel-profile__tags {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  padding-top: 2px;
}

.meta-tag {
  display: inline-flex;
  align-items: center;
  padding: 3px 8px;
  border-radius: 6px;
  background: var(--rs-surface-muted);
  color: var(--rs-ink-secondary);
  font-size: 0.71rem;
  font-weight: 600;
}

.meta-tag--accent {
  color: var(--rs-accent);
  background: var(--rs-accent-soft);
}

.channel-empty {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 13px 14px;
  border-radius: 13px;
  border: 1px dashed var(--rs-border-strong);
  background: var(--rs-surface-subtle);
}

.channel-empty__icon {
  margin-top: 1px;
  color: var(--rs-muted);
  flex: 0 0 auto;
}

.channel-empty__text {
  margin: 0;
  color: var(--rs-muted);
  font-size: 0.81rem;
  line-height: 1.45;
}

.channel-card__footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: auto;
  padding-top: 12px;
  border-top: 1px solid var(--rs-border);
}

.channel-card__count {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  color: var(--rs-muted);
  font-size: 0.77rem;
  font-weight: 600;
}

.channel-card__actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
  margin-left: auto;
}

@media (max-width: 760px) {
  .social-grid {
    grid-template-columns: 1fr;
  }

  .channel-profile__meta {
    grid-template-columns: 1fr;
  }

  .channel-card__content {
    padding: 16px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .channel-card,
  .channel-card__accent,
  .channel-profile__external,
  .copy-btn {
    transition: none;
  }

  .channel-card:hover {
    transform: none;
  }
}
</style>
