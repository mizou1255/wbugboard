<template>
  <Modal v-if="feedback.question" :label="feedback.question.message" @close="answer(false)">
    <p class="question">{{ feedback.question.message }}</p>
    <div class="actions">
      <button type="button" class="btn" autofocus @click="answer(false)">{{ t("cancel") }}</button>
      <button type="button" class="btn" :class="feedback.question.danger ? 'btn-danger' : 'btn-primary'" @click="answer(true)">
        {{ feedback.question.action }}
      </button>
    </div>
  </Modal>

  <div ref="toasts" class="toasts" popover="manual" role="status" aria-live="polite">
    <div v-for="item in feedback.toasts" :key="item.id" class="toast" :class="`toast-${item.type}`">
      <CircleAlert v-if="item.type === 'error'" :size="18" />
      <Check v-else :size="18" />
      <span>{{ item.message }}</span>
      <button type="button" class="icon-btn" :aria-label="t('close')" @click="dismiss(item.id)"><X :size="16" /></button>
    </div>
  </div>
</template>

<script setup>
import { useTemplateRef, watch } from "vue";
import { Check, CircleAlert, X } from "@lucide/vue";
import { t } from "@/js/api";
import { answer, dismiss, feedback } from "@/js/feedback";
import Modal from "@/components/Modal.vue";

const toasts = useTemplateRef("toasts");

watch(
  () => feedback.toasts.length,
  (count) => {
    const { value } = toasts;
    if (value.matches(":popover-open")) value.hidePopover();
    // Rouvert à chaque message pour passer au-dessus d'une fenêtre ouverte entre-temps.
    if (count) value.showPopover();
  }
);
</script>
