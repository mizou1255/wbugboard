<template>
  <div class="field">
    <span>{{ label }}</span>
    <div class="choices" role="group" :aria-label="label">
      <button
        v-for="option in options"
        :key="option.value"
        type="button"
        :class="option.kind"
        :aria-pressed="option.value === modelValue"
        :disabled="disabled"
        @click="option.value !== modelValue && $emit('update:modelValue', option.value, $event.currentTarget)"
      >
        <PersonAvatar v-if="option.person" :name="option.person" /> {{ option.label }}
      </button>
    </div>
  </div>
</template>

<script setup>
import PersonAvatar from "@/components/PersonAvatar.vue";

/** Choix visible d'un coup d'œil et modifiable en un clic. */
defineProps({
  label: { type: String, required: true },
  options: { type: Array, required: true }, // { value, label, kind?, person? }
  modelValue: { type: [String, Number], default: "" },
  disabled: Boolean,
});
defineEmits(["update:modelValue"]);
</script>
