<template>
  <div class="rich">
    <div class="rich-tools">
      <button
        v-for="tool in tools"
        :key="tool.command"
        type="button"
        class="icon-btn"
        :title="t(tool.label)"
        :aria-label="t(tool.label)"
        @mousedown.prevent
        @click="run(tool.command)"
      >
        <component :is="tool.icon" :size="16" />
      </button>
    </div>
    <div
      ref="editor"
      class="rich-text"
      contenteditable="true"
      role="textbox"
      aria-multiline="true"
      :aria-label="label"
      @input="update"
      @paste.prevent="paste"
    ></div>
  </div>
</template>

<script setup>
import { onMounted, useTemplateRef, watch } from "vue";
import { Bold, Italic, Link, List, ListOrdered } from "@lucide/vue";
import { t } from "@/js/api";

defineProps({ label: { type: String, required: true } });
const html = defineModel({ type: String, default: "" });
const editor = useTemplateRef("editor");

const tools = [
  { command: "bold", label: "bold", icon: Bold },
  { command: "italic", label: "italic", icon: Italic },
  { command: "insertUnorderedList", label: "bullet_list", icon: List },
  { command: "insertOrderedList", label: "numbered_list", icon: ListOrdered },
  { command: "createLink", label: "link", icon: Link },
];

const show = (value) => {
  if (editor.value.innerHTML !== value) editor.value.innerHTML = value;
};
onMounted(() => show(html.value));
watch(html, show);

const update = () => (html.value = editor.value.textContent.trim() ? editor.value.innerHTML : "");

// execCommand est déprécié mais reste la seule mise en forme native, sans bibliothèque.
function run(command) {
  editor.value.focus();
  let value;
  if (command === "createLink") {
    value = window.prompt(t("link_address"), "https://");
    if (!/^(https?:|mailto:)/.test(value ?? "")) return;
  }
  document.execCommand(command, false, value);
  update();
}

function paste(event) {
  document.execCommand("insertText", false, event.clipboardData.getData("text/plain"));
}
</script>
