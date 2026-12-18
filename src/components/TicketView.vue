<template>
  <div ref="root" class="ticket">
    <header class="ticket-head">
      <button v-if="back" type="button" class="icon-btn" :aria-label="t('back')" @click="$emit('back')"><ArrowLeft :size="18" /></button>
      <TicketMarker v-if="shown" :ticket="shown" />
      <h2>{{ shown?.title ?? t("loading") }}</h2>
      <a v-if="pageLink" class="btn page-link" :href="pageLink" target="_blank" rel="noopener"><Crosshair :size="16" /> {{ t("see_on_page") }}</a>
      <template v-if="previous || next">
        <button type="button" class="icon-btn" :disabled="!previous" :title="t('previous_ticket')" :aria-label="t('previous_ticket')" @click="$emit('go', previous)"><ChevronLeft :size="18" /></button>
        <button type="button" class="icon-btn" :disabled="!next" :title="t('next_ticket')" :aria-label="t('next_ticket')" @click="$emit('go', next)"><ChevronRight :size="18" /></button>
      </template>
      <button type="button" class="icon-btn" autofocus :aria-label="t('close')" @click="$emit('close')"><X :size="18" /></button>
    </header>

    <div v-if="error" class="empty">
      <p>{{ error }}</p>
      <button type="button" class="btn" @click="load">{{ t("retry") }}</button>
    </div>

    <template v-else-if="shown">
      <div class="ticket-body">
        <div class="ticket-main">
          <p class="byline"><PersonAvatar :name="shown.author" /> <span>{{ t("reported_by", { name: shown.author }) }}, <time :title="fullDate(shown.created_at)">{{ shortDate(shown.created_at) }}</time></span></p>

          <div v-if="shown.thumbnail" class="shot-stage">
            <a class="shot viewfinder" :class="{ landing }" :style="size" :href="ticket?.screenshot" target="_blank" rel="noopener" :title="t('open_full_size')">
              <img :key="shown.id" :src="shown.thumbnail" alt="" @load="place" />
              <img v-if="ticket?.screenshot" :key="`full-${ticket.id}`" class="full" :src="ticket.screenshot" :alt="t('screenshot')" @load="$event.target.classList.add('ready')" />
            </a>
          </div>

          <template v-if="ticket">
            <div v-if="ticket.description" class="prose" v-html="ticket.description"></div>

            <p v-if="ticket.attachment">
              <a class="btn" :href="ticket.attachment"><Paperclip :size="16" /> {{ t("download_attachment") }}</a>
            </p>

            <details v-if="ticket.info" class="more">
              <summary>{{ t("page_and_browser") }}</summary>
              <dl>
                <template v-for="(value, key) in environment" :key="key">
                  <dt>{{ t(`info_${key}`) }}</dt>
                  <dd>
                    <a v-if="/^https?:/.test(value)" :href="value" target="_blank" rel="noopener">{{ value }}</a>
                    <template v-else>{{ value }}</template>
                  </dd>
                </template>
              </dl>
            </details>

          </template>
        </div>
        <div v-if="!ticket" class="ticket-side side-scroll" role="status" :aria-label="t('loading')"><i v-for="n in 4" :key="n" class="skeleton"></i></div>
        <div v-else class="ticket-side">
          <div class="side-scroll">
            <div class="form">
              <ChoiceRow :label="t('status')" :options="statusChoices" :model-value="ticket.status" :disabled="!ticket.can.status" @update:model-value="setStatus" />
              <ChoiceRow :label="t('priority')" :options="priorityChoices" :model-value="ticket.priority" :disabled="!ticket.can.work" @update:model-value="update({ priority: $event })" />
              <ChoiceRow
                v-if="people.length <= 6 && (ticket.can.assign || ticket.assignee)"
                :label="t('assigned_to')"
                :options="[{ value: 0, label: t('nobody') }, ...people.map(({ id: value, name }) => ({ value, label: name, person: name }))]"
                :model-value="ticket.assignee?.id ?? 0"
                :disabled="!ticket.can.assign"
                @update:model-value="update({ assignee: $event })"
              />
              <label v-else-if="ticket.can.assign || ticket.assignee" class="field">
                <span>{{ t("assigned_to") }}</span>
                <select :value="ticket.assignee?.id ?? 0" :disabled="!ticket.can.assign" @change="update({ assignee: Number($event.target.value) })">
                  <option :value="0">{{ t("nobody") }}</option>
                  <option v-for="user in people" :key="user.id" :value="user.id">{{ user.name }}</option>
                </select>
              </label>
            </div>

            <ol class="thread">
              <li v-for="item in ticket.thread" :key="item.key" :class="item.type === 'comment' ? ['comment', { own: item.own }] : 'event'">
                <template v-if="item.type === 'comment'">
                  <p class="byline"><PersonAvatar :name="item.author" /> <strong>{{ item.author }}</strong> <time :title="fullDate(item.date)">{{ shortDate(item.date) }}</time></p>
                  <div class="prose" v-html="item.html"></div>
                </template>
                <template v-else>{{ describe(item) }} <time :title="fullDate(item.date)">{{ shortDate(item.date) }}</time></template>
              </li>
            </ol>

            <div v-if="ticket.can.delete" class="ticket-foot">
              <button type="button" class="btn btn-quiet danger" @click="remove"><Trash2 :size="16" /> {{ t("delete") }}</button>
            </div>
          </div>
          <CommentBox :ticket-id="ticket.id" @sent="show" />
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from "vue";
import { ArrowLeft, ChevronLeft, ChevronRight, Crosshair, Paperclip, Trash2, X } from "@lucide/vue";
import { api, config, t } from "@/js/api";
import { ask, attempt } from "@/js/feedback";
import { STATUSES, fullDate, priorityChoices, shortDate, statusName } from "@/js/format";
import { celebrate, fly } from "@/js/motion";
import ChoiceRow from "@/components/ChoiceRow.vue";
import CommentBox from "@/components/CommentBox.vue";
import PersonAvatar from "@/components/PersonAvatar.vue";
import TicketMarker from "@/components/TicketMarker.vue";

const props = defineProps({
  id: { type: Number, required: true },
  back: Boolean,
  summary: { type: Object, default: null }, // ticket de la liste, affiché sans attendre le serveur
  origin: { type: Object, default: null }, // cadre de la miniature cliquée
  previous: { type: Number, default: null },
  next: { type: Number, default: null },
  linkToPage: Boolean,
});
const emit = defineEmits(["close", "back", "changed", "deleted", "go"]);

const statusChoices = STATUSES.map((value) => ({ value, label: statusName(value), kind: `is-${value}` }));
const root = useTemplateRef("root");

const ticket = ref(null);
const error = ref("");
const size = ref({});
const landing = ref(false);

const shown = computed(() => ticket.value ?? (props.summary?.id === props.id ? props.summary : null));
const pageLink = computed(() => {
  const url = ticket.value?.pin && ticket.value.info?.url;
  const open = !["resolved", "closed"].includes(ticket.value?.status);
  return props.linkToPage && url && open ? `${url.split("#")[0]}#wbbd-voir-${props.id}` : null;
});

// La capture garde ses proportions avant même d'être chargée ; elle arrive depuis la miniature cliquée.
let origin = props.origin;
async function place({ target }) {
  const { naturalWidth, naturalHeight } = target;
  size.value = { "--ratio": naturalWidth / naturalHeight, "--natural": naturalWidth === 720 ? "100%" : `${naturalWidth}px` };
  const from = origin;
  origin = null;
  if (!from) return;
  landing.value = true;
  await new Promise(requestAnimationFrame);
  await fly(target.cloneNode(), target.closest("dialog"), from, target.getBoundingClientRect());
  landing.value = false;
}

function onKey(event) {
  if (event.altKey || event.ctrlKey || event.metaKey || event.composedPath()[0].matches?.("input, textarea, select, [contenteditable]")) return;
  const target = { ArrowLeft: props.previous, ArrowRight: props.next }[event.key];
  if (target) emit("go", target);
}
let dialog = null;
onMounted(() => {
  dialog = root.value.closest("dialog");
  dialog?.addEventListener("keydown", onKey);
});
onBeforeUnmount(() => dialog?.removeEventListener("keydown", onKey));

const environment = computed(() => Object.fromEntries(Object.entries(ticket.value.info).filter(([key, value]) => value && key !== "site")));
// Une personne retirée de l'équipe reste affichée sur ses anciens tickets.
const people = computed(() => {
  const { assignee } = ticket.value;
  return !assignee || config.team.some((user) => user.id === assignee.id) ? config.team : [...config.team, assignee];
});

function show(result) {
  ticket.value = result;
  emit("changed", result);
}

async function load() {
  ticket.value = null;
  error.value = "";
  const { id } = props;
  try {
    const result = await api(`/tickets/${id}`);
    if (id !== props.id) return;
    ticket.value = result;
  } catch (failure) {
    if (id === props.id) error.value = failure.message;
  }
}
watch(() => props.id, load, { immediate: true });

async function post(path, body, success) {
  const result = await attempt(() => api(path, { method: "POST", body }), success);
  // En cas d'échec, réaffecter le ticket remet les listes déroulantes à leur valeur réelle.
  if (result) show(result);
  else ticket.value = { ...ticket.value, can: { ...ticket.value.can } };
  return Boolean(result);
}

const update = (changes) => post(`/tickets/${props.id}`, changes, "saved");
async function setStatus(status, button) {
  if ((await update({ status })) && status === "resolved") celebrate(button);
}

async function remove() {
  let archive = false;
  if (!(await ask(t(archive ? "confirm_archive" : "confirm_delete"), t(archive ? "archive" : "delete")))) return;
  const done = await attempt(() => api(`/tickets/${props.id}`, { method: "DELETE" }), archive ? "archived" : "deleted");
  if (done) emit("deleted");
}

function describe({ type, author, value }) {
  if (type === "assigned" && !value) return t("event_unassigned", { name: author });
  return t(`event_${type}`, { name: author, value: type === "status" ? statusName(value) : value });
}
</script>
