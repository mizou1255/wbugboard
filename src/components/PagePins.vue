<template>
  <button
    v-for="{ ticket, x, y } in placed"
    :key="ticket.id"
    type="button"
    class="page-pin"
    :class="{ fresh: ticket.id === fresh }"
    :style="{ left: `${x}px`, top: `${y}px` }"
    :title="ticket.title"
    :aria-label="t('open_ticket', { id: ticket.id, title: ticket.title })"
    @click="$emit('open', ticket.id)"
  >
    <TicketMarker :ticket="ticket" />
  </button>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from "vue";
import { t } from "@/js/api";
import { locate } from "@/js/pins";
import TicketMarker from "@/components/TicketMarker.vue";

const props = defineProps({ tickets: { type: Array, required: true }, fresh: { type: Number, default: null } });
defineEmits(["open"]);

const placed = ref([]);
let frame = 0;

function place() {
  frame = 0;
  placed.value = props.tickets.flatMap((ticket) => {
    const point = locate(ticket.pin);
    return point ? [{ ticket, ...point }] : [];
  });
}
const schedule = () => (frame ||= requestAnimationFrame(place));

const observer = new ResizeObserver(schedule);
onMounted(() => {
  observer.observe(document.body);
  window.addEventListener("scroll", schedule, { capture: true, passive: true });
  window.addEventListener("resize", schedule);
});
onBeforeUnmount(() => {
  observer.disconnect();
  cancelAnimationFrame(frame);
  window.removeEventListener("scroll", schedule, { capture: true });
  window.removeEventListener("resize", schedule);
});
watch(() => props.tickets, schedule, { immediate: true });
</script>
