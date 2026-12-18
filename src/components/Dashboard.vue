<template>
  <div class="page">
    <AppBand page="tickets" :title="headline">
      <template #actions>
      </template>
      <section class="spread" :aria-label="t('by_status')">
        <button
          v-for="status in STATUSES"
          :key="status"
          type="button"
          :class="`is-${status}`"
          :style="{ flexGrow: stats?.total ? stats.statuses[status] : 1 }"
          :aria-pressed="filters.status === status"
          @click="toggleStatus(status)"
        >
          <strong>{{ stats?.statuses[status] ?? "" }}</strong>
          {{ statusName(status) }}
        </button>
      </section>
    </AppBand>

    <div class="toolbar">
      <nav v-if="scopes.length > 1" class="tabs" :aria-label="t('tickets')">
        <button v-for="value in scopes" :key="value" type="button" :aria-pressed="filters.scope === value" @click="filters.scope = value">{{ t(`scope_${value || "all"}`) }}</button>
      </nav>
      <label class="search">
        <Search :size="16" />
        <input v-model="search" type="search" :placeholder="t('search_tickets')" :aria-label="t('search_tickets')" />
      </label>
      <button v-if="filtered" type="button" class="btn btn-quiet" @click="clearFilters">{{ t("clear_filters") }}</button>
      <div class="segments" role="group" :aria-label="t('view')">
        <button v-for="item in views" :key="item.value" type="button" :class="{ active: view === item.value }" :aria-pressed="view === item.value" @click="setView(item.value)">
          <component :is="item.icon" :size="16" /> {{ t(item.label) }}
        </button>
      </div>
    </div>

    <p v-if="error" class="empty">
      {{ error }}<br />
      <button type="button" class="btn" @click="load">{{ t("retry") }}</button>
    </p>
    <WelcomeGuide v-else-if="stats && !stats.total && !filtered" />
    <p v-else-if="result && !result.total && view === 'list'" class="empty">
      {{ t("no_match") }}
    </p>

    <template v-else-if="result && view === 'list'">
      <table class="list" :aria-busy="loading">
        <thead>
          <tr>
            <th>{{ t("ticket") }}</th>
            <th>{{ t("status") }}</th>
            <th>{{ t("priority") }}</th>
            <th>{{ t("assigned_to") }}</th>
            <th>{{ t("created") }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="ticket in result.tickets" :key="ticket.id" :class="{ archived: ticket.archived, current: ticket.id === openId }" @click="open(ticket, $event)">
            <td>
              <div class="cell-title">
                <TicketShot :ticket="ticket" />
                <div>
                  <button type="button" class="title-btn">{{ ticket.title }}</button>
                  <small>
                    {{ ticket.page_path }}
                    <span v-if="ticket.comments_count" class="count" :title="t('comments')"><MessageSquare :size="12" /> {{ ticket.comments_count }}</span>
                  </small>
                </div>
              </div>
            </td>
            <td><span class="status" :class="`is-${ticket.status}`">{{ statusName(ticket.status) }}</span></td>
            <td><PriorityLevel :id="ticket.priority" /></td>
            <td>
              <span v-if="ticket.assignee" class="person"><PersonAvatar :name="ticket.assignee.name" /> {{ ticket.assignee.name }}</span>
              <span v-else class="note">{{ t("nobody") }}</span>
            </td>
            <td><time :title="fullDate(ticket.created_at)">{{ shortDate(ticket.created_at) }}</time><small>{{ ticket.author }}</small></td>
          </tr>
        </tbody>
      </table>
      <footer class="pager">
        <span>{{ t("ticket_count", { count: result.total }) }}</span>
        <select v-model.number="perPage" :aria-label="t('per_page')">
          <option v-for="size in [20, 50, 100]" :key="size" :value="size">{{ t("per_page_count", { count: size }) }}</option>
        </select>
        <template v-if="result.pages > 1">
          <button type="button" class="btn" :disabled="page === 1" @click="page--">{{ t("previous") }}</button>
          <span>{{ t("page_of", { page, pages: result.pages }) }}</span>
          <button type="button" class="btn" :disabled="page >= result.pages" @click="page++">{{ t("next") }}</button>
        </template>
      </footer>
    </template>

    <template v-else-if="result">
      <div class="board" :aria-busy="loading">
        <section
          v-for="status in filters.status ? [filters.status] : STATUSES"
          :key="status"
          class="column"
          :class="[`is-${status}`, { over: over === status }]"
          @dragover.prevent="over = status"
          @dragleave.self="over = null"
          @drop.prevent="drop(status, $event.currentTarget)"
        >
          <h2>{{ statusName(status) }} <span>{{ columns[status].length }}</span></h2>
          <TransitionGroup tag="div" name="card" class="cards">
            <article
              v-for="ticket in columns[status]"
              :key="ticket.id"
              class="card"
              :class="{ archived: ticket.archived }"
              draggable="true"
              @dragstart="dragStart($event, ticket)"
              @dragend="over = null"
              @click="open(ticket, $event)"
            >
              <TicketShot :ticket="ticket" />
              <button
                v-if="!['resolved', 'closed'].includes(ticket.status)"
                type="button"
                class="quick"
                :title="t('mark_resolved')"
                :aria-label="t('mark_resolved')"
                @click.stop="move(ticket, 'resolved', $event.currentTarget)"
              >
                <Check :size="18" />
              </button>
              <button type="button" class="title-btn">{{ ticket.title }}</button>
              <div class="card-foot">
                <PriorityLevel :id="ticket.priority" />
                <span v-if="ticket.comments_count" class="count" :title="t('comments')"><MessageSquare :size="13" /> {{ ticket.comments_count }}</span>
                <PersonAvatar v-if="ticket.assignee" :name="ticket.assignee.name" />
              </div>
            </article>
          </TransitionGroup>
        </section>
      </div>
      <p v-if="result.total > result.tickets.length" class="note">{{ t("board_limit", { count: result.tickets.length, total: result.total }) }}</p>
    </template>

    <Modal v-if="openId" :label="t('ticket')" kind="wide" @close="openId = null">
      <TicketView
        :id="openId"
        :summary="current"
        :origin="origin"
        :previous="neighbours[0]"
        :next="neighbours[1]"
        link-to-page
        @go="openId = $event"
        @close="openId = null"
        @changed="refresh"
        @deleted="onDeleted"
      />
    </Modal>

    <Feedback />
  </div>
</template>

<script setup>
import { computed, reactive, ref, watch } from "vue";
import { Check, Kanban, MessageSquare, Rows3, Search } from "@lucide/vue";
import { api, config, t } from "@/js/api";
import { attempt } from "@/js/feedback";
import { STATUSES, fullDate, shortDate, statusName } from "@/js/format";
import { celebrate } from "@/js/motion";
import AppBand from "@/components/AppBand.vue";
import Feedback from "@/components/Feedback.vue";
import Modal from "@/components/Modal.vue";
import PersonAvatar from "@/components/PersonAvatar.vue";
import PriorityLevel from "@/components/PriorityLevel.vue";
import TicketShot from "@/components/TicketShot.vue";
import TicketView from "@/components/TicketView.vue";
import WelcomeGuide from "@/components/WelcomeGuide.vue";

const VIEW_KEY = "wbbd-affichage";
const views = [
  { value: "list", label: "view_list", icon: Rows3 },
  { value: "board", label: "view_board", icon: Kanban },
];
const scopes = [config.user.manager && "", config.user.team && "assigned", "mine"].filter((value) => value !== false);
let NO_FILTER = { status: "" };

const filters = reactive({ scope: scopes[0], ...NO_FILTER });
const search = ref("");
const page = ref(1);
const perPage = ref(20);
// Les colonnes montrent mieux les captures, sauf sur un écran étroit.
const view = ref(localStorage.getItem(VIEW_KEY) ?? (innerWidth > 900 ? "board" : "list"));
const result = ref(null);
const stats = ref(null);
const error = ref("");
const loading = ref(false);
const openId = ref(Number(new URLSearchParams(location.search).get("ticket")) || null);
const origin = ref(null);
const over = ref(null);
let dragged = null;

const filtered = computed(() => Boolean(search.value || Object.keys(NO_FILTER).some((key) => filters[key])));
const headline = computed(() => {
  if (!stats.value?.total) return t("tickets");
  const { new: created, in_progress, waiting } = stats.value.statuses;
  const count = created + in_progress + waiting;
  return count > 1 ? t("open_tickets", { count }) : t(count ? "one_open_ticket" : "no_open_ticket");
});
const columns = computed(() => Object.fromEntries(STATUSES.map((status) => [status, result.value.tickets.filter((ticket) => ticket.status === status)])));

// Ordre affiché à l'écran, pour passer d'un ticket à l'autre.
const ordered = computed(() => {
  if (!result.value) return [];
  return view.value === "board" ? STATUSES.flatMap((status) => columns.value[status]) : result.value.tickets;
});
const position = computed(() => ordered.value.findIndex(({ id }) => id === openId.value));
const current = computed(() => ordered.value[position.value] ?? null);
const neighbours = computed(() => (position.value < 0 ? [null, null] : [-1, 1].map((step) => ordered.value[position.value + step]?.id ?? null)));

function open(ticket, event) {
  origin.value = event.currentTarget.querySelector(".ticket-shot img")?.getBoundingClientRect() ?? null;
  openId.value = ticket.id;
}

let request = 0;
async function load() {
  const current = ++request;
  loading.value = true;
  try {
    const size = view.value === "board" ? { per_page: 100 } : { page: page.value, per_page: perPage.value };
    const data = await api("/tickets", { query: { ...filters, search: search.value, ...size } });
    if (current !== request) return;
    // La dernière page peut disparaître après une suppression.
    if (data.pages && page.value > data.pages) {
      page.value = data.pages;
      return;
    }
    result.value = data;
    error.value = "";
  } catch (failure) {
    if (current === request) error.value = failure.message;
  } finally {
    if (current === request) loading.value = false;
  }
}
const loadStats = async () => (stats.value = (await api("/stats").catch(() => null)) ?? stats.value);
const refresh = () => Promise.all([load(), loadStats()]);
refresh();

// Un changement de filtre ramène à la première page, avec un seul chargement.
const reload = () => (page.value === 1 ? load() : (page.value = 1));
watch(page, load);
watch([filters, view, perPage], reload);
let timer = 0;
watch(search, () => {
  clearTimeout(timer);
  timer = setTimeout(reload, 250);
});

// L'adresse suit le ticket ouvert : elle peut être copiée et partagée.
watch(openId, (id) => {
  const url = new URL(location.href);
  if (id) url.searchParams.set("ticket", id);
  else url.searchParams.delete("ticket");
  history.replaceState(null, "", url);
});

function toggleStatus(status) {
  filters.status = filters.status === status ? "" : status;
}

function clearFilters() {
  search.value = "";
  Object.assign(filters, NO_FILTER);
}

function setView(value) {
  view.value = value;
  localStorage.setItem(VIEW_KEY, value);
}

function dragStart(event, ticket) {
  dragged = ticket;
  event.dataTransfer.effectAllowed = "move";
  event.dataTransfer.setData("text/plain", `#${ticket.id}`);
}

function drop(status, column) {
  over.value = null;
  if (dragged && dragged.status !== status) move(dragged, status, column);
  dragged = null;
}

async function move(ticket, status, element) {
  const previous = ticket.status;
  ticket.status = status; // Affiché tout de suite, annulé si le serveur refuse
  if (status === "resolved") celebrate(element.querySelector?.("h2") ?? element);
  const saved = await attempt(() => api(`/tickets/${ticket.id}`, { method: "POST", body: { status } }), "saved");
  if (saved) loadStats();
  else ticket.status = previous;
}

function onDeleted() {
  openId.value = null;
  refresh();
}
</script>
