<template>
  <div v-if="box" class="pick-box viewfinder" :style="{ left: `${box.x}px`, top: `${box.y}px`, width: `${box.width}px`, height: `${box.height}px` }"></div>
  <div class="pick-bar on-dark" role="status">
    <span>{{ t("pick_element") }}</span>
    <button type="button" class="btn btn-primary" @click="$emit('picked', null, null)">{{ t("capture_whole_screen") }}</button>
    <button type="button" class="btn" @click="$emit('cancel')">{{ t("cancel") }}</button>
  </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from "vue";
import { t } from "@/js/api";
import { selectorFor } from "@/js/pins";

const props = defineProps({
  win: { type: Object, required: true }, // la page, ou l'aperçu mobile
  frame: { type: Object, default: null },
});
const emit = defineEmits(["picked", "cancel"]);

const box = ref(null);
const isOurs = (event) => event.composedPath().some((node) => node.id === "wbbd-widget");
const block = (event) => {
  event.preventDefault();
  event.stopImmediatePropagation();
};

function boxOf(element) {
  const rect = element.getBoundingClientRect();
  const frame = props.frame?.getBoundingClientRect();
  return {
    x: rect.x + (frame?.x ?? 0) + (props.frame?.clientLeft ?? 0),
    y: rect.y + (frame?.y ?? 0) + (props.frame?.clientTop ?? 0),
    width: rect.width,
    height: rect.height,
  };
}

function hover(event) {
  box.value = isOurs(event) || !event.target.getBoundingClientRect ? null : boxOf(event.target);
}

function press(event) {
  if (!isOurs(event)) block(event);
}

function pick(event) {
  if (isOurs(event)) return;
  block(event);
  const rect = event.target.getBoundingClientRect();
  emit("picked", {
    rect: { x1: rect.left, y1: rect.top, x2: rect.right, y2: rect.bottom },
    pin: {
      selector: selectorFor(event.target),
      x: rect.width ? (event.clientX - rect.left) / rect.width : 0.5,
      y: rect.height ? (event.clientY - rect.top) / rect.height : 0.5,
    },
  }, boxOf(event.target));
}

function onKey(event) {
  if (event.key === "Escape") {
    block(event);
    emit("cancel");
  }
}

const listeners = { pointermove: hover, pointerdown: press, mousedown: press, pointerup: press, mouseup: press, click: pick, keydown: onKey };
const windows = new Set([window, props.win]);

onMounted(() => {
  for (const win of windows) {
    for (const [type, listener] of Object.entries(listeners)) win.addEventListener(type, listener, true);
    win.document.documentElement.style.cursor = "crosshair";
  }
});
onBeforeUnmount(() => {
  for (const win of windows) {
    for (const [type, listener] of Object.entries(listeners)) win.removeEventListener(type, listener, true);
    win.document.documentElement.style.cursor = "";
  }
});
</script>
