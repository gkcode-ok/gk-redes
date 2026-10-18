<template>
  <div class="social-grid">
    <article
      v-for="card in cards"
      :key="card.red"
      class="social-card"
      :style="{ '--social-gradient': card.gradient }"
    >
      <div class="social-card__rail">
        <v-icon size="54" color="white">{{ card.icon }}</v-icon>
      </div>

      <div class="social-card__body">
        <div class="social-card__meta">
          <span class="social-card__kicker">{{ card.kicker }}</span>
          <span class="social-card__strength">{{ card.dificultad }}</span>
        </div>

        <h3>{{ card.nombre }}</h3>
        <p>{{ card.descripcion }}</p>

        <div class="social-card__stats">
          <v-chip size="small" color="primary" variant="tonal">
            {{ countByRed(card.red) }} configuradas
          </v-chip>
          <v-chip
            size="small"
            color="success"
            variant="tonal"
            v-if="hasActiveByRed(card.red)"
          >
            activa
          </v-chip>
        </div>

        <div class="social-card__actions">
          <v-btn
            size="small"
            color="primary"
            prepend-icon="mdi-connection"
            @click="oauthConnect(card.red)"
          >
            {{ firstByRed(card.red) ? "Reconectar" : "Conectar" }}
          </v-btn>
          <v-btn
            v-if="firstByRed(card.red)"
            size="small"
            variant="tonal"
            color="error"
            prepend-icon="mdi-link-off"
            @click="desconectarConexion(firstByRed(card.red))"
          >
            Desconectar
          </v-btn>
        </div>

        <div
          v-if="shouldShowConnectedProfile(card.red)"
          class="social-card__profile"
        >
          <div class="social-card__profile-header">
            <v-icon size="14" color="success">mdi-check-decagram</v-icon>
            <span>Usuario conectado</span>
          </div>

          <div class="social-card__profile-row">
            <span class="social-card__profile-label">Nombre</span>
            <span class="social-card__profile-value">{{ connectedProfile(card.red).name }}</span>
          </div>

          <div class="social-card__profile-row" v-if="connectedProfile(card.red).username">
            <span class="social-card__profile-label">Usuario</span>
            <span class="social-card__profile-value">@{{ connectedProfile(card.red).username }}</span>
          </div>

          <div class="social-card__profile-row">
            <span class="social-card__profile-label">Email</span>
            <span class="social-card__profile-value">{{ connectedProfile(card.red).email }}</span>
          </div>

          <div class="social-card__profile-row" v-if="connectedProfile(card.red).id">
            <span class="social-card__profile-label">Cuenta ID</span>
            <span class="social-card__profile-value">{{ connectedProfile(card.red).id }}</span>
          </div>

          <div class="social-card__profile-footer">
            <v-chip size="x-small" color="success" variant="tonal">Conectado</v-chip>
            <v-chip
              v-if="card.red === 'instagram'"
              size="x-small"
              color="primary"
              variant="tonal"
            >
              instagram_business_basic
            </v-chip>
          </div>
        </div>
      </div>
    </article>
  </div>
</template>

<script setup>
const props = defineProps({
  cards: { type: Array, required: true },
  countByRed: { type: Function, required: true },
  hasActiveByRed: { type: Function, required: true },
  firstByRed: { type: Function, required: true },
  oauthConnect: { type: Function, required: true },
  desconectarConexion: { type: Function, required: true },
});

function shouldShowConnectedProfile(red) {
  if (!['facebook', 'instagram'].includes(red)) return false;
  return !!props.firstByRed(red);
}

function normalizeProfile(red, item) {
  const metadatos = item?.metadatos || {};
  const pageMeta = metadatos?.page || {};
  const instagramMeta = metadatos?.instagram || {};
  const oauthUser = metadatos?.oauth_user || {};
  const fallbackName = item?.nombre_conexion || 'Cuenta conectada';
  const fallbackId = item?.identificador || '';

  if (red === 'instagram') {
    const username =
      instagramMeta?.username ||
      oauthUser?.username ||
      item?.nombre_conexion ||
      '';

    return {
      name: fallbackName,
      username: String(username || '').replace(/^@/, ''),
      email: oauthUser?.email || 'No disponible por alcance actual de permisos',
      id: instagramMeta?.id || oauthUser?.id || fallbackId,
    };
  }

  return {
    name: pageMeta?.name || fallbackName,
    username: oauthUser?.name || '',
    email: oauthUser?.email || 'No disponible por alcance actual de permisos',
    id: pageMeta?.id || fallbackId,
  };
}

function connectedProfile(red) {
  const item = props.firstByRed(red);
  if (!item) {
    return {
      name: 'Sin conexion activa',
      username: '',
      email: 'No disponible',
      id: '',
    };
  }

  return normalizeProfile(red, item);
}
</script>

<style scoped>
.social-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap: 16px;
  margin-bottom: 18px;
}

.social-card {
  display: grid;
  grid-template-columns: 88px 1fr;
  border-radius: 18px;
  overflow: hidden;
  border: 1px solid #cbd6e3;
  background: #f7f9fc;
  box-shadow: 0 16px 30px rgba(15, 23, 42, 0.12);
}

.social-card__rail {
  background: var(--social-gradient);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
}

.social-card__body {
  padding: 14px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.social-card__meta {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  font-size: 0.66rem;
  letter-spacing: 0.05em;
  text-transform: uppercase;
  color: #52627a;
}

.social-card__body h3 {
  margin: 0;
  color: #172033;
  font-size: 1.25rem;
}

.social-card__body p {
  margin: 0;
  color: #40516a;
  font-size: 0.82rem;
  line-height: 1.35;
}

.social-card__stats {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.social-card__actions {
  display: flex;
  gap: 8px;
  justify-content: flex-end;
  flex-wrap: wrap;
}

.social-card__profile {
  border: 1px solid #c4d2e2;
  border-radius: 12px;
  padding: 10px;
  background: #eaf0f7;
  display: grid;
  gap: 6px;
}

.social-card__profile-header {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 0.74rem;
  color: #1e3a5f;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.social-card__profile-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.social-card__profile-label {
  font-size: 0.72rem;
  color: #52627a;
}

.social-card__profile-value {
  font-size: 0.77rem;
  color: #172033;
  font-weight: 600;
  text-align: right;
  word-break: break-word;
}

.social-card__profile-footer {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
  justify-content: flex-end;
}

@media (max-width: 1360px) {
  .social-grid {
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  }
}

@media (max-width: 760px) {
  .social-grid {
    grid-template-columns: 1fr;
  }

  .social-card {
    grid-template-columns: 70px 1fr;
  }
}
</style>
