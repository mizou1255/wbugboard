<template>
  <span class="marker" :class="`is-${ticket.status}`">{{ ticket.id }}</span>
</template>

<script setup>
defineProps({ ticket: { type: Object, required: true } });
</script>
