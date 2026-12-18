<template>

  <PagePins v-if="showPins && !previewWidth && !picking" :tickets="pins" :fresh="fresh" @open="openTicket" />
  <ElementPicker v-if="picking" :win="target()" :frame="preview" @picked="capture" @cancel="picking = false" />

  <div
    v-if="aim"
    class="aim viewfinder"
    :class="{ scanning: capturing }"
    :style="{ left: `${aim.x}px`, top: `${aim.y}px`, width: `${aim.width}px`, height: `${aim.height}px` }"
  ></div>

  <div v-if="guide && !picking && !capturing" class="guide on-dark">
    <p><strong>{{ t("guide_title") }}</strong> {{ t("guide_text") }}</p>
    <button type="button" class="icon-btn" :aria-label="t('close')" @click="closeGuide"><X :size="16" /></button>
  </div>

  <div v-show="!picking" ref="dock" class="dock on-dark">
    <button type="button" class="btn btn-primary" :disabled="capturing || loadingPreview" @click="startPicking">
      <span v-if="capturing" class="spinner"></span>
      <Bug v-else :size="18" />
      {{ capturing ? t("capturing") : t("report") }}
    </button>
    <button ref="list" type="button" class="icon-btn" :title="t('tickets')" :aria-label="t('tickets')" @click="openTicket(null)"><List :size="18" /></button>
    <button
      v-if="pins.length && !previewWidth"
      type="button"
      class="icon-btn"
      :title="t(showPins ? 'hide_pins' : 'show_pins')"
      :aria-label="t(showPins ? 'hide_pins' : 'show_pins')"
      @click="togglePins"
    >
      <component :is="showPins ? MapPin : MapPinOff" :size="18" />
    </button>
  </div>

  <ReportEditor v-if="shot" :shot="shot" @close="shot = null" @created="onCreated" />
  <TicketsPanel v-if="panel" :ticket-id="panel.id" @close="panel = null" @changed="loadPins" />
  <Feedback />
</template>

<script setup>
import { computed, defineAsyncComponent, markRaw, onBeforeUnmount, ref, shallowRef, useTemplateRef } from "vue";
import { Bug, List, MapPin, MapPinOff, X } from "@lucide/vue";
import { api, config, t } from "@/js/api";
import { attempt, toast } from "@/js/feedback";
import { PREVIEW_NAME, browserInfo, captureViewport } from "@/js/capture";
import { fly } from "@/js/motion";
import { elementOf, locate } from "@/js/pins";
import ElementPicker from "@/components/ElementPicker.vue";
import Feedback from "@/components/Feedback.vue";
import PagePins from "@/components/PagePins.vue";

// Chargés au premier usage seulement.
const loadEditor = () => import("@/components/ReportEditor.vue");
const loadPanel = () => import("@/components/TicketsPanel.vue");
const ReportEditor = defineAsyncComponent(loadEditor);
const TicketsPanel = defineAsyncComponent(loadPanel);

const PINS_KEY = "wbbd-pins";
const GUIDE_KEY = "wbbd-guide";
const isBackend = config.context === "back";
let previewWidth = ref(null);

const preview = useTemplateRef("preview");
const dock = useTemplateRef("dock");
const list = useTemplateRef("list");
const aim = ref(null); // Cadre mis en lumière : élément capturé, ou élément d'un ticket
const fresh = ref(null);
const guide = ref(!isBackend && !localStorage.getItem(GUIDE_KEY));
const mode = ref("desktop");
const loadingPreview = ref(false);
const picking = ref(false);
const capturing = ref(false);
const shot = shallowRef(null);
const panel = ref(null);
const pins = ref([]);
const showPins = ref(localStorage.getItem(PINS_KEY) !== "off");

const target = () => (previewWidth.value ? preview.value.contentWindow : window);

// Sur un vrai téléphone, il n'y a pas d'aperçu : la largeur de l'écran suffit.
const realMode = () => (mode.value === "desktop" && window.innerWidth <= 500 ? "mobile" : mode.value);

function closeGuide() {
  guide.value = false;
  localStorage.setItem(GUIDE_KEY, "1");
}

function startPicking() {
  closeGuide();
  aim.value = null;
  picking.value = true;
}

async function capture(choice, box) {
  picking.value = false;
  capturing.value = true;
  const frame = previewWidth.value ? preview.value.getBoundingClientRect() : new DOMRect(0, 0, innerWidth, innerHeight);
  aim.value = box ?? { x: frame.x + 16, y: frame.y + 16, width: frame.width - 32, height: frame.height - 32 };
  try {
    const win = target();
    let logs = [];
    // Le temps minimal laisse voir la mise au point, même si la capture est immédiate.
    const [image] = await Promise.all([captureViewport(win), loadEditor(), new Promise((done) => setTimeout(done, 550))]);
    const ratio = image.width / win.innerWidth;
    shot.value = {
      image: markRaw(image),
      origin: frame,
      ratio,
      logs,
      info: browserInfo(win),
      mode: isBackend ? "backend" : realMode(),
      pin: choice?.pin ?? null,
      target: choice && Object.fromEntries(Object.entries(choice.rect).map(([key, value]) => [key, value * ratio])),
    };
  } catch (error) {
    console.error("WBugBoard :", error);
    toast(t("capture_error"), "error");
  } finally {
    capturing.value = false;
    aim.value = null;
  }
}

async function openTicket(id) {
  if ((await attempt(loadPanel)) !== undefined) panel.value = { id };
}

const fetchPins = () => api("/pins", { query: { url: location.href } }).catch(() => []);
const loadPins = async () => (pins.value = await fetchPins());

/** La capture quitte l'éditeur et se pose sur la page, à l'endroit signalé. */
async function onCreated(ticket, picture, from) {
  const image = new Image();
  image.src = URL.createObjectURL(picture);
  const [updated] = await Promise.all([fetchPins(), image.decode().catch(() => {})]);
  shot.value = null;
  const pin = updated.find(({ id }) => id === ticket.id)?.pin;
  const point = showPins.value && !previewWidth.value && pin ? locate(pin) : null;
  const to = point ? new DOMRect(point.x, point.y - 24, 32, 24) : list.value.getBoundingClientRect();
  await fly(image, dock.value.parentNode, from, to, 750);
  URL.revokeObjectURL(image.src);
  fresh.value = ticket.id;
  pins.value = updated;
}

function togglePins() {
  showPins.value = !showPins.value;
  localStorage.setItem(PINS_KEY, showPins.value ? "on" : "off");
}

/** Amène à l'écran l'élément concerné par un ticket, et l'éclaire un instant. */
async function showOnPage(id) {
  await ready;
  const pin = pins.value.find((ticket) => ticket.id === id)?.pin;
  const element = pin && elementOf(pin);
  if (!element) {
    openTicket(id);
    return;
  }
  element.scrollIntoView({ block: "center", behavior: "instant" });
  const { x, y, width, height } = element.getBoundingClientRect();
  showPins.value = true;
  fresh.value = id;
  aim.value = { x, y, width, height };
  setTimeout(() => (aim.value = null), 2200);
}

// Liens d'une notification (#wbbd-ticket-12) et du tableau de bord (#wbbd-voir-12)
function openFromHash() {
  const [, action, id] = /^#wbbd-(ticket|voir)-(\d+)$/.exec(location.hash) ?? [];
  if (id) (action === "voir" ? showOnPage : openTicket)(Number(id));
}
const ready = loadPins();
openFromHash();
window.addEventListener("hashchange", openFromHash);
onBeforeUnmount(() => window.removeEventListener("hashchange", openFromHash));
</script>
