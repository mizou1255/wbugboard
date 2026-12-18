<template>
  <div class="annotator on-dark" @keydown="onKey">
    <div ref="stage" class="stage">
      <svg
        ref="svg"
        :class="`tool-${tool}`"
        :viewBox="`${view.x} ${view.y} ${view.width} ${view.height}`"
        :style="{ aspectRatio: `${view.width} / ${view.height}`, '--ratio': view.width / view.height, '--natural': `${view.width / ratio}px` }"
        @pointerdown="start"
        @pointermove="move"
        @pointerup="end"
        @pointercancel="end"
        @dblclick="editText"
      >
        <image :href="source" :width="image.width" :height="image.height" />
        <g v-for="shape in drawn" :key="shape.id" :data-shape="shape.id" :class="{ selected: shape.id === selected }">
          <text
            v-if="shape.type === 'text'"
            :x="shape.x1"
            :y="shape.y1"
            :fill="shape.color"
            stroke="#fff"
            :stroke-width="fontSize(shape) / 5"
            :font-size="fontSize(shape)"
            :font-family="FONT"
            font-weight="600"
            dominant-baseline="text-before-edge"
            paint-order="stroke"
            stroke-linejoin="round"
          >{{ shape.text }}</text>
          <path v-else-if="shape.type === 'mask'" :d="shapePath(shape)" :fill="shape.color" />
          <template v-else>
            <path :d="shapePath(shape)" fill="none" stroke="transparent" :stroke-width="shape.width + 16 * ratio" />
            <path :d="shapePath(shape)" fill="none" :stroke="shape.color" :stroke-width="shape.width" stroke-linecap="round" stroke-linejoin="round" />
          </template>
        </g>
        <path v-if="draft?.type === 'crop'" class="crop-veil" fill-rule="evenodd" :d="`M${view.x} ${view.y}h${view.width}v${view.height}h${-view.width}Z${shapePath(draft)}`" />
      </svg>
      <input
        v-if="typing"
        ref="typingInput"
        v-model="typing.text"
        class="typing"
        :style="{ left: `${typing.left}px`, top: `${typing.top}px`, color: typing.color }"
        :placeholder="t('type_text')"
        :aria-label="t('type_text')"
        @keydown.enter.prevent="finishText"
        @keydown.esc.stop.prevent="typing = null"
        @blur="finishText"
      />
    </div>

    <div class="tools" role="toolbar" :aria-label="t('annotation_tools')">
      <button
        v-for="item in tools"
        :key="item.name"
        type="button"
        class="icon-btn"
        :class="{ active: tool === item.name }"
        :aria-pressed="tool === item.name"
        :title="t(`tool_${item.name}`)"
        :aria-label="t(`tool_${item.name}`)"
        @click="setTool(item.name)"
      >
        <component :is="item.icon" :size="18" />
      </button>
      <span class="tools-gap"></span>
      <button
        v-for="value in COLORS"
        :key="value"
        type="button"
        class="swatch"
        :class="{ active: color === value }"
        :style="{ '--swatch': value }"
        :aria-pressed="color === value"
        :aria-label="t('color', { value })"
        @click="setColor(value)"
      ></button>
      <label class="thickness" :title="t('thickness')">
        <input v-model.number="thickness" type="range" min="2" max="12" :aria-label="t('thickness')" />
      </label>
      <span class="tools-gap"></span>
      <button type="button" class="icon-btn" :disabled="!position" :title="t('undo')" :aria-label="t('undo')" @click="travel(-1)"><Undo2 :size="18" /></button>
      <button type="button" class="icon-btn" :disabled="position === history.length - 1" :title="t('redo')" :aria-label="t('redo')" @click="travel(1)"><Redo2 :size="18" /></button>
      <button type="button" class="icon-btn" :disabled="!selected" :title="t('delete')" :aria-label="t('delete')" @click="removeSelected"><Trash2 :size="18" /></button>
      <button v-if="state.crop" type="button" class="btn btn-quiet" @click="resetCrop">{{ t("reset_crop") }}</button>
    </div>
  </div>
</template>

<script setup>
import { computed, nextTick, reactive, ref, shallowRef, useTemplateRef } from "vue";
import { Circle, Crop, MousePointer2, MoveUpRight, Pencil, Redo2, Square, SquareDashedBottom, Trash2, Type, Undo2 } from "@lucide/vue";
import { t } from "@/js/api";
import { growFrom } from "@/js/motion";
import { FONT, exportImage, fontSize, moveShape, shapePath } from "@/js/shapes";

const props = defineProps({
  image: { type: Object, required: true }, // canvas de la capture
  ratio: { type: Number, required: true }, // pixels de l'image par pixel de la page
  target: { type: Object, default: null }, // cadre de l'élément désigné
});

const COLORS = ["#e11d48", "#f59e0b", "#16a34a", "#2563eb", "#211c38"];
const tools = [
  { name: "select", icon: MousePointer2 },
  { name: "arrow", icon: MoveUpRight },
  { name: "rect", icon: Square },
  { name: "ellipse", icon: Circle },
  { name: "pencil", icon: Pencil },
  { name: "text", icon: Type },
  { name: "mask", icon: SquareDashedBottom },
  { name: "crop", icon: Crop },
];

const source = props.image.toDataURL("image/png");
const full = { x: 0, y: 0, width: props.image.width, height: props.image.height };
const svg = useTemplateRef("svg");
const stage = useTemplateRef("stage");
const typingInput = useTemplateRef("typingInput");
const tool = ref("arrow");
const color = ref(COLORS[0]);
const thickness = ref(4);
const selected = ref(null);
const draft = ref(null); // Tracé en cours
const typing = ref(null);
let nextId = 1;
let drag = null;

const initial = props.target
  ? [{ id: nextId++, type: "rect", color: COLORS[0], width: 3 * props.ratio, ...props.target }]
  : [];
const state = reactive({ shapes: initial, crop: null });
const history = shallowRef([JSON.stringify(state)]);
const position = ref(0);

const view = computed(() => state.crop ?? full);
const drawn = computed(() => (draft.value && draft.value.type !== "crop" ? [...state.shapes, draft.value] : state.shapes));

defineExpose({
  frame: () => svg.value.getBoundingClientRect(),
  growFrom: (rect) => growFrom(svg.value, rect),
  toBlob: () => {
    finishText();
    return exportImage(props.image, state.shapes, view.value);
  },
  isDirty: () => history.value.length > 1,
});

function commit() {
  history.value = [...history.value.slice(0, position.value + 1), JSON.stringify(state)];
  position.value++;
}

function travel(step) {
  position.value += step;
  Object.assign(state, JSON.parse(history.value[position.value]));
  selected.value = null;
}

function setTool(name) {
  finishText();
  tool.value = name;
  selected.value = null;
}

function setColor(value) {
  color.value = value;
  const shape = state.shapes.find(({ id }) => id === selected.value);
  if (shape && shape.color !== value) {
    shape.color = value;
    commit();
  }
}

function removeSelected() {
  if (!selected.value) return;
  state.shapes = state.shapes.filter(({ id }) => id !== selected.value);
  selected.value = null;
  commit();
}

function resetCrop() {
  state.crop = null;
  commit();
}

const toImage = (event) => new DOMPoint(event.clientX, event.clientY).matrixTransform(svg.value.getScreenCTM().inverse());
const shapeAt = (event) => Number(event.target.closest("[data-shape]")?.dataset.shape) || null;

function start(event) {
  if (event.button) return;
  const { x, y } = toImage(event);
  if (typing.value) {
    finishText();
    return;
  }
  if (tool.value === "select") {
    selected.value = shapeAt(event);
    drag = selected.value ? { x, y, moved: false } : null;
  } else if (tool.value === "text") {
    event.preventDefault(); // Garde le focus pour le champ de saisie
    openText(event, { x1: x, y1: y, color: color.value, width: thickness.value * props.ratio, text: "" });
    return;
  } else {
    draft.value = { id: nextId++, type: tool.value, color: tool.value === "mask" ? COLORS.at(-1) : color.value, width: thickness.value * props.ratio, x1: x, y1: y, x2: x, y2: y };
    if (tool.value === "pencil") draft.value.points = [[x, y]];
  }
  svg.value.setPointerCapture(event.pointerId);
}

function move(event) {
  if (!drag && !draft.value) return;
  const { x, y } = toImage(event);
  if (drag) {
    moveShape(state.shapes.find(({ id }) => id === selected.value), x - drag.x, y - drag.y);
    drag = { x, y, moved: true };
  } else if (draft.value.points) {
    draft.value.points.push([x, y]);
  } else {
    draft.value.x2 = x;
    draft.value.y2 = y;
  }
}

function end() {
  if (drag?.moved) commit();
  drag = null;
  const shape = draft.value;
  draft.value = null;
  if (!shape) return;
  const size = shape.points ? shape.points.length * 10 : Math.max(Math.abs(shape.x2 - shape.x1), Math.abs(shape.y2 - shape.y1));
  if (size < 8 * props.ratio) return; // Simple clic

  if (shape.type === "crop") {
    const limit = (value, min, size_) => Math.min(min + size_, Math.max(min, value));
    const { x, y, width, height } = view.value;
    const [left, right] = [limit(shape.x1, x, width), limit(shape.x2, x, width)].sort((a, b) => a - b);
    const [top, bottom] = [limit(shape.y1, y, height), limit(shape.y2, y, height)].sort((a, b) => a - b);
    if (right - left < 8 || bottom - top < 8) return;
    state.crop = { x: Math.round(left), y: Math.round(top), width: Math.round(right - left), height: Math.round(bottom - top) };
    tool.value = "select";
  } else {
    state.shapes.push(shape);
  }
  commit();
}

async function openText(event, shape) {
  const box = stage.value.getBoundingClientRect();
  typing.value = { ...shape, left: event.clientX - box.left + stage.value.scrollLeft, top: event.clientY - box.top + stage.value.scrollTop };
  await nextTick();
  typingInput.value.focus();
}

function editText(event) {
  const shape = tool.value === "select" && state.shapes.find(({ id }) => id === shapeAt(event));
  if (shape?.type === "text") openText(event, shape);
}

function finishText() {
  if (!typing.value) return;
  const { left, top, ...shape } = typing.value;
  typing.value = null;
  const text = shape.text.trim();
  const existing = state.shapes.find(({ id }) => id === shape.id);
  if (!text || existing?.text === text) return;
  if (existing) existing.text = text;
  else state.shapes.push({ ...shape, id: nextId++, type: "text", text });
  commit();
}

function onKey(event) {
  if (typing.value) return;
  const command = event.metaKey || event.ctrlKey;
  if (event.key === "Delete" || event.key === "Backspace") {
    event.preventDefault();
    removeSelected();
  } else if (command && event.key.toLowerCase() === "z") {
    event.preventDefault();
    const step = event.shiftKey ? 1 : -1;
    if (history.value[position.value + step]) travel(step);
  }
}
</script>
