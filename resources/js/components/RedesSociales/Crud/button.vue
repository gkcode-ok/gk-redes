<template>
  <Load :load="load" />

  <v-dialog v-model="dialog" width="960">
    <template #activator="{ props: activatorProps }">
      <ButtonCrud
        :tipo="tipo"
        :props="activatorProps"
        @show="show"
        @new="nuevo"
        @limpiar="limpiar"
      >
        <template #button-Nuevo-text>
          Nueva conexion
        </template>
      </ButtonCrud>
    </template>

    <div v-if="load === false">
      <Crud :conexion="obj" :tipo="tipo" @refresh="close" @close="close" />
    </div>
  </v-dialog>
</template>

<script setup>
import { ref, watch, getCurrentInstance } from "vue";
import Crud from "./crud.vue";
import ButtonCrud from "@Components/Otros/Contenedor/ButtonCrud/index.vue";

const props = defineProps({
  conexion: { type: Object, default: () => ({}) },
  tipo: { type: String, default: "Nuevo" },
  page: { type: String, default: "" },
});

const emit = defineEmits(["refresh"]);

const dialog = ref(false);
const load = ref(false);
const obj = ref({});

const instance = getCurrentInstance();
const proxy = instance?.proxy;
const $gkaxios = proxy?.$gkaxios;

watch(
  () => props.conexion,
  (value) => {
    obj.value = value ? { ...value } : {};
  },
  { immediate: true, deep: true },
);

async function show() {
  if (!props.page || !obj.value?.id) {
    dialog.value = true;
    return;
  }

  load.value = true;
  try {
    const endpoint = `${props.page.replace("?", "")}/${obj.value.id}`;
    const result = await $gkaxios?.get(endpoint);
    if (result?.status === 0) {
      obj.value = result.data;
    }
  } catch (error) {
    console.error(error);
  } finally {
    load.value = false;
    dialog.value = true;
  }
}

function nuevo() {
  limpiar();
  dialog.value = true;
}

function limpiar() {
  obj.value = {};
}

function close() {
  dialog.value = false;
  emit("refresh");
}
</script>
