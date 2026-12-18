<template>
  <span class="priority">
    <span class="priority-bars" :data-level="priorityLevel(id)" aria-hidden="true"><i></i><i></i><i></i></span>
    {{ priorityName(id) }}
  </span>
</template>

<script setup>
import { priorityLevel, priorityName } from "@/js/format";

defineProps({ id: { type: Number, required: true } });
</script>
