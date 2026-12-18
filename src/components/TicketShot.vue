<template>
  <span class="ticket-shot" :class="{ blank: !ticket.thumbnail }">
    <img v-if="ticket.thumbnail" :src="ticket.thumbnail" alt="" loading="lazy" draggable="false" />
    <component :is="ICONS[ticket.mode] ?? Monitor" v-else :size="22" />
    <TicketMarker :ticket="ticket" />
  </span>
</template>

<script setup>
import { Monitor, Smartphone, Tablet } from "@lucide/vue";
import TicketMarker from "@/components/TicketMarker.vue";

defineProps({ ticket: { type: Object, required: true } });

const ICONS = { mobile: Smartphone, tablet: Tablet };
</script>
