<template>
  <form class="form" novalidate @submit.prevent="submit" @keydown.ctrl.enter.prevent="submit" @keydown.meta.enter.prevent="submit">
    <slot />

    <label class="field">
      <span>{{ t("title") }}</span>
      <input v-model="form.title" type="text" maxlength="255" :placeholder="t('title_example')" :autofocus="hasKeyboard" />
    </label>

    <div class="field">
      <span>{{ t("description") }} <em>{{ t("optional") }}</em></span>
      <RichText v-model="form.description" :label="t('description')" />
    </div>

    <details class="more">
      <summary>{{ t("more_options") }}</summary>
      <div class="form">
        <ChoiceRow v-model="form.priority" :label="t('priority')" :options="priorityChoices" />
        <label v-if="config.team.length" class="field">
          <span>{{ t("assigned_to") }}</span>
          <select v-model="form.assignee">
            <option value="">{{ t("nobody") }}</option>
            <option v-for="user in config.team" :key="user.id" :value="user.id">{{ user.name }}</option>
          </select>
        </label>
      </div>
    </details>

    <slot name="extra" />

    <p v-if="error" class="error" role="alert">{{ error }}</p>
    <button class="btn btn-primary btn-wide" :disabled="sending">{{ sending ? t("sending") : t("send_ticket") }}</button>
  </form>
</template>

<script setup>
import { reactive, ref } from "vue";
import { api, config, t, toFormData } from "@/js/api";
import { toast } from "@/js/feedback";
import { priorityChoices } from "@/js/format";
import ChoiceRow from "@/components/ChoiceRow.vue";
import RichText from "@/components/RichText.vue";

const props = defineProps({
  /** Données propres au contexte (capture, épingle, erreurs), demandées à l'envoi. */
  extra: { type: Function, default: () => ({}) },
});
const emit = defineEmits(["created"]);

// Sur un écran tactile, le clavier cacherait la capture dès l'ouverture.
const hasKeyboard = matchMedia("(pointer: fine)").matches;
const middle = config.priorities[Math.floor((config.priorities.length - 1) / 2)];
const form = reactive({ title: "", description: "", priority: middle?.id, assignee: "" });
const file = ref(null);
const error = ref("");
const sending = ref(false);

defineExpose({ isDirty: () => Boolean(form.title || form.description || file.value) });

async function submit() {
  if (sending.value) return;
  if (!form.title.trim()) {
    error.value = t("title_required");
    return;
  }
  error.value = "";
  sending.value = true;
  try {
    const body = toFormData({ ...form, attachment: file.value });
    for (const [name, value] of Object.entries(await props.extra())) {
      if (value instanceof Blob) body.append(name, value, `${name}.png`);
      else if (value) body.append(name, typeof value === "string" ? value : JSON.stringify(value));
    }
    const ticket = await api("/tickets", { method: "POST", body });
    toast(t("ticket_sent", { id: ticket.id }));
    emit("created", ticket);
  } catch (failure) {
    error.value = failure.message;
  } finally {
    sending.value = false;
  }
}
</script>
