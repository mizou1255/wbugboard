<template>
  <Modal :label="t('report_problem')" kind="screen" @close="close">
    <div class="report">
      <Annotator ref="annotator" :image="shot.image" :ratio="shot.ratio" :target="shot.target" />
      <aside class="report-side">
        <header class="side-head">
          <h2>{{ t("report_problem") }}</h2>
          <button type="button" class="icon-btn" :aria-label="t('close')" @click="close"><X :size="18" /></button>
        </header>
        <TicketForm ref="form" :extra="extra" @created="$emit('created', $event, picture, annotator.frame())">
          <template #extra>
          </template>
        </TicketForm>
      </aside>
    </div>
  </Modal>
</template>

<script setup>
import { onMounted, ref, useTemplateRef } from "vue";
import { X } from "@lucide/vue";
import { t } from "@/js/api";
import { ask } from "@/js/feedback";
import Annotator from "@/components/Annotator.vue";
import Modal from "@/components/Modal.vue";
import TicketForm from "@/components/TicketForm.vue";

const props = defineProps({ shot: { type: Object, required: true } });
const emit = defineEmits(["close", "created"]);

const annotator = useTemplateRef("annotator");
const form = useTemplateRef("form");
let picture = null; // Image envoyée, réutilisée pour l'animation vers le repère

onMounted(() => annotator.value.growFrom(props.shot.origin));

const extra = async () => ({
  screenshot: (picture = await annotator.value.toBlob()),
  info: props.shot.info,
  mode: props.shot.mode,
  pin: props.shot.pin,
});

async function close() {
  const dirty = annotator.value.isDirty() || form.value.isDirty();
  if (!dirty || (await ask(t("confirm_discard"), t("discard")))) emit("close");
}
</script>
