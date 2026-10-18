<template>
  <v-menu location="bottom end" :close-on-content-click="false">
    <template #activator="{ props: menuProps }">
      <v-btn v-bind="menuProps" class="social-trigger" size="small" variant="flat" title="Redes sociales">
        <v-icon size="16" class="mr-1">mdi-share-variant</v-icon>
        Redes
        <v-chip size="x-small" class="ml-2" variant="flat" color="white">
          {{ connectedCount }}/{{ socialRows.length }}
        </v-chip>
      </v-btn>
    </template>

    <v-list density="compact" min-width="320" class="social-menu-list">
      <v-list-subheader class="social-subheader">Conectividad de redes</v-list-subheader>

      <v-list-item v-for="social in socialRows" :key="social.id" class="social-menu-item"
        :class="{ 'is-disconnected': !social.connected }">
        <template #prepend>
          <v-icon size="18" :color="social.connected ? social.color : 'grey'">{{ social.icon }}</v-icon>
        </template>

        <v-list-item-title class="font-weight-medium">{{ social.name }}</v-list-item-title>
        <v-list-item-subtitle>
          {{ social.connected ? 'Conectado' : 'Sin conexion activa' }}
        </v-list-item-subtitle>

        <template #append>
          <v-chip :color="social.connected ? 'success' : 'grey'" size="x-small" variant="flat" class="mr-2 text-white">
            {{ social.connected ? 'Conectado' : 'Sin conexion activa' }}
          </v-chip>

          <PublicacionAccion v-if="social.connected && social.canPublish" control="icono" :redes="[social.id]"
            :mensaje="socialMessage" :enlace="socialLink" :imagen-url="socialImage" :imagenes-urls="socialImages"
            :tooltip="`Publicar en ${social.name}`" />

          <v-btn v-else icon size="x-small" variant="tonal" color="grey"
            :title="social.connected ? `Publicacion no disponible en ${social.name}` : `No hay conexion activa de ${social.name}`"
            disabled>
            <v-icon size="14">mdi-send</v-icon>
          </v-btn>
        </template>
      </v-list-item>

      <v-divider class="my-2" />

      <div class="social-platform-actions">
        <slot name="platform-actions" :publication="props.publication" :active-connections="props.activeConnections"
          :connected-networks="connectedNetworks" :social-message="socialMessage" :social-link="socialLink"
          :social-image="socialImage" :social-images="socialImages" />
      </div>
    </v-list>
  </v-menu>
</template>

<script setup>
import { computed } from 'vue';
import PublicacionAccion from '../PublicacionAccion/index.vue';

const props = defineProps({
  publication: {
    type: Object,
    default: () => ({})
  },
  activeConnections: {
    type: Array,
    default: () => []
  }
});

const socialNetworkMap = {
  facebook: { id: 'facebook', name: 'Facebook', icon: 'mdi-facebook', color: '#1877F2', canPublish: true },
  instagram: { id: 'instagram', name: 'Instagram', icon: 'mdi-instagram', color: '#E4405F', canPublish: true },
};

const connectedNetworks = computed(() => {
  const source = Array.isArray(props.activeConnections)
    ? props.activeConnections
    : [];

  const normalized = source
    .map((item) => item?.red || item?.nombre || item?.id || '')
    .map((item) => (item === 'x' ? 'twitter' : item))
    .map((item) => String(item).trim().toLowerCase())
    .filter((item) => !!socialNetworkMap[item]);

  return [...new Set(normalized)];
});

const socialRows = computed(() => {
  return Object.values(socialNetworkMap).map((social) => ({
    ...social,
    connected: connectedNetworks.value.includes(social.id)
  }));
});

const connectedCount = computed(() => {
  return socialRows.value.filter((social) => social.connected).length;
});

const socialMessage = computed(() => {
  const title = props.publication?.title
    ? `Publicacion: ${props.publication.title}`
    : 'Publicacion sin titulo';
  const description = props.publication?.description ? `\n${props.publication.description}` : '';
  return `${title}${description}`;
});

const socialLink = computed(() => {
  return props.publication?.public_url || props.publication?.url || '';
});

const socialImage = computed(() => {
  if (props.publication?.imagen_url) return props.publication.imagen_url;
  if (Array.isArray(props.publication?.images) && props.publication.images.length) {
    const first = props.publication.images[0];
    return first?.url || first?.path || '';
  }
  return '';
});

const socialImages = computed(() => {
  if (!Array.isArray(props.publication?.images) || !props.publication.images.length) {
    return socialImage.value ? [socialImage.value] : [];
  }

  return props.publication.images
    .map((image) => image?.url || image?.path || '')
    .filter(Boolean);
});
</script>

<style scoped>
.social-trigger {
  background: #0f766e;
  color: #ffffff;
  text-transform: none;
  letter-spacing: 0.2px;
  font-weight: 600;
  border-radius: 10px;
  box-shadow: none;
  transition: transform 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
}

.social-trigger:hover {
  transform: translateY(-1px);
  background: #115e59;
  box-shadow: 0 8px 16px rgba(15, 118, 110, 0.22);
}

.social-menu-list {
  padding-top: 6px;
  padding-bottom: 6px;
}

.social-subheader {
  font-weight: 700;
  color: #334155;
}

.social-menu-item {
  border-radius: 10px;
  margin: 2px 6px;
  transition: background-color 0.18s ease, transform 0.18s ease;
}

.social-menu-item:hover {
  background: #f8fafc;
  transform: translateX(2px);
}

.social-menu-item.is-disconnected {
  opacity: 0.88;
}

.social-platform-actions {
  padding: 0 8px 8px;
  display: flex;
  align-items: center;
  /* Centra los botones verticalmente si tienen alturas distintas */
  gap: 8px;
  /* Añade un espacio uniforme entre los botones */
  flex-wrap: wrap;
  /* Hace que los botones bajen a la siguiente línea si la pantalla es muy pequeña */
}
</style>
