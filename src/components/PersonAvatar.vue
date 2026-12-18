<template>
  <span class="avatar" :style="{ background: color }" :title="name" aria-hidden="true">{{ initials }}</span>
</template>

<script setup>
import { computed } from "vue";

const props = defineProps({ name: { type: String, required: true } });

const COLORS = ["#7a3fd0", "#b3364f", "#0f6f78", "#2b5fc2", "#9a5200", "#3b7a35"];

const initials = computed(() => {
  const words = props.name.trim().split(/[\s/._-]+/).filter(Boolean);
  return ((words[0]?.[0] ?? "?") + (words.length > 1 ? words.at(-1)[0] : "")).toUpperCase();
});
const color = computed(() => COLORS[[...props.name].reduce((sum, letter) => sum + letter.codePointAt(0), 0) % COLORS.length]);
</script>
