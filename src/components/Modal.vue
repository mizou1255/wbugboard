<template>
  <dialog
    ref="dialog"
    :class="`dialog ${kind}`"
    :aria-label="label"
    @cancel.self.prevent="$emit('close')"
    @close.self="$emit('close')"
    @mousedown.self="kind !== 'screen' && $emit('close')"
  >
    <div class="dialog-body"><slot /></div>
  </dialog>
</template>

<script setup>
import { onBeforeUnmount, onMounted, useTemplateRef } from "vue";

defineProps({
  label: { type: String, required: true },
  kind: { type: String, default: "box" }, // box, drawer, wide ou screen
});
defineEmits(["close"]);

const dialog = useTemplateRef("dialog");
onMounted(() => dialog.value.showModal());
onBeforeUnmount(() => dialog.value.close());
</script>
