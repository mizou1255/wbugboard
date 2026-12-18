<template>
  <form class="comment-box" @submit.prevent="send">
    <textarea
      ref="area"
      v-model="text"
      rows="2"
      :aria-label="t('add_comment')"
      :placeholder="placeholder"
      @input="detect"
      @click="detect"
      @blur="query = null"
      @keydown="onKey"
    ></textarea>
    <button class="btn btn-primary" :disabled="sending || !text.trim()">{{ t("comment") }}</button>
  </form>
</template>

<script setup>
import { computed, nextTick, ref, useTemplateRef } from "vue";
import { api, config, t } from "@/js/api";
import { attempt } from "@/js/feedback";

const props = defineProps({ ticketId: { type: Number, required: true } });
const emit = defineEmits(["sent"]);

const area = useTemplateRef("area");
const text = ref("");
const sending = ref(false);
let placeholder = t("add_comment");
function detect() {}

function onKey(event) {
  if (event.key === "Enter" && (event.metaKey || event.ctrlKey)) send();
}

async function send() {
  if (sending.value || !text.value.trim()) return;
  sending.value = true;
  const ticket = await attempt(() => api(`/tickets/${props.ticketId}/comments`, { method: "POST", body: { text: text.value } }));
  sending.value = false;
  if (ticket) {
    text.value = "";
    emit("sent", ticket);
  }
}
</script>
