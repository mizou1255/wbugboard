<template>
  <Modal :label="t('tickets')" kind="drawer" @close="$emit('close')">
    <TicketView
      v-if="openId"
      :id="openId"
      :back="cameFromList"
      :summary="tickets.find(({ id }) => id === openId)"
      @back="backToList"
      @close="$emit('close')"
      @changed="$emit('changed')"
      @deleted="onDeleted"
    />
    <div v-else class="ticket">
      <header class="ticket-head">
        <h2>{{ t("tickets") }}</h2>
        <a v-if="config.boardUrl" class="btn btn-quiet" :href="config.boardUrl">{{ t("open_board") }}</a>
        <button type="button" class="icon-btn" :aria-label="t('close')" @click="$emit('close')"><X :size="18" /></button>
      </header>
      <div class="panel-filters">
        <input v-model="search" type="search" :placeholder="t('search_tickets')" :aria-label="t('search_tickets')" />
        <select v-model="status" :aria-label="t('status')">
          <option value="">{{ t("all_statuses") }}</option>
          <option v-for="value in STATUSES" :key="value" :value="value">{{ statusName(value) }}</option>
        </select>
      </div>
      <div class="ticket-scroll">
        <ul class="mini-list">
          <li v-for="ticket in tickets" :key="ticket.id">
            <button type="button" @click="openFromList(ticket.id)">
              <TicketShot :ticket="ticket" />
              <span class="mini-title">{{ ticket.title }}<small>{{ statusName(ticket.status) }}, {{ shortDate(ticket.created_at) }}</small></span>
            </button>
          </li>
        </ul>
        <p v-if="!tickets.length && !loading" class="empty">{{ search || status ? t("no_match") : t("no_ticket_widget") }}</p>
        <button v-if="page < pages" type="button" class="btn btn-wide" :disabled="loading" @click="load(page + 1)">{{ t("show_more") }}</button>
      </div>
    </div>
  </Modal>
</template>

<script setup>
import { ref, watch } from "vue";
import { X } from "@lucide/vue";
import { api, config, t } from "@/js/api";
import { attempt } from "@/js/feedback";
import { STATUSES, shortDate, statusName } from "@/js/format";
import Modal from "@/components/Modal.vue";
import TicketShot from "@/components/TicketShot.vue";
import TicketView from "@/components/TicketView.vue";

const props = defineProps({ ticketId: { type: Number, default: null } });
const emit = defineEmits(["close", "changed"]);

const openId = ref(props.ticketId);
const cameFromList = ref(!props.ticketId);
const tickets = ref([]);
const page = ref(1);
const pages = ref(1);
const search = ref("");
const status = ref("");
const loading = ref(false);
let request = 0;

async function load(next = 1) {
  const current = ++request;
  loading.value = true;
  const result = await attempt(() => api("/tickets", { query: { search: search.value, status: status.value, page: next } }));
  if (current !== request) return;
  loading.value = false;
  if (!result) return;
  tickets.value = next === 1 ? result.tickets : [...tickets.value, ...result.tickets];
  page.value = next;
  pages.value = result.pages;
}
if (!props.ticketId) load();

let timer = 0;
watch(search, () => {
  clearTimeout(timer);
  timer = setTimeout(load, 250);
});
watch(status, () => load());

function openFromList(id) {
  cameFromList.value = true;
  openId.value = id;
}

function backToList() {
  openId.value = null;
  load();
}

function onDeleted() {
  emit("changed");
  backToList();
}
</script>
