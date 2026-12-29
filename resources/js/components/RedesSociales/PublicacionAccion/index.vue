<template>
  <div class="social-publicacion-accion">
    <v-btn
      v-if="props.control === 'boton'"
      :color="props.color"
      :variant="props.variant"
      :size="props.size"
      :loading="loading"
      :disabled="isDisabled"
      :prepend-icon="props.icono"
      @click="publicar"
    >
      {{ props.texto }}
    </v-btn>

    <a
      v-else-if="props.control === 'link'"
      class="social-publicacion-link"
      :class="{ 'is-disabled': isDisabled }"
      href="#"
      @click.prevent="publicar"
    >
      <v-icon size="16" class="me-1">{{ props.icono }}</v-icon>
      {{ props.texto }}
    </a>

    <v-btn
      v-else
      icon
      :color="props.color"
      :variant="props.variant"
      :size="props.size"
      :loading="loading"
      :disabled="isDisabled"
      :title="props.tooltip"
      @click="publicar"
    >
      <v-icon size="16">{{ props.icono }}</v-icon>
    </v-btn>

    <v-snackbar
      v-if="props.showFeedback"
      v-model="snackbar.show"
      :color="snackbar.color"
      timeout="2600"
    >
      {{ snackbar.text }}
    </v-snackbar>
  </div>
</template>

<script setup>
import { computed, reactive, ref, getCurrentInstance } from "vue";

const instance = getCurrentInstance();
const $gkaxios = instance?.proxy?.$gkaxios;

const emit = defineEmits(["start", "success", "error", "done"]);

const props = defineProps({
  control: {
    type: String,
    default: "icono",
    validator: (value) => ["boton", "link", "icono"].includes(value),
  },
  redes: {
    type: [Array, String],
    default: () => [],
  },
  mensaje: {
    type: String,
    default: "",
  },
  enlace: {
    type: String,
    default: "",
  },
  imagenUrl: {
    type: String,
    default: "",
  },
  imagenesUrls: {
    type: Array,
    default: () => [],
  },
  endpoint: {
    type: String,
    default: "/home/RedesSociales/publicar-prueba",
  },
  color: {
    type: String,
    default: "primary",
  },
  variant: {
    type: String,
    default: "tonal",
  },
  size: {
    type: String,
    default: "small",
  },
  icono: {
    type: String,
    default: "mdi-send",
  },
  texto: {
    type: String,
    default: "Publicar",
  },
  tooltip: {
    type: String,
    default: "Publicar en redes sociales",
  },
  disabled: {
    type: Boolean,
    default: false,
  },
  showFeedback: {
    type: Boolean,
    default: true,
  },
});

const loading = ref(false);
const snackbar = reactive({ show: false, text: "", color: "success" });

const redesPermitidas = ["facebook", "instagram"];

const isDisabled = computed(() => {
  return props.disabled || loading.value;
});

function normalizarRedes(value) {
  const source = Array.isArray(value) ? value : [value];

  return source
    .map((item) => {
      if (typeof item === "string") return item;
      if (item && typeof item === "object") {
        return item.red || item.nombre || item.id || "";
      }
      return "";
    })
    .map((item) => String(item).trim().toLowerCase())
    .filter((item) => redesPermitidas.includes(item));
}

function mostrarFeedback(text, color = "success") {
  if (!props.showFeedback) return;
  snackbar.text = text;
  snackbar.color = color;
  snackbar.show = true;
}

async function publicar() {
  if (isDisabled.value) return;

  const redes = [...new Set(normalizarRedes(props.redes))];
  if (!redes.length) {
    mostrarFeedback("No hay redes sociales configuradas para publicar.", "warning");
    emit("error", { message: "no_redes" });
    return;
  }

  if (!props.mensaje?.trim()) {
    mostrarFeedback("Debe indicar un mensaje para publicar.", "warning");
    emit("error", { message: "mensaje_requerido" });
    return;
  }

  loading.value = true;
  emit("start", { redes });

  try {
    if (!$gkaxios?.post) {
      const text = "No se pudo inicializar el cliente HTTP para publicar.";
      mostrarFeedback(text, "error");
      emit("error", { message: text });
      return;
    }

    const responses = await Promise.all(
      redes.map((red) =>
        $gkaxios.post(props.endpoint, {
          red,
          mensaje: props.mensaje,
          enlace: props.enlace || null,
          imagen_url: props.imagenUrl || null,
          imagenes_urls: props.imagenesUrls.length ? props.imagenesUrls : null,
        })
      )
    );

    const ok = responses.every((res) => res?.status === 0);
    const errores = responses
      .filter((res) => res?.status !== 0)
      .map((res) => res?.descripcion)
      .filter(Boolean);
    const text = ok
      ? `Publicacion enviada a ${redes.join(", ")}.`
      : `Se intento publicar, pero algunas redes devolvieron error.${
          errores.length ? " " + errores.join(" | ") : ""
        }`;

    mostrarFeedback(text, ok ? "success" : "warning");
    emit("success", { ok, redes, responses, message: text });
  } catch (error) {
    console.error(error);
    const text = "No se pudo completar la publicacion en redes.";
    mostrarFeedback(text, "error");
    emit("error", { error, message: text });
  } finally {
    loading.value = false;
    emit("done");
  }
}
</script>

<style scoped>
.social-publicacion-accion {
  display: inline-flex;
  align-items: center;
}

.social-publicacion-link {
  display: inline-flex;
  align-items: center;
  color: #1976d2;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
}

.social-publicacion-link:hover {
  text-decoration: underline;
}

.social-publicacion-link.is-disabled {
  pointer-events: none;
  opacity: 0.6;
}
</style>
